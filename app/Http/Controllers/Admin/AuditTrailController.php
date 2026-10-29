<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEventType;
use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AuditTrailController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'event' => ['nullable', Rule::enum(AuditEventType::class)],
            'outcome' => ['nullable', Rule::in(['success', 'failure', 'pending'])],
            'search' => ['nullable', 'string', 'max:255'],
            'client' => ['nullable', 'string', 'max:255'],
            'ip' => ['nullable', 'ip'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);
        $query = AuditEvent::query();
        foreach (['event' => 'event', 'outcome' => 'outcome', 'ip' => 'ip_address'] as $filter => $column) {
            if (! empty($filters[$filter])) {
                $query->where($column, $filters[$filter]);
            }
        }
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $query) use ($search): void {
                foreach (['actor_name', 'actor_email', 'target_name', 'target_email', 'target_id'] as $column) {
                    $query->orWhere($column, 'like', '%'.$search.'%');
                }
                if (ctype_digit($search)) {
                    $query->orWhere('actor_id', (int) $search);
                }
                $query->orWhere('metadata->attempted_email', 'like', '%'.$search.'%');
            });
        }
        if (! empty($filters['client'])) {
            $query->where(fn (Builder $query) => $query->where('client_id', $filters['client'])
                ->orWhere('client_name', 'like', '%'.$filters['client'].'%'));
        }
        if (! empty($filters['from'])) {
            $query->where('occurred_at', '>=', $filters['from'].' 00:00:00');
        }
        if (! empty($filters['to'])) {
            $query->where('occurred_at', '<', CarbonImmutable::parse($filters['to'], 'UTC')->addDay()->startOfDay());
        }

        return Inertia::render('admin/audit-trails/index', [
            'events' => $query->orderByDesc('occurred_at')->orderByDesc('id')
                ->paginate(25, ['id', 'occurred_at', 'event', 'outcome', 'reason', 'actor_name', 'actor_email', 'target_type', 'target_id', 'target_name', 'target_email', 'client_name', 'ip_address', 'metadata'])->withQueryString(),
            'filters' => (object) $filters,
            'eventTypes' => array_map(fn (AuditEventType $event): string => $event->value, AuditEventType::cases()),
            'retentionDays' => config('audit.retention_days'),
        ]);
    }

    public function show(AuditEvent $auditEvent): Response
    {
        return Inertia::render('admin/audit-trails/show', ['event' => $auditEvent]);
    }
}
