export type AuditEvent = {
    id: number;
    occurred_at: string;
    event: string;
    outcome: 'success' | 'failure' | 'pending';
    reason: string | null;
    actor_id: number | null;
    actor_name: string | null;
    actor_email: string | null;
    target_type: string | null;
    target_id: string | null;
    target_name: string | null;
    target_email: string | null;
    client_id: string | null;
    client_name: string | null;
    ip_address: string | null;
    user_agent: string | null;
    request_id: string;
    metadata: Record<string, unknown>;
};

export function eventLabel(value: string): string {
    return value.replaceAll('.', ' / ').replaceAll('_', ' ');
}

export function auditTime(value: string): string {
    return new Date(value).toLocaleString(undefined, { timeZone: 'UTC' });
}
