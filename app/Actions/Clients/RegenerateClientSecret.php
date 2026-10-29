<?php

namespace App\Actions\Clients;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEventType;
use App\Models\Passport\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class RegenerateClientSecret
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * Rotate the client secret and return the new plain-text value (only available once).
     */
    public function handle(Client $client): string
    {
        return DB::transaction(function () use ($client): string {
            $secret = Str::random(40);

            $client->forceFill(['secret' => $secret])->save();

            if (request()->user() && request()->routeIs('admin.*')) {
                $this->recordAuditEvent->handle(AuditEventType::ClientSecretRotated, $client, ['secret_changed' => true]);
            }

            return $secret;
        });
    }
}
