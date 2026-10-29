<?php

namespace App\Actions\Audit;

use App\Enums\AuditEventType;
use App\Exceptions\AuditWriteFailed;
use App\Models\AuditEvent;
use App\Models\Group;
use App\Models\Passport\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class RecordAuditEvent
{
    private const array FIELDS = ['name', 'email', 'is_active', 'email_verified', 'roles', 'groups', 'permissions', 'slug', 'description', 'logo_url', 'redirect_uris', 'post_logout_redirect_uris', 'skips_authorization', 'confidential', 'revoked'];

    /** @param array<string, mixed> $metadata */
    public function handle(AuditEventType $event, ?Model $target = null, array $metadata = [], string $outcome = 'success', ?string $reason = null): AuditEvent
    {
        try {
            return DB::transaction(function () use ($event, $target, $metadata, $outcome, $reason): AuditEvent {
                $request = request();
                $actor = $request->attributes->get('audit.actor', $request->user());
                $client = $request->attributes->get('audit.client');
                if ($target instanceof Client) {
                    $client = $target;
                }
                $requestId = $request->attributes->get('audit.request_id');
                if (! is_string($requestId)) {
                    $requestId = (string) Str::uuid();
                    $request->attributes->set('audit.request_id', $requestId);
                }

                $safe = Arr::only($metadata, ['method', 'attempted_email', 'password_changed', 'secret_changed', 'count']);
                foreach (['before', 'after'] as $key) {
                    if (isset($metadata[$key]) && is_array($metadata[$key])) {
                        $safe[$key] = Arr::only($metadata[$key], self::FIELDS);
                    }
                }

                return AuditEvent::query()->create([
                    'occurred_at' => now('UTC'),
                    'event' => $event->value,
                    'outcome' => $outcome,
                    'reason' => $this->text($reason, 80),
                    'actor_id' => $actor instanceof User ? $actor->id : null,
                    'actor_name' => $actor instanceof User ? $this->text($actor->name) : null,
                    'actor_email' => $actor instanceof User ? $this->text($actor->email) : null,
                    'target_type' => match (true) {
                        $target instanceof User => 'user',
                        $target instanceof Client => 'client',
                        $target instanceof Role => 'role',
                        $target instanceof Group => 'group',
                        default => null,
                    },
                    'target_id' => $target !== null ? (string) $target->getKey() : null,
                    'target_name' => $target !== null ? $this->text($target->getAttribute('name')) : null,
                    'target_email' => $target instanceof User ? $this->text($target->email) : null,
                    'client_id' => $client instanceof Client ? (string) $client->id : null,
                    'client_name' => $client instanceof Client ? $this->text($client->name) : null,
                    'ip_address' => $request->ip(),
                    'user_agent' => $this->text($request->userAgent(), 1024),
                    'request_id' => $requestId,
                    'metadata' => $this->sanitize($safe),
                ]);
            });
        } catch (Throwable $exception) {
            try {
                Log::error('Security audit write failed.', ['event' => $event->value, 'exception_type' => $exception::class]);
            } catch (Throwable) {
                error_log('Security audit recording and fallback logging failed.');
            }
            throw new AuditWriteFailed;
        }
    }

    private function text(mixed $value, int $limit = 255): ?string
    {
        return is_string($value) ? Str::limit(preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? '', $limit, '') : null;
    }

    private function sanitize(mixed $value): mixed
    {
        if (is_array($value)) {
            $clean = [];
            foreach ($value as $key => $entry) {
                if (is_int($key) || ! preg_match('/password|secret|token|cookie|credential|recovery|session_id/i', $key) || in_array($key, ['password_changed', 'secret_changed'], true)) {
                    $clean[$key] = $this->sanitize($entry);
                }
            }

            return $clean;
        }

        return is_string($value) ? $this->text($value, 2048) : (is_scalar($value) || $value === null ? $value : null);
    }
}
