import { Form, Head } from '@inertiajs/react';
import { Monitor } from 'lucide-react';
import SessionController from '@/actions/App/Http/Controllers/Settings/SessionController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/sessions';
import type { UserSession } from '@/types';

export default function Sessions({ sessions }: { sessions: UserSession[] }) {
    const hasOtherSessions = sessions.some((session) => !session.is_current);

    return (
        <>
            <Head title="Sessions" />

            <h1 className="sr-only">Sessions</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Browser sessions"
                    description="Devices where you are signed in to the SSO server"
                />

                <ul className="divide-y rounded-lg border">
                    {sessions.map((session) => (
                        <li
                            key={session.id}
                            className="flex items-center gap-3 p-4"
                        >
                            <Monitor className="size-5 shrink-0 text-muted-foreground" />
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm">
                                    {session.user_agent ?? 'Unknown device'}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {session.ip_address} · {session.last_active}
                                </p>
                            </div>
                            {session.is_current && (
                                <Badge variant="secondary">This device</Badge>
                            )}
                        </li>
                    ))}
                </ul>

                {hasOtherSessions && (
                    <Form
                        {...SessionController.destroy.form()}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        className="space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="password">
                                        Confirm your password to log out other
                                        sessions
                                    </Label>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        autoComplete="current-password"
                                        placeholder="Password"
                                    />
                                    <InputError message={errors.password} />
                                </div>
                                <Button
                                    variant="outline"
                                    disabled={processing}
                                    data-test="logout-other-sessions-button"
                                >
                                    Log out other sessions
                                </Button>
                            </>
                        )}
                    </Form>
                )}
            </div>
        </>
    );
}

Sessions.layout = {
    breadcrumbs: [{ title: 'Sessions', href: index() }],
};
