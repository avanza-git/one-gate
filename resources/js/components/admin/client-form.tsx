import { Form } from '@inertiajs/react';
import type { FormComponentProps } from '@inertiajs/core';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import type { OAuthClient } from '@/types';

type Props = {
    form: Pick<FormComponentProps, 'action' | 'method'>;
    client?: OAuthClient;
    submitLabel: string;
};

export default function ClientForm({ form, client, submitLabel }: Props) {
    return (
        <Form
            {...form}
            options={{ preserveScroll: true }}
            className="space-y-6"
        >
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="name">Name</Label>
                        <Input
                            id="name"
                            name="name"
                            defaultValue={client?.name}
                            required
                            placeholder="My application"
                        />
                        <InputError message={errors.name} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="description">Description</Label>
                        <Textarea
                            id="description"
                            name="description"
                            defaultValue={client?.description ?? ''}
                            placeholder="Shown to users on the consent screen"
                        />
                        <InputError message={errors.description} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="logo_url">Logo URL</Label>
                        <Input
                            id="logo_url"
                            name="logo_url"
                            type="url"
                            defaultValue={client?.logo_url ?? ''}
                            placeholder="https://example.com/logo.png"
                        />
                        <InputError message={errors.logo_url} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="redirect_uris">Redirect URIs</Label>
                        <Textarea
                            id="redirect_uris"
                            name="redirect_uris"
                            defaultValue={client?.redirect_uris.join('\n')}
                            required
                            rows={3}
                            className="font-mono"
                            placeholder="https://app.example.com/callback"
                        />
                        <p className="text-xs text-muted-foreground">
                            One URI per line.
                        </p>
                        <InputError
                            message={
                                errors.redirect_uris ??
                                errors['redirect_uris.0']
                            }
                        />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="post_logout_redirect_uris">
                            Post-logout redirect URIs
                        </Label>
                        <Textarea
                            id="post_logout_redirect_uris"
                            name="post_logout_redirect_uris"
                            defaultValue={client?.post_logout_redirect_uris.join(
                                '\n',
                            )}
                            rows={2}
                            className="font-mono"
                            placeholder="https://app.example.com/"
                        />
                        <InputError
                            message={errors['post_logout_redirect_uris.0']}
                        />
                    </div>

                    {!client && (
                        <div className="flex items-start gap-3">
                            <Checkbox
                                id="confidential"
                                name="confidential"
                                defaultChecked
                            />
                            <div className="grid gap-1">
                                <Label htmlFor="confidential">
                                    Confidential client
                                </Label>
                                <p className="text-xs text-muted-foreground">
                                    Server-side apps that can keep a secret.
                                    Uncheck for SPAs and mobile apps (PKCE
                                    only).
                                </p>
                            </div>
                        </div>
                    )}

                    <div className="flex items-start gap-3">
                        <Checkbox
                            id="skips_authorization"
                            name="skips_authorization"
                            defaultChecked={client?.skips_authorization}
                        />
                        <div className="grid gap-1">
                            <Label htmlFor="skips_authorization">
                                Trusted first-party app
                            </Label>
                            <p className="text-xs text-muted-foreground">
                                Skip the consent screen for this client.
                            </p>
                        </div>
                    </div>

                    <Button
                        disabled={processing}
                        data-test="save-client-button"
                    >
                        {processing && <Spinner />}
                        {submitLabel}
                    </Button>
                </>
            )}
        </Form>
    );
}
