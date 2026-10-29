import { Form } from '@inertiajs/react';
import type { FormComponentProps } from '@inertiajs/core';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type { GroupOption, ManagedUser, RoleOption } from '@/types';

type Props = {
    form: Pick<FormComponentProps, 'action' | 'method'>;
    user?: ManagedUser;
    roles: RoleOption[];
    groups: GroupOption[];
    submitLabel: string;
};

function OptionList({
    name,
    options,
    selected,
}: {
    name: string;
    options: (RoleOption & { slug?: string })[];
    selected: number[];
}) {
    if (options.length === 0) {
        return <p className="text-sm text-muted-foreground">None defined.</p>;
    }

    return (
        <div className="grid gap-2 sm:grid-cols-2">
            {options.map((option) => (
                <div key={option.id} className="flex items-center gap-2">
                    <Checkbox
                        id={`${name}-${option.id}`}
                        name={`${name}[]`}
                        value={String(option.id)}
                        defaultChecked={selected.includes(option.id)}
                    />
                    <Label htmlFor={`${name}-${option.id}`}>
                        {option.slug ? (
                            <>
                                {option.name}{' '}
                                <span className="font-mono text-xs text-muted-foreground">
                                    {option.slug}
                                </span>
                            </>
                        ) : (
                            <span className="font-mono">{option.name}</span>
                        )}
                    </Label>
                </div>
            ))}
        </div>
    );
}

export default function UserForm({
    form,
    user,
    roles,
    groups,
    submitLabel,
}: Props) {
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
                            defaultValue={user?.name}
                            required
                        />
                        <InputError message={errors.name} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="email">Email</Label>
                        <Input
                            id="email"
                            name="email"
                            type="email"
                            defaultValue={user?.email}
                            required
                        />
                        <InputError message={errors.email} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="password">
                                {user ? 'New password' : 'Password'}
                            </Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                required={!user}
                                autoComplete="new-password"
                                placeholder={
                                    user ? 'Leave blank to keep' : 'Password'
                                }
                            />
                            <InputError message={errors.password} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Confirm password
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                autoComplete="new-password"
                            />
                        </div>
                    </div>

                    <div className="flex flex-wrap gap-6">
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="is_active"
                                name="is_active"
                                defaultChecked={user?.is_active ?? true}
                                disabled={user?.is_self}
                            />
                            <Label htmlFor="is_active">Account enabled</Label>
                            {user?.is_self && (
                                <input
                                    type="hidden"
                                    name="is_active"
                                    value="1"
                                />
                            )}
                        </div>
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="email_verified"
                                name="email_verified"
                                defaultChecked={user?.email_verified ?? true}
                            />
                            <Label htmlFor="email_verified">
                                Email verified
                            </Label>
                        </div>
                    </div>
                    <InputError message={errors.is_active} />

                    <fieldset className="space-y-3">
                        <legend className="text-sm font-medium">Roles</legend>
                        <OptionList
                            name="roles"
                            options={roles}
                            selected={user?.roles ?? []}
                        />
                    </fieldset>

                    <fieldset className="space-y-3">
                        <legend className="text-sm font-medium">Groups</legend>
                        <OptionList
                            name="groups"
                            options={groups}
                            selected={user?.groups ?? []}
                        />
                    </fieldset>

                    <Button disabled={processing} data-test="save-user-button">
                        {processing && <Spinner />}
                        {submitLabel}
                    </Button>
                </>
            )}
        </Form>
    );
}
