<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('guests must sign in to view logs', function () {
    $this->get(route('log-viewer.index'))->assertRedirect(route('login'));
    $this->getJson(route('log-viewer.hosts'))->assertUnauthorized();
});

test('regular users cannot view logs or use the log viewer api', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('log-viewer.index'))->assertForbidden();
    $this->getJson(route('log-viewer.hosts'))->assertForbidden();
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('logViewerUrl', null));
});

test('superadmins can view logs and use the log viewer api', function () {
    $user = User::factory()->create();
    $user->assignRole(createSuperAdminRole());
    $this->actingAs($user);

    $this->get(route('log-viewer.index'))->assertOk();
    $this->getJson(route('log-viewer.hosts'))->assertOk();
    $this->getJson(route('log-viewer.files'))->assertOk();
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('logViewerUrl', route('log-viewer.index', [], false)));
});

test('inactive superadmins cannot view logs', function () {
    $user = User::factory()->create(['is_active' => false]);
    $user->assignRole(createSuperAdminRole());

    $this->actingAs($user)->getJson(route('log-viewer.hosts'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('log viewer access is disabled in production', function () {
    $user = User::factory()->create();
    $user->assignRole(createSuperAdminRole());
    $this->actingAs($user);
    $this->app->detectEnvironment(fn (): string => 'production');

    $this->get(route('log-viewer.index'))->assertForbidden();
    $this->getJson(route('log-viewer.hosts'))->assertForbidden();
});
