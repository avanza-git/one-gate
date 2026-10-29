import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, show } from '@/routes/admin/audit-trails';
import type { Paginated } from '@/types';
import { auditTime, eventLabel } from '@/types/audit';
import type { AuditEvent } from '@/types/audit';

type Filters = Partial<
    Record<
        'event' | 'outcome' | 'search' | 'client' | 'ip' | 'from' | 'to',
        string
    >
>;

export default function AuditTrailIndex({
    events,
    filters,
    eventTypes,
    retentionDays,
}: {
    events: Paginated<AuditEvent>;
    filters: Filters;
    eventTypes: string[];
    retentionDays: number;
}) {
    return (
        <>
            <Head title="Security audit trail" />
            <div className="space-y-6 p-4 md:p-6">
                <Heading
                    title="Security audit trail"
                    description={`Sign-ins and administrative changes. Records are retained for ${retentionDays} days. All times are UTC.`}
                />
                <Form
                    {...index.form()}
                    options={{ preserveState: true }}
                    className="space-y-4"
                >
                    {({ errors }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="audit-search">
                                        Actor or target
                                    </Label>
                                    <Input
                                        id="audit-search"
                                        name="search"
                                        defaultValue={filters.search}
                                        placeholder="Name, email, or ID"
                                    />
                                    <InputError message={errors.search} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="audit-event">Event</Label>
                                    <select
                                        id="audit-event"
                                        name="event"
                                        defaultValue={filters.event ?? ''}
                                        className="h-9 min-w-0 rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-2 focus-visible:outline-ring"
                                    >
                                        <option value="">All events</option>
                                        {eventTypes.map((event) => (
                                            <option key={event} value={event}>
                                                {eventLabel(event)}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.event} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="audit-outcome">
                                        Outcome
                                    </Label>
                                    <select
                                        id="audit-outcome"
                                        name="outcome"
                                        defaultValue={filters.outcome ?? ''}
                                        className="h-9 rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-2 focus-visible:outline-ring"
                                    >
                                        <option value="">All outcomes</option>
                                        <option value="success">Success</option>
                                        <option value="failure">Failure</option>
                                        <option value="pending">
                                            Pending challenge
                                        </option>
                                    </select>
                                    <InputError message={errors.outcome} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="audit-client">
                                        Application
                                    </Label>
                                    <Input
                                        id="audit-client"
                                        name="client"
                                        defaultValue={filters.client}
                                        placeholder="Application name or ID"
                                    />
                                    <InputError message={errors.client} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="audit-ip">IP address</Label>
                                    <Input
                                        id="audit-ip"
                                        name="ip"
                                        defaultValue={filters.ip}
                                        placeholder="Exact IPv4 or IPv6 address"
                                    />
                                    <InputError message={errors.ip} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="audit-from">
                                        From (UTC)
                                    </Label>
                                    <Input
                                        id="audit-from"
                                        name="from"
                                        type="date"
                                        defaultValue={filters.from}
                                    />
                                    <InputError message={errors.from} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="audit-to">
                                        Through (UTC)
                                    </Label>
                                    <Input
                                        id="audit-to"
                                        name="to"
                                        type="date"
                                        defaultValue={filters.to}
                                    />
                                    <InputError message={errors.to} />
                                </div>
                                <div className="flex items-end gap-2">
                                    <Button type="submit">Apply filters</Button>
                                    <Button variant="outline" asChild>
                                        <Link href={index()}>Reset</Link>
                                    </Button>
                                </div>
                            </div>
                        </>
                    )}
                </Form>
                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full min-w-[900px] text-left text-sm">
                        <caption className="sr-only">
                            Security audit events, newest first. Times are UTC.
                        </caption>
                        <thead className="bg-muted/50">
                            <tr>
                                {[
                                    'Time (UTC)',
                                    'Event',
                                    'Actor',
                                    'Target',
                                    'Application',
                                    'IP address',
                                    'Outcome',
                                ].map((heading) => (
                                    <th
                                        key={heading}
                                        scope="col"
                                        className="p-4 font-medium"
                                    >
                                        {heading}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {events.data.map((event) => (
                                <tr
                                    key={event.id}
                                    className="align-top hover:bg-muted/30"
                                >
                                    <td className="p-4 whitespace-nowrap">
                                        {auditTime(event.occurred_at)}
                                    </td>
                                    <td className="p-4">
                                        <Link
                                            href={show(event.id)}
                                            className="font-medium underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-ring"
                                        >
                                            {eventLabel(event.event)}
                                        </Link>
                                    </td>
                                    <td className="max-w-52 p-4 wrap-anywhere">
                                        {event.actor_name ?? 'Unauthenticated'}
                                        <p className="text-xs text-muted-foreground">
                                            {event.actor_email ??
                                                (typeof event.metadata
                                                    .attempted_email ===
                                                'string'
                                                    ? event.metadata
                                                          .attempted_email
                                                    : '')}
                                        </p>
                                    </td>
                                    <td className="max-w-48 p-4 wrap-anywhere">
                                        {event.target_name ?? '—'}
                                        <p className="text-xs text-muted-foreground">
                                            {event.target_type}
                                            {event.target_id
                                                ? ` #${event.target_id}`
                                                : ''}
                                        </p>
                                    </td>
                                    <td className="max-w-40 p-4 wrap-anywhere">
                                        {event.client_name ?? '—'}
                                    </td>
                                    <td className="p-4">
                                        {event.ip_address ?? '—'}
                                    </td>
                                    <td className="p-4">
                                        <Badge
                                            variant={
                                                event.outcome === 'failure'
                                                    ? 'destructive'
                                                    : 'secondary'
                                            }
                                        >
                                            {event.outcome}
                                        </Badge>
                                    </td>
                                </tr>
                            ))}
                            {events.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={7}
                                        className="p-10 text-center text-muted-foreground"
                                    >
                                        No audit events match these filters.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
                    <span className="text-muted-foreground">
                        {events.total} events — page {events.current_page} of{' '}
                        {events.last_page}
                    </span>
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            disabled={!events.prev_page_url}
                            asChild={!!events.prev_page_url}
                        >
                            {events.prev_page_url ? (
                                <Link href={events.prev_page_url}>
                                    Previous
                                </Link>
                            ) : (
                                'Previous'
                            )}
                        </Button>
                        <Button
                            variant="outline"
                            disabled={!events.next_page_url}
                            asChild={!!events.next_page_url}
                        >
                            {events.next_page_url ? (
                                <Link href={events.next_page_url}>Next</Link>
                            ) : (
                                'Next'
                            )}
                        </Button>
                    </div>
                </div>
            </div>
        </>
    );
}

AuditTrailIndex.layout = {
    breadcrumbs: [{ title: 'Audit trail', href: index() }],
};
