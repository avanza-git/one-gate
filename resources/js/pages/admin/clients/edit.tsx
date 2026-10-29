import { Form, Head } from '@inertiajs/react';
import ClientController from '@/actions/App/Http/Controllers/Admin/ClientController';
import ClientForm from '@/components/admin/client-form';
import SecretNotice from '@/components/admin/secret-notice';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/admin/clients';
import type { OAuthClient } from '@/types';

function Detail({ label, value }: { label: string; value: string }) {
    return (
        <div className="grid gap-1 sm:grid-cols-3">
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd className="font-mono text-sm break-all select-all sm:col-span-2">
                {value}
            </dd>
        </div>
    );
}

export default function EditClient({
    client,
    issuer,
}: {
    client: OAuthClient;
    issuer: string;
}) {
    return (
        <>
            <Head title={client.name} />

            <div className="max-w-2xl space-y-10 p-4">
                <Heading
                    title={client.name}
                    description="Client settings and OpenID Connect credentials"
                />

                <SecretNotice />

                <section className="space-y-4">
                    <Heading variant="small" title="Credentials" />
                    <dl className="space-y-3 rounded-lg border p-4">
                        <Detail label="Client ID" value={client.id} />
                        <Detail
                            label="Client type"
                            value={
                                client.confidential
                                    ? 'Confidential (client_secret_post / basic)'
                                    : 'Public (PKCE, no secret)'
                            }
                        />
                        <Detail
                            label="Discovery URL"
                            value={`${issuer}/.well-known/openid-configuration`}
                        />
                    </dl>

                    {client.confidential && (
                        <Form
                            {...ClientController.regenerateSecret.form(
                                client.id,
                            )}
                            options={{ preserveScroll: true }}
                            onBefore={() =>
                                confirm(
                                    'Regenerate the secret? Apps using the current secret will stop working.',
                                )
                            }
                        >
                            {({ processing }) => (
                                <Button
                                    variant="outline"
                                    disabled={processing}
                                    data-test="regenerate-secret-button"
                                >
                                    Regenerate secret
                                </Button>
                            )}
                        </Form>
                    )}
                </section>

                <section className="space-y-4">
                    <Heading variant="small" title="Settings" />
                    <ClientForm
                        form={ClientController.update.form(client.id)}
                        client={client}
                        submitLabel="Save changes"
                    />
                </section>

                <section className="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10">
                    <Heading
                        variant="small"
                        title="Delete client"
                        description="Revokes the client and all tokens issued to it"
                    />
                    <Form
                        {...ClientController.destroy.form(client.id)}
                        onBefore={() =>
                            confirm(
                                `Delete ${client.name}? This cannot be undone.`,
                            )
                        }
                    >
                        {({ processing }) => (
                            <Button variant="destructive" disabled={processing}>
                                Delete client
                            </Button>
                        )}
                    </Form>
                </section>
            </div>
        </>
    );
}

EditClient.layout = {
    breadcrumbs: [{ title: 'Clients', href: index() }],
};
