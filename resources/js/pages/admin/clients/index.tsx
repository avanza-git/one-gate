import { Head, Link } from '@inertiajs/react';
import { AppWindow, Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/admin/clients';
import type { OAuthClient } from '@/types';

export default function ClientsIndex({ clients }: { clients: OAuthClient[] }) {
    return (
        <>
            <Head title="Clients" />

            <div className="space-y-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Clients"
                        description="Applications that sign users in through this SSO server"
                    />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus /> New client
                        </Link>
                    </Button>
                </div>

                {clients.length === 0 ? (
                    <div className="flex flex-col items-center gap-2 rounded-xl border border-dashed p-12 text-center text-muted-foreground">
                        <AppWindow className="size-8" />
                        <p>No clients registered yet.</p>
                    </div>
                ) : (
                    <div className="divide-y rounded-xl border">
                        {clients.map((client) => (
                            <Link
                                key={client.id}
                                href={edit(client.id)}
                                className="flex items-center justify-between gap-4 p-4 hover:bg-muted/50"
                            >
                                <div className="min-w-0 space-y-1">
                                    <p className="font-medium">{client.name}</p>
                                    <p className="truncate font-mono text-xs text-muted-foreground">
                                        {client.id}
                                    </p>
                                </div>
                                <div className="flex shrink-0 items-center gap-2">
                                    <Badge variant="outline">
                                        {client.confidential
                                            ? 'Confidential'
                                            : 'Public'}
                                    </Badge>
                                    {client.skips_authorization && (
                                        <Badge variant="secondary">
                                            First-party
                                        </Badge>
                                    )}
                                    <span className="text-xs text-muted-foreground">
                                        {client.active_tokens_count} active
                                        tokens
                                    </span>
                                </div>
                            </Link>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

ClientsIndex.layout = {
    breadcrumbs: [{ title: 'Clients', href: index() }],
};
