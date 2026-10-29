<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Portal Access
    |--------------------------------------------------------------------------
    |
    | When enabled, only superadmins may sign in to the SSO portal itself
    | (dashboard, settings, admin console). Everyone can still sign in to
    | client applications through SSO. Disable to debug as a regular user.
    |
    */

    'portal_superadmin_only' => (bool) env('SSO_PORTAL_SUPERADMIN_ONLY', true),

    /*
    |--------------------------------------------------------------------------
    | Self-Registration
    |--------------------------------------------------------------------------
    |
    | Accounts are normally created by superadmins in the admin console. When
    | disabled, /register responds with 404.
    |
    */

    'registration_enabled' => (bool) env('SSO_REGISTRATION_ENABLED', false),

];
