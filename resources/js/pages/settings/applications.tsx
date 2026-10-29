import { Form, Head } from '@inertiajs/react';
import ApplicationController from '@/actions/App/Http/Controllers/Settings/ApplicationController';
import ApplicationLogo from '@/components/application-logo';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/applications';
import type { AuthorizedApplication } from '@/types';

export default function Applications({
    applications,
}: {
    applications: AuthorizedApplication[];
}) {
    return (
        <>
            <Head title="Applications" />

            <h1 className="sr-only">Applications</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Authorized applications"
                    description="Apps you have signed in to with this account. Revoking access signs you out of the app."
                />

                <ul className="divide-y rounded-lg border">
                    {applications.map((application) => (
                        <li
                            key={application.id}
                            className="flex items-center gap-4 p-4"
                        >
                            <ApplicationLogo src={application.logo_url} />
                            <div className="min-w-0 flex-1">
                                <p className="font-medium">
                                    {application.name}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {application.scopes.join(', ')} · last
                                    authorized {application.last_used}
                                </p>
                            </div>
                            <Form
                                {...ApplicationController.destroy.form(
                                    application.id,
                                )}
                                options={{ preserveScroll: true }}
                            >
                                {({ processing }) => (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        disabled={processing}
                                        data-test="revoke-application-button"
                                    >
                                        Revoke
                                    </Button>
                                )}
                            </Form>
                        </li>
                    ))}
                    {applications.length === 0 && (
                        <li className="p-4 text-sm text-muted-foreground">
                            You haven’t authorized any applications yet.
                        </li>
                    )}
                </ul>
            </div>
        </>
    );
}

Applications.layout = {
    breadcrumbs: [{ title: 'Applications', href: index() }],
};
