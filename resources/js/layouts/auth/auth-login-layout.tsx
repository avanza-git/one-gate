import { Link, usePage } from '@inertiajs/react';
import { Fingerprint, LockKeyhole } from 'lucide-react';
import type { ReactNode } from 'react';
import { home } from '@/routes';

export default function AuthLoginLayout({
    children,
    title = 'Welcome back.',
    description = 'Sign in to your account to continue.',
}: {
    children: ReactNode;
    title?: string;
    description?: string;
}) {
    const { name } = usePage().props;

    return (
        <div className="auth-theme min-h-svh bg-(--auth-panel) p-4 text-foreground md:p-8 motion-reduce:[&_*]:animate-none motion-reduce:[&_*]:transition-none [&_:is(a,button,input):focus-visible]:outline-2 [&_:is(a,button,input):focus-visible]:outline-offset-4 [&_:is(a,button,input):focus-visible]:outline-ring [&_:is(a,button,input):focus-visible]:transition-none">
            <div className="mx-auto grid min-h-[calc(100svh-32px)] max-w-[1320px] grid-cols-1 md:min-h-[calc(100svh-64px)] md:grid-cols-2">
                <aside
                    className="relative hidden min-h-[704px] flex-col overflow-clip bg-(--auth-panel) pt-6 pr-[clamp(24px,4vw,64px)] pb-4 pl-4 text-(--auth-panel-text) md:flex [&_a:focus-visible]:outline-(--auth-art)"
                    aria-label="Single sign-on"
                >
                    <Link
                        href={home()}
                        className="inline-flex max-w-full items-center gap-3 self-start text-[19px] font-semibold wrap-anywhere"
                    >
                        <Fingerprint
                            aria-hidden="true"
                            className="size-8 shrink-0 stroke-[1.5]"
                        />
                        <span>{name}</span>
                    </Link>

                    <div className="relative z-1 mt-[clamp(48px,6vh,80px)]">
                        <h2 className="min-w-0 text-[clamp(42px,4.7vw,68px)] leading-[1.1] font-semibold tracking-[-0.045em] wrap-break-word">
                            One account.
                            <br />
                            All your apps.
                        </h2>
                        <p className="mt-6 max-w-[330px] text-base leading-[1.7] text-(--auth-panel-muted)">
                            Your work starts here. One sign-in connects you to
                            your organisation’s applications.
                        </p>
                    </div>

                    <div
                        className="relative mx-auto my-7 grid aspect-square w-[min(184px,85%)] shrink-0 place-items-center rounded-full border border-(--auth-art-line) p-6 before:absolute before:inset-3 before:rounded-full before:border before:border-dashed before:border-(--auth-art-line) before:content-['']"
                        aria-hidden="true"
                    >
                        <div className="grid size-full place-items-center rounded-full border border-(--auth-art-line) text-(--auth-art)">
                            <Fingerprint className="size-20 stroke-1" />
                        </div>
                    </div>

                    <p className="mt-auto flex items-center gap-2 text-xs leading-normal text-(--auth-panel-muted)">
                        <LockKeyhole
                            aria-hidden="true"
                            className="size-3.5 shrink-0"
                        />
                        Your organisation’s single sign-on
                    </p>
                </aside>

                <div className="flex min-w-0 flex-col rounded-[14px] border border-border bg-background px-6 pt-7 pb-6 md:rounded-[20px] md:px-12 md:pt-12 md:pb-7">
                    <header className="mb-9 text-primary md:hidden">
                        <Link
                            href={home()}
                            className="inline-flex max-w-full items-center gap-3 self-start text-[19px] font-semibold wrap-anywhere"
                        >
                            <Fingerprint
                                aria-hidden="true"
                                className="size-8 shrink-0 stroke-[1.5]"
                            />
                            <span>{name}</span>
                        </Link>
                    </header>

                    <main
                        className="m-auto w-full max-w-sm pt-6 pb-11 md:pb-12"
                        id="main-content"
                    >
                        <div className="mb-8">
                            <h1 className="min-w-0 text-[32px] leading-[1.15] font-semibold tracking-[-0.04em] wrap-break-word md:text-4xl">
                                {title}
                            </h1>
                            <p className="mt-3 text-[15px] leading-[1.6] text-muted-foreground">
                                {description}
                            </p>
                        </div>
                        {children}
                    </main>

                    <footer className="flex items-center justify-center gap-2 text-center text-xs leading-normal text-muted-foreground">
                        <LockKeyhole
                            aria-hidden="true"
                            className="size-3.5 shrink-0"
                        />
                        One account for your connected applications
                    </footer>
                </div>
            </div>
        </div>
    );
}
