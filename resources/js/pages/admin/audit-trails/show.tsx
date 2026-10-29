import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/admin/audit-trails';
import { auditTime, eventLabel } from '@/types/audit';
import type { AuditEvent } from '@/types/audit';

function object(value: unknown): Record<string, unknown> {
    return value !== null && typeof value === 'object' && !Array.isArray(value)
        ? (value as Record<string, unknown>)
        : {};
}

function display(value: unknown): string {
    return value === undefined || value === null
        ? '—'
        : typeof value === 'string'
          ? value
          : JSON.stringify(value, null, 2);
}

export default function AuditTrailShow({ event }: { event: AuditEvent }) {
    const before = object(event.metadata.before);
    const after = object(event.metadata.after);
    const fields = [
        ...new Set([...Object.keys(before), ...Object.keys(after)]),
    ];
    const details = {
        'Time (UTC)': auditTime(event.occurred_at),
        Actor: event.actor_name ?? 'Unauthenticated',
        'Actor email': event.actor_email,
        'Actor ID': event.actor_id,
        Target: event.target_name,
        'Target type': event.target_type,
        'Target ID': event.target_id,
        'Target email': event.target_email,
        Application: event.client_name,
        'Application ID': event.client_id,
        Reason: event.reason,
        'IP address': event.ip_address,
        Browser: event.user_agent,
        'Request ID': event.request_id,
    };
    return (
        <>
            <Head title={`Audit event #${event.id}`} />
            <div className="space-y-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={eventLabel(event.event)}
                        description={`Audit event #${event.id}. Identity snapshots reflect the time of the event.`}
                    />
                    <Badge
                        variant={
                            event.outcome === 'failure'
                                ? 'destructive'
                                : 'secondary'
                        }
                    >
                        {event.outcome}
                    </Badge>
                </div>
                <Button variant="outline" asChild>
                    <Link href={index()}>Back to audit trail</Link>
                </Button>
                <dl className="grid gap-x-8 gap-y-5 rounded-xl border p-5 sm:grid-cols-2">
                    {Object.entries(details).map(([label, value]) => (
                        <div key={label} className="min-w-0">
                            <dt className="text-sm text-muted-foreground">
                                {label}
                            </dt>
                            <dd className="mt-1 text-sm wrap-anywhere">
                                {display(value)}
                            </dd>
                        </div>
                    ))}
                </dl>
                {fields.length > 0 && (
                    <section className="space-y-3">
                        <h2 className="font-semibold">Recorded values</h2>
                        <div className="overflow-x-auto rounded-xl border">
                            <table className="w-full min-w-[500px] text-left text-sm">
                                <thead className="bg-muted/50">
                                    <tr>
                                        <th scope="col" className="p-4">
                                            Field
                                        </th>
                                        <th scope="col" className="p-4">
                                            Before
                                        </th>
                                        <th scope="col" className="p-4">
                                            After
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {fields.map((field) => (
                                        <tr key={field} className="align-top">
                                            <th
                                                scope="row"
                                                className="p-4 font-medium"
                                            >
                                                {field.replaceAll('_', ' ')}
                                            </th>
                                            <td className="max-w-sm p-4 wrap-anywhere whitespace-pre-wrap">
                                                {display(before[field])}
                                            </td>
                                            <td className="max-w-sm p-4 wrap-anywhere whitespace-pre-wrap">
                                                {display(after[field])}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                )}
                {Object.keys(event.metadata).some(
                    (key) => key !== 'before' && key !== 'after',
                ) && (
                    <section className="space-y-3">
                        <h2 className="font-semibold">Additional context</h2>
                        <dl className="grid gap-4 rounded-xl border p-5 sm:grid-cols-2">
                            {Object.entries(event.metadata)
                                .filter(
                                    ([key]) =>
                                        key !== 'before' && key !== 'after',
                                )
                                .map(([key, value]) => (
                                    <div key={key}>
                                        <dt className="text-sm text-muted-foreground">
                                            {key.replaceAll('_', ' ')}
                                        </dt>
                                        <dd className="mt-1 text-sm wrap-anywhere whitespace-pre-wrap">
                                            {display(value)}
                                        </dd>
                                    </div>
                                ))}
                        </dl>
                    </section>
                )}
            </div>
        </>
    );
}

AuditTrailShow.layout = {
    breadcrumbs: [{ title: 'Audit trail', href: index() }],
};
