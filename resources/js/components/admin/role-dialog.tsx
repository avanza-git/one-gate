import { Form } from '@inertiajs/react';
import type { FormComponentProps } from '@inertiajs/core';
import { useState } from 'react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { PermissionOption, Role } from '@/types';

type Props = {
    title: string;
    description: string;
    trigger: ReactNode;
    form: Pick<FormComponentProps, 'action' | 'method'>;
    permissions: PermissionOption[];
    role?: Role;
};

export default function RoleDialog({
    title,
    description,
    trigger,
    form,
    permissions,
    role,
}: Props) {
    const [open, setOpen] = useState(false);
    const isSuperAdminRole = role?.name === 'superadmin';

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent>
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>

                <Form
                    {...form}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    resetOnSuccess={!role}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="role-name">Name</Label>
                                <Input
                                    id="role-name"
                                    name="name"
                                    defaultValue={role?.name}
                                    readOnly={isSuperAdminRole}
                                    required
                                    className="font-mono"
                                    placeholder="billing-manager"
                                />
                                <p className="text-xs text-muted-foreground">
                                    Lowercase slug, emitted in the “roles”
                                    claim.
                                </p>
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="role-description">
                                    Description
                                </Label>
                                <Textarea
                                    id="role-description"
                                    name="description"
                                    defaultValue={role?.description ?? ''}
                                />
                                <InputError message={errors.description} />
                            </div>
                            <fieldset className="space-y-2">
                                <legend className="text-sm font-medium">
                                    Permissions
                                </legend>
                                {permissions.map((permission) => (
                                    <div
                                        key={permission.name}
                                        className="flex items-center gap-2"
                                    >
                                        <Checkbox
                                            id={`permission-${permission.name}`}
                                            name="permissions[]"
                                            value={permission.name}
                                            defaultChecked={role?.permissions.includes(
                                                permission.name,
                                            )}
                                        />
                                        <Label
                                            htmlFor={`permission-${permission.name}`}
                                        >
                                            {permission.label}{' '}
                                            <span className="font-mono text-xs text-muted-foreground">
                                                {permission.name}
                                            </span>
                                        </Label>
                                    </div>
                                ))}
                                <InputError message={errors['permissions.0']} />
                            </fieldset>
                            <DialogFooter>
                                <Button disabled={processing}>Save</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
