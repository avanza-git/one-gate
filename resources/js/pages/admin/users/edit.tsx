import { Form, Head } from '@inertiajs/react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import UserForm from '@/components/admin/user-form';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/admin/users';
import type {
    AuthorizedApplication,
    GroupOption,
    ManagedUser,
    RoleOption,
    UserSession,
} from '@/types';

export default function EditUser({
    user,
    roles,
    groups,
    sessions,
    applications,
}: {
    user: ManagedUser;
    roles: RoleOption[];
    groups: GroupOption[];
    sessions: UserSession[];
    applications: AuthorizedApplication[];
}) {
    return (
        <>
            <Head title={user.name} />

            <div className="max-w-2xl space-y-10 p-4">
                <div className="space-y-2">
                    <Heading title={user.name} description={user.email} />
                    <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                        Effective roles:
                        {user.effective_roles.length === 0 && <span>none</span>}
                        {user.effective_roles.map((role) => (
                            <Badge key={role} variant="secondary">
                                {role}
                            </Badge>
                        ))}
                    </div>
                </div>

                <UserForm
                    form={UserController.update.form(user.id)}
                    user={user}
                    roles={roles}
                    groups={groups}
                    submitLabel="Save changes"
                />

                <section className="space-y-4">
                    <div className="flex items-center justify-between gap-4">
                        <Heading
                            variant="small"
                            title="Browser sessions"
                            description={`${sessions.length} active`}
                        />
                        {sessions.length > 0 && (
                            <Form
                                {...UserController.destroySessions.form(
                                    user.id,
                                )}
                                options={{ preserveScroll: true }}
                            >
                                {({ processing }) => (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        disabled={processing}
                                    >
                                        End all sessions
                                    </Button>
                                )}
                            </Form>
                        )}
                    </div>
                    <ul className="divide-y rounded-lg border text-sm">
                        {sessions.map((session) => (
                            <li key={session.id} className="space-y-1 p-3">
                                <p className="truncate">
                                    {session.user_agent ?? 'Unknown device'}
                                </p>
                                <p className="text-muted-foreground">
                                    {session.ip_address} · {session.last_active}
                                </p>
                            </li>
                        ))}
                        {sessions.length === 0 && (
                            <li className="p-3 text-muted-foreground">
                                No active sessions.
                            </li>
                        )}
                    </ul>
                </section>

                <section className="space-y-4">
                    <div className="flex items-center justify-between gap-4">
                        <Heading
                            variant="small"
                            title="Authorized applications"
                            description="Clients holding active tokens for this user"
                        />
                        {applications.length > 0 && (
                            <Form
                                {...UserController.revokeTokens.form(user.id)}
                                options={{ preserveScroll: true }}
                            >
                                {({ processing }) => (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        disabled={processing}
                                    >
                                        Revoke all tokens
                                    </Button>
                                )}
                            </Form>
                        )}
                    </div>
                    <ul className="divide-y rounded-lg border text-sm">
                        {applications.map((application) => (
                            <li
                                key={application.id}
                                className="flex items-center justify-between gap-4 p-3"
                            >
                                <span className="font-medium">
                                    {application.name}
                                </span>
                                <span className="text-muted-foreground">
                                    {application.scopes.join(' ')}
                                </span>
                            </li>
                        ))}
                        {applications.length === 0 && (
                            <li className="p-3 text-muted-foreground">
                                No authorized applications.
                            </li>
                        )}
                    </ul>
                </section>
            </div>
        </>
    );
}

EditUser.layout = {
    breadcrumbs: [{ title: 'Users', href: index() }],
};
