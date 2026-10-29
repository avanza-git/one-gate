import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { create, edit, index } from '@/routes/admin/users';
import type { Paginated, RoleOption } from '@/types';

type UserRow = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    email_verified_at: string | null;
    roles: RoleOption[];
};

export default function UsersIndex({
    users,
    filters,
}: {
    users: Paginated<UserRow>;
    filters: { search: string };
}) {
    return (
        <>
            <Head title="Users" />

            <div className="space-y-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Users"
                        description={`${users.total} accounts in this identity provider`}
                    />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus /> New user
                        </Link>
                    </Button>
                </div>

                <Form
                    action={index().url}
                    method="get"
                    options={{ preserveState: true }}
                    className="max-w-sm"
                >
                    <Input
                        name="search"
                        type="search"
                        defaultValue={filters.search}
                        placeholder="Search by name or email…"
                    />
                </Form>

                <div className="divide-y rounded-xl border">
                    {users.data.map((user) => (
                        <Link
                            key={user.id}
                            href={edit(user.id)}
                            className="flex items-center justify-between gap-4 p-4 hover:bg-muted/50"
                        >
                            <div className="min-w-0">
                                <p className="font-medium">{user.name}</p>
                                <p className="truncate text-sm text-muted-foreground">
                                    {user.email}
                                </p>
                            </div>
                            <div className="flex shrink-0 flex-wrap justify-end gap-2">
                                {!user.is_active && (
                                    <Badge variant="destructive">
                                        Disabled
                                    </Badge>
                                )}
                                {user.roles.map((role) => (
                                    <Badge key={role.id} variant="secondary">
                                        {role.name}
                                    </Badge>
                                ))}
                            </div>
                        </Link>
                    ))}
                    {users.data.length === 0 && (
                        <p className="p-8 text-center text-muted-foreground">
                            No users found.
                        </p>
                    )}
                </div>

                {users.last_page > 1 && (
                    <div className="flex items-center justify-between text-sm">
                        <span className="text-muted-foreground">
                            Page {users.current_page} of {users.last_page}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={!users.prev_page_url}
                                asChild={!!users.prev_page_url}
                            >
                                {users.prev_page_url ? (
                                    <Link href={users.prev_page_url}>
                                        Previous
                                    </Link>
                                ) : (
                                    'Previous'
                                )}
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={!users.next_page_url}
                                asChild={!!users.next_page_url}
                            >
                                {users.next_page_url ? (
                                    <Link href={users.next_page_url}>Next</Link>
                                ) : (
                                    'Next'
                                )}
                            </Button>
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [{ title: 'Users', href: index() }],
};
