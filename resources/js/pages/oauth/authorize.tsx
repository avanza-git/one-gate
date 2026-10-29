import { Head, usePage } from '@inertiajs/react';
import { Check, ShieldCheck } from 'lucide-react';
import { Button } from '@/components/ui/button';
import AuthLoginLayout from '@/layouts/auth/auth-login-layout';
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

            <div className="mb-6 flex items-center gap-3.5 wrap-anywhere">
                {client.logo_url ? (
                    <img
                        src={client.logo_url}
                        alt=""
                        className="size-12 shrink-0 rounded-[10px] object-contain"
                    />
                ) : (
                    <div className="grid size-12 shrink-0 place-items-center rounded-[10px] bg-muted text-primary">
                        <ShieldCheck
                            aria-hidden="true"
                            className="size-6 stroke-[1.5]"
                        />
                    </div>
                )}
                <div className="min-w-0">
                    <h2 className="text-base leading-normal font-semibold">
                        {client.name}
                    </h2>
                    {client.description && (
                        <p className="mt-1 text-[13px] leading-[1.6] text-muted-foreground">
                            {client.description}
                        </p>
                    )}
                </div>
            </div>

            <p className="mb-6 text-sm leading-[1.6] wrap-anywhere text-muted-foreground">
                Requesting access to your account
                <strong className="mt-0.5 block font-medium text-foreground">
                    {auth.user.email}
                </strong>
            </p>

            {scopes.length > 0 && (
                <section
                    className="border-y border-border py-5"
                    aria-labelledby="permissions-heading"
                >
                    <h2
                        id="permissions-heading"
                        className="mb-4 text-sm font-semibold"
                    >
                        This application will be able to:
                    </h2>
                    <ul className="grid gap-3" data-test="requested-scopes">
                        {scopes.map((scope) => (
                            <li
                                key={scope.id}
                                className="flex items-start gap-2.5 text-sm leading-normal wrap-anywhere"
                            >
                                <Check
                                    aria-hidden="true"
                                    className="mt-0.75 size-4 shrink-0 text-primary"
                                />
                                <span>{scope.description}</span>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            <p className="my-5 text-[13px] leading-[1.6] text-muted-foreground">
                Only continue if you trust this application.
            </p>

            <div className="grid grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] gap-3">
                <form method="post" action={deny.url()}>
                    <HiddenFields {...props} />
                    <input type="hidden" name="_method" value="DELETE" />
                    <Button
                        type="submit"
                        variant="outline"
                        className="min-h-12 w-full rounded-lg text-[15px] shadow-none"
                        data-test="deny-button"
                    >
                        Cancel
                    </Button>
                </form>
                <form method="post" action={approve.url()}>
                    <HiddenFields {...props} />
                    <Button
                        type="submit"
                        className="min-h-12 w-full rounded-lg text-[15px] shadow-none"
                        data-test="approve-button"
                    >
                        <ShieldCheck aria-hidden="true" />
                        Authorize
                    </Button>
                </form>
            </div>
        </>
    );
}

Authorize.layout = () => [
    AuthLoginLayout,
    {
        title: 'Authorize access.',
        description:
            'Review the permissions before connecting this application.',
    },
];
