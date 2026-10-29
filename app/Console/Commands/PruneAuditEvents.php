<?php

namespace App\Console\Commands;

use App\Models\AuditEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneAuditEvents extends Command
{
    protected $signature = 'audit:prune {--dry-run : Count expired records without deleting them}';

    protected $description = 'Expire security audit events older than the configured retention period';

    public function handle(): int
    {
        $days = (int) config('audit.retention_days');
        if ($days < 1) {
            $this->error('AUDIT_RETENTION_DAYS must be at least 1. Nothing was deleted.');

            return self::FAILURE;
        }
        $expired = AuditEvent::query()->where('occurred_at', '<', now('UTC')->subDays($days));
        if ($this->option('dry-run')) {
            $this->info($expired->count().' audit events would be pruned.');

            return self::SUCCESS;
        }
        $deleted = 0;
        $expired->select('id')->chunkById(500, function ($events) use (&$deleted): void {
            $deleted += DB::table('audit_events')->whereIn('id', $events->pluck('id'))->delete();
        });
        $this->info($deleted.' audit events pruned.');

        return self::SUCCESS;
    }
}
