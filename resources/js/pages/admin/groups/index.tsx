import { Form, Head } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import GroupController from '@/actions/App/Http/Controllers/Admin/GroupController';
import EntityDialog from '@/components/admin/entity-dialog';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/admin/groups';
import type { Group, RoleOption } from '@/types';

export default function GroupsIndex({
    groups,
    roles,
}: {
    groups: Group[];
    roles: RoleOption[];
}) {
    return (
        <>
            <Head title="Groups" />

            <div className="space-y-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Groups"
                        description="Members inherit every role granted to the group. Emitted in the “groups” claim."
                    />
                    <EntityDialog
                        title="New group"
                        description="Group users together and grant them roles."
                        form={GroupController.store.form()}
                        roleOptions={roles}
                        trigger={
                            <Button>
                                <Plus /> New group
                            </Button>
                        }
                    />
                </div>

                <div className="divide-y rounded-xl border">
                    {groups.map((group) => (
                        <div
                            key={group.id}
                            className="flex items-center justify-between gap-4 p-4"
                        >
                            <div className="min-w-0 space-y-1">
                                <p className="font-medium">
                                    {group.name}{' '}
                                    <span className="font-mono text-xs text-muted-foreground">
                                        {group.slug}
                                    </span>
                                </p>
                                <div className="flex flex-wrap items-center gap-1 text-sm text-muted-foreground">
                                    {group.users_count} members
                                    {group.roles.map((role) => (
                                        <Badge
                                            key={role.id}
                                            variant="secondary"
                                        >
                                            {role.name}
                                        </Badge>
                                    ))}
                                </div>
                            </div>
                            <div className="flex shrink-0 gap-2">
                                <EntityDialog
                                    title={`Edit ${group.name}`}
                                    description="Update the group and the roles its members inherit."
                                    form={GroupController.update.form(group.id)}
                                    entity={group}
                                    roleOptions={roles}
                                    trigger={
                                        <Button variant="outline" size="sm">
                                            Edit
                                        </Button>
                                    }
                                />
                                <Form
                                    {...GroupController.destroy.form(group.id)}
                                    options={{ preserveScroll: true }}
                                    onBefore={() =>
                                        confirm(
                                            `Delete the ${group.name} group?`,
                                        )
                                    }
                                >
                                    <Button variant="ghost" size="sm">
                                        Delete
                                    </Button>
                                </Form>
                            </div>
                        </div>
                    ))}
                    {groups.length === 0 && (
                        <p className="p-8 text-center text-muted-foreground">
                            No groups yet.
                        </p>
                    )}
                </div>
            </div>
        </>
    );
}

GroupsIndex.layout = {
    breadcrumbs: [{ title: 'Groups', href: index() }],
};
