# Administration

The admin console is at `/admin` and only superadmins can use it. Each section also needs the matching permission (see [Roles and permissions](#roles-and-permissions)).

## Who can use the portal

| Setting | Effect |
|---|---|
| `SSO_PORTAL_SUPERADMIN_ONLY=true` (default) | Only users with the `superadmin` role (directly or through a group) can sign in to the portal: dashboard, settings and admin. Everyone else can still sign in to client apps. |
| `SSO_PORTAL_SUPERADMIN_ONLY=false` | Every active user can use the portal (useful for debugging as a regular user). |
| `SSO_REGISTRATION_ENABLED=false` (default) | `/register` returns 404. Superadmins create accounts. |

## Clients (`/admin/clients`)

Needs the `clients.manage` permission.

- **Create or edit**: name, description, logo URL, redirect URIs, post-logout redirect URIs, confidential or public, skip consent. See [Integrating a client](integrating-a-client.md#1-register-the-app).
- **Regenerate secret**: issues a new secret for a confidential client. The old one stops working at once, so update the app straight away.
- **Delete**: removes the client. Its users can no longer sign in to it.

A revoked client is refused at `/oauth/authorize` and never reaches the login page.

## Users (`/admin/users`)

Needs the `users.manage` permission.

- **Create or edit**: name, email, password, email verified, active, roles, groups.
- **Deactivate** (untick *Active*): the user can't sign in, and anyone already signed in is logged out on their next request.
- **End sessions**: signs the user out of every browser.
- **Revoke tokens**: invalidates every access and refresh token the user holds, so client apps lose access.

## Roles and permissions

Roles are at `/admin/roles` and need the `roles.manage` permission.

| Permission | Allows |
|---|---|
| `clients.manage` | Manage client applications |
| `users.manage` | Manage users, their sessions and tokens |
| `roles.manage` | Manage roles and their permissions |
| `groups.manage` | Manage groups |

The seeder creates two roles:

- **`superadmin`** has every permission and can use the portal.
- **`user`** is the default role for everyone.

Role and permission names are sent to client apps in the `roles` and `permissions` claims, so apps can use them for their own access rules.

## Groups (`/admin/groups`)

Needs the `groups.manage` permission.

A group bundles roles. Members inherit the group's roles and permissions. Group slugs are sent to client apps in the `groups` claim. The seeder creates a `staff` group with the `user` role.

## What users can do themselves (`/settings`)

- **Profile**: name, email, delete account.
- **Security**: password, two-factor authentication, passkeys.
- **Applications**: see connected apps and revoke an app's access.
- **Sessions**: see active browser sessions and sign out of the others.
- **Appearance**: light, dark or system theme.

With the portal restriction on, only superadmins can reach these pages.
