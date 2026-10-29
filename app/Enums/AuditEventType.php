<?php

namespace App\Enums;

enum AuditEventType: string
{
    case LoginSucceeded = 'auth.login_succeeded';
    case LoginFailed = 'auth.login_failed';
    case LoginChallenged = 'auth.login_challenged';
    case Logout = 'auth.logout';
    case UserCreated = 'user.created';
    case UserUpdated = 'user.updated';
    case UserSessionsEnded = 'user.sessions_ended';
    case UserTokensRevoked = 'user.tokens_revoked';
    case RoleCreated = 'role.created';
    case RoleUpdated = 'role.updated';
    case RoleDeleted = 'role.deleted';
    case GroupCreated = 'group.created';
    case GroupUpdated = 'group.updated';
    case GroupDeleted = 'group.deleted';
    case ClientCreated = 'client.created';
    case ClientUpdated = 'client.updated';
    case ClientRevoked = 'client.revoked';
    case ClientSecretRotated = 'client.secret_rotated';
}
