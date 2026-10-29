import { Head, usePage } from '@inertiajs/react';
import { Check, ShieldCheck } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { approve, deny } from '@/routes/passport/authorizations';

type Scope = {
    id: string;
    description: string;
};

type Props = {
    client: {
        id: string;
        name: string;
        description: string | null;
        logo_url: string | null;
    };
    scopes: Scope[];
    authToken: string;
    state: string | null;
    csrfToken: string;
};

/**
 * Approve/deny post plain HTML forms because Passport answers with a redirect
 * to the client application, which an Inertia (XHR) visit cannot follow.
 */
function HiddenFields({ client, authToken, state, csrfToken }: Props) {
    return (
        <>
            <input type="hidden" name="_token" value={csrfToken} />
            <input type="hidden" name="state" value={state ?? ''} />
            <input type="hidden" name="client_id" value={client.id} />
            <input type="hidden" name="auth_token" value={authToken} />
        </>
    );
}

export default function Authorize(props: Props) {
    const { client, scopes } = props;
    const { auth } = usePage().props;

    return (
        <>
            <Head title={`Authorize ${client.name}`} />

            <div className="flex flex-col items-center gap-3 text-center">
                {client.logo_url ? (
                    <img
                        src={client.logo_url}
                        alt=""
                        className="size-14 rounded-lg object-contain"
                    />
                ) : (
                    <div className="flex size-14 items-center justify-center rounded-lg bg-muted">
                        <ShieldCheck className="size-7 text-muted-foreground" />
                    </div>
                )}
                <p className="text-sm text-muted-foreground">
                    <span className="font-medium text-foreground">
                        {client.name}
                    </span>{' '}
                    is requesting access to your account{' '}
                    <span className="font-medium text-foreground">
                        {auth.user.email}
                    </span>
                    .
                </p>
                {client.description && (
                    <p className="text-xs text-muted-foreground">
                        {client.description}
                    </p>
                )}
            </div>

            {scopes.length > 0 && (
                <div className="rounded-lg border p-4">
                    <p className="mb-3 text-sm font-medium">
                        This application will be able to:
                    </p>
                    <ul className="space-y-2" data-test="requested-scopes">
                        {scopes.map((scope) => (
                            <li
                                key={scope.id}
                                className="flex items-start gap-2 text-sm"
                            >
                                <Check className="mt-0.5 size-4 shrink-0 text-green-600" />
                                {scope.description}
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            <div className="flex gap-3">
                <form method="post" action={deny.url()} className="flex-1">
                    <HiddenFields {...props} />
                    <input type="hidden" name="_method" value="DELETE" />
                    <Button
                        type="submit"
                        variant="outline"
                        className="w-full"
                        data-test="deny-button"
                    >
                        Cancel
                    </Button>
                </form>
                <form method="post" action={approve.url()} className="flex-1">
                    <HiddenFields {...props} />
                    <Button
                        type="submit"
                        className="w-full"
                        data-test="approve-button"
                    >
                        Authorize
                    </Button>
                </form>
            </div>
        </>
    );
}

Authorize.layout = {
    title: 'Authorize application',
    description: 'Review the permissions requested by this application.',
};
