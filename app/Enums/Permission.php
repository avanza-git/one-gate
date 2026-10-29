<?php

namespace App\Enums;

enum Permission: string
{
    case ManageClients = 'clients.manage';
    case ManageUsers = 'users.manage';
    case ManageRoles = 'roles.manage';
    case ManageGroups = 'groups.manage';

    public function label(): string
    {
        return match ($this) {
            self::ManageClients => 'Manage client applications',
            self::ManageUsers => 'Manage users, sessions and tokens',
            self::ManageRoles => 'Manage roles and permissions',
            self::ManageGroups => 'Manage groups',
        };
    }
}
