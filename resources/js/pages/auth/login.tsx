import { Form, Head } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import ApplicationLogo from '@/components/application-logo';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import AuthLoginLayout from '@/layouts/auth/auth-login-layout';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import PasskeyVerify from '@/components/passkey-verify';

type Service = {
    name: string;
    url: string | null;
    logo_url: string | null;
};

type Props = {
    status?: string;
    canResetPassword: boolean;
    service: Service | null;
};

export default function Login({ status, canResetPassword, service }: Props) {
    return (
        <>
            <Head title="Log in" />

            {service && (
                <div
                    className="mb-6 flex items-center gap-3 border-y border-border py-3.5 wrap-anywhere [&>:first-child]:shrink-0"
                    data-test="login-service"
                >
                    <ApplicationLogo src={service.logo_url} />
                    <div className="min-w-0 text-sm">
                        <p>
                            Sign in to continue to{' '}
                            <span className="font-semibold">
                                {service.name}
                            </span>
                        </p>
                        {service.url && (
                            <p
                                className="truncate text-muted-foreground"
                                title={service.url}
                            >
                                {new URL(service.url).host}
                            </p>
                        )}
                    </div>
                </div>
            )}

            {status && (
                <div
                    className="mb-6 rounded-md bg-(--auth-success-surface) px-3.5 py-3 text-sm leading-normal text-(--auth-success)"
                    role="status"
                >
                    {status}
                </div>
            )}

            <PasskeyVerify
                buttonClassName="min-h-12 rounded-lg text-[15px] shadow-none"
                separatorClassName="normal-case"
            />

            <Form {...store.form()} resetOnSuccess={['password']}>
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-5">
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email address</Label>
                                <Input
                                    className="min-h-12 rounded-lg bg-muted px-3.5 text-[15px] shadow-none focus:bg-background md:text-[15px]"
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus
                                    autoComplete="email"
                                    placeholder="email@example.com"
                                    aria-invalid={!!errors.email}
                                    aria-describedby={
                                        errors.email ? 'email-error' : undefined
                                    }
                                />
                                <InputError
                                    id="email-error"
                                    message={errors.email}
                                />
                            </div>

                            <div className="grid gap-2">
                                <div className="flex items-center">
                                    <Label htmlFor="password">Password</Label>
                                    {canResetPassword && (
                                        <TextLink
                                            href={request()}
                                            className="ml-auto text-[13px] text-primary decoration-border"
                                        >
                                            Forgot password?
                                        </TextLink>
                                    )}
                                </div>
                                <PasswordInput
                                    className="min-h-12 rounded-lg bg-muted pr-11 pl-3.5 text-[15px] shadow-none focus:bg-background md:text-[15px]"
                                    id="password"
                                    name="password"
                                    required
                                    autoComplete="current-password"
                                    placeholder="Enter your password"
                                    aria-invalid={!!errors.password}
                                    aria-describedby={
                                        errors.password
                                            ? 'password-error'
                                            : undefined
                                    }
                                />
                                <InputError
                                    id="password-error"
                                    message={errors.password}
                                />
                            </div>

                            <div className="flex items-center space-x-3">
                                <Checkbox id="remember" name="remember" />
                                <Label htmlFor="remember">Remember me</Label>
                            </div>

                            <Button
                                type="submit"
                                className="mt-1 min-h-12 w-full justify-between rounded-lg px-4.5 text-[15px] shadow-none"
                                disabled={processing}
                                data-test="login-button"
                            >
                                {processing && <Spinner />}
                                {processing ? 'Signing in…' : 'Sign in'}
                                {!processing && (
                                    <ArrowRight aria-hidden="true" />
                                )}
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Login.layout = AuthLoginLayout;
