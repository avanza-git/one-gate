import { Head } from '@inertiajs/react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import UserForm from '@/components/admin/user-form';
import Heading from '@/components/heading';
import { create, index } from '@/routes/admin/users';
import type { GroupOption, RoleOption } from '@/types';

export default function CreateUser({
    roles,
    groups,
}: {
    roles: RoleOption[];
    groups: GroupOption[];
}) {
    return (
        <>
            <Head title="New user" />

            <div className="max-w-2xl space-y-6 p-4">
                <Heading title="New user" description="Create an account" />
                <UserForm
                    form={UserController.store.form()}
                    roles={roles}
                    groups={groups}
                    submitLabel="Create user"
                />
            </div>
        </>
    );
}

CreateUser.layout = {
    breadcrumbs: [
        { title: 'Users', href: index() },
        { title: 'New', href: create() },
    ],
};
