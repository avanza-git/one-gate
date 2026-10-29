export type OAuthClient = {
    id: string;
    name: string;
    description: string | null;
    logo_url: string | null;
    confidential: boolean;
    redirect_uris: string[];
    post_logout_redirect_uris: string[];
    skips_authorization: boolean;
    created_at: string | null;
    active_tokens_count?: number;
};

export type RoleOption = {
    id: number;
    name: string;
};

export type GroupOption = RoleOption & {
    slug: string;
};

export type PermissionOption = {
    name: string;
    label: string;
};

export type Role = RoleOption & {
    description: string | null;
    permissions: string[];
    users_count: number;
    groups_count: number;
};

export type Group = GroupOption & {
    description: string | null;
    users_count: number;
    roles: RoleOption[];
};

export type ManagedUser = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    email_verified: boolean;
    roles: number[];
    groups: number[];
    effective_roles: string[];
    is_self: boolean;
};

export type UserSession = {
    id: string;
    ip_address: string | null;
    user_agent: string | null;
    last_active: string;
    is_current: boolean;
};

export type AuthorizedApplication = {
    id: string;
    name: string;
    description: string | null;
    logo_url: string | null;
    url: string | null;
    scopes: string[];
    last_used: string;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
