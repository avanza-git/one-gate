import { Link, usePage } from '@inertiajs/react';
import {
    AppWindow,
    BookOpen,
    FolderGit2,
    LayoutGrid,
    ScrollText,
    ShieldCheck,
    Users,
    UsersRound,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as clientsIndex } from '@/routes/admin/clients';
import { index as groupsIndex } from '@/routes/admin/groups';
import { index as rolesIndex } from '@/routes/admin/roles';
import { index as usersIndex } from '@/routes/admin/users';
import { index as auditTrailIndex } from '@/routes/admin/audit-trails';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const adminNavItems: (NavItem & { permission: string })[] = [
    {
        title: 'Clients',
        href: clientsIndex(),
        icon: AppWindow,
        permission: 'clients.manage',
    },
    {
        title: 'Users',
        href: usersIndex(),
        icon: Users,
        permission: 'users.manage',
    },
    {
        title: 'Groups',
        href: groupsIndex(),
        icon: UsersRound,
        permission: 'groups.manage',
    },
    {
        title: 'Roles',
        href: rolesIndex(),
        icon: ShieldCheck,
        permission: 'roles.manage',
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    const { auth, logViewerUrl, canViewAuditTrail } = usePage().props;
    const visibleAdminNavItems: NavItem[] = adminNavItems.filter((item) =>
        auth.permissions.includes(item.permission),
    );

    if (canViewAuditTrail) {
        visibleAdminNavItems.push({
            title: 'Audit Trail',
            href: auditTrailIndex(),
            icon: ScrollText,
        });
    }

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
                {visibleAdminNavItems.length > 0 && (
                    <NavMain
                        items={visibleAdminNavItems}
                        label="Administration"
                    />
                )}
                {logViewerUrl && (
                    <SidebarGroup className="px-2 py-0">
                        <SidebarGroupLabel>Diagnostics</SidebarGroupLabel>
                        <SidebarMenu>
                            <SidebarMenuItem>
                                <SidebarMenuButton
                                    asChild
                                    tooltip={{ children: 'Log Viewer' }}
                                >
                                    <a href={logViewerUrl}>
                                        <ScrollText />
                                        <span>Log Viewer</span>
                                    </a>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        </SidebarMenu>
                    </SidebarGroup>
                )}
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
