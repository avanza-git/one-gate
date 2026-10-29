import { Head, usePage } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import ApplicationLogo from '@/components/application-logo';
import Heading from '@/components/heading';
import { dashboard } from '@/routes';
import type { AuthorizedApplication } from '@/types';

export default function Dashboard({
    applications,
}: {
    applications: AuthorizedApplication[];
}) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title={`Welcome, ${auth.user.name}`}
                    description="Your single sign-on account. Applications you have signed in to appear below."
                />

                {applications.length === 0 ? (
                    <div className="rounded-xl border border-dashed p-12 text-center text-muted-foreground">
                        You haven’t signed in to any applications yet.
                    </div>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {applications.map((application) => {
                            const content = (
                                <>
                                    <ApplicationLogo
                                        src={application.logo_url}
                                    />
                                    <div className="min-w-0 flex-1">
                                        <p className="flex items-center gap-1 font-medium">
                                            {application.name}
                                            {application.url && (
                                                <ExternalLink className="size-3.5 text-muted-foreground" />
                                            )}
                                        </p>
                                        <p className="line-clamp-2 text-sm text-muted-foreground">
                                            {application.description ??
                                                `Last signed in ${application.last_used}`}
                                        </p>
                                    </div>
                                </>
                            );

                            return application.url ? (
                                <a
                                    key={application.id}
                                    href={application.url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="flex gap-3 rounded-xl border p-4 hover:bg-muted/50"
                                >
                                    {content}
                                </a>
                            ) : (
                                <div
                                    key={application.id}
                                    className="flex gap-3 rounded-xl border p-4"
                                >
                                    {content}
                                </div>
                            );
                        })}
                    </div>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
