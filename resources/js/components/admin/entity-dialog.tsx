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
import type { RoleOption } from '@/types';

type Entity = {
    name: string;
    slug: string;
    description: string | null;
    roles?: RoleOption[];
};

type Props = {
    title: string;
    description: string;
    trigger: ReactNode;
    form: Pick<FormComponentProps, 'action' | 'method'>;
    entity?: Entity;
    roleOptions?: RoleOption[];
};

/**
 * Create/edit dialog shared by roles and groups.
 */
export default function EntityDialog({
    title,
    description,
    trigger,
    form,
    entity,
    roleOptions,
}: Props) {
    const [open, setOpen] = useState(false);
    const selectedRoles = entity?.roles?.map((role) => role.id) ?? [];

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
                    resetOnSuccess={!entity}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="entity-name">Name</Label>
                                <Input
                                    id="entity-name"
                                    name="name"
                                    defaultValue={entity?.name}
                                    required
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="entity-slug">Slug</Label>
                                <Input
                                    id="entity-slug"
                                    name="slug"
                                    defaultValue={entity?.slug}
                                    className="font-mono"
                                    placeholder="Generated from the name"
                                />
                                <p className="text-xs text-muted-foreground">
                                    Emitted in token claims.
                                </p>
                                <InputError message={errors.slug} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="entity-description">
                                    Description
                                </Label>
                                <Textarea
                                    id="entity-description"
                                    name="description"
                                    defaultValue={entity?.description ?? ''}
                                />
                                <InputError message={errors.description} />
                            </div>
                            {roleOptions && roleOptions.length > 0 && (
                                <fieldset className="space-y-2">
                                    <legend className="text-sm font-medium">
                                        Roles granted to members
                                    </legend>
                                    {roleOptions.map((role) => (
                                        <div
                                            key={role.id}
                                            className="flex items-center gap-2"
                                        >
                                            <Checkbox
                                                id={`entity-role-${role.id}`}
                                                name="roles[]"
                                                value={String(role.id)}
                                                defaultChecked={selectedRoles.includes(
                                                    role.id,
                                                )}
                                            />
                                            <Label
                                                htmlFor={`entity-role-${role.id}`}
                                            >
                                                {role.name}
                                            </Label>
                                        </div>
                                    ))}
                                </fieldset>
                            )}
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
