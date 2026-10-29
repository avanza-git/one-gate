import { Form, Head } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import RoleController from '@/actions/App/Http/Controllers/Admin/RoleController';
import RoleDialog from '@/components/admin/role-dialog';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/admin/roles';
import type { PermissionOption, Role } from '@/types';

export default function RolesIndex({
    roles,
    permissions,
}: {
    roles: Role[];
    permissions: PermissionOption[];
}) {
    return (
        <>
            <Head title="Roles" />

            <div className="space-y-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Roles"
                        description="Roles grant permissions in this console and are emitted in the “roles” claim for client apps."
                    />
                    <RoleDialog
                        title="New role"
                        description="Assign roles to users directly or through groups."
                        form={RoleController.store.form()}
                        permissions={permissions}
                        trigger={
                            <Button>
                                <Plus /> New role
                            </Button>
                        }
                    />
                </div>

                <div className="divide-y rounded-xl border">
                    {roles.map((role) => (
                        <div
                            key={role.id}
                            className="flex items-center justify-between gap-4 p-4"
                        >
                            <div className="min-w-0 space-y-1">
                                <p className="font-mono font-medium">
                                    {role.name}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {role.users_count} users ·{' '}
                                    {role.groups_count} groups
                                    {role.description &&
                                        ` · ${role.description}`}
                                </p>
                                <div className="flex flex-wrap gap-1">
                                    {role.permissions.map((permission) => (
                                        <Badge
                                            key={permission}
                                            variant="secondary"
                                        >
                                            {permission}
                                        </Badge>
                                    ))}
                                </div>
                            </div>
                            <div className="flex shrink-0 gap-2">
                                <RoleDialog
                                    title={`Edit ${role.name}`}
                                    description="Changing the name changes the claim value clients receive."
                                    form={RoleController.update.form(role.id)}
                                    permissions={permissions}
                                    role={role}
                                    trigger={
                                        <Button variant="outline" size="sm">
                                            Edit
                                        </Button>
                                    }
                                />
                                {role.name !== 'superadmin' && (
                                    <Form
                                        {...RoleController.destroy.form(
                                            role.id,
                                        )}
                                        options={{ preserveScroll: true }}
                                        onBefore={() =>
                                            confirm(
                                                `Delete the ${role.name} role?`,
                                            )
                                        }
                                    >
                                        <Button variant="ghost" size="sm">
                                            Delete
                                        </Button>
                                    </Form>
                                )}
                            </div>
                        </div>
                    ))}
                    {roles.length === 0 && (
                        <p className="p-8 text-center text-muted-foreground">
                            No roles yet.
                        </p>
                    )}
                </div>
            </div>
        </>
    );
}

RolesIndex.layout = {
    breadcrumbs: [{ title: 'Roles', href: index() }],
};
