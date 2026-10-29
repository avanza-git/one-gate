<?php

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEventType;
use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function auditViewerAdmin(): User
{
    return User::factory()->create()->assignRole(createSuperAdminRole());
}

test('audit viewer and event details require a verified superadmin including production', function () {
    $event = app(RecordAuditEvent::class)->handle(AuditEventType::LoginFailed);
    $this->get(route('admin.audit-trails.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('admin.audit-trails.index'))->assertForbidden();
    $this->get(route('admin.audit-trails.show', $event))->assertForbidden();
    $admin = auditViewerAdmin();
    $this->actingAs($admin)->get(route('admin.audit-trails.index'))->assertOk();
    $this->app->detectEnvironment(fn () => 'production');
    $this->get(route('admin.audit-trails.show', $event))->assertOk();
});

test('audit sidebar visibility follows its gate', function () {
    $this->actingAs(User::factory()->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('canViewAuditTrail', false));
    $this->actingAs(auditViewerAdmin())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('canViewAuditTrail', true));
});

test('audit list filters events and keeps stable pagination', function () {
    $writer = app(RecordAuditEvent::class);
    for ($i = 0; $i < 27; $i++) {
        $writer->handle(AuditEventType::LoginFailed, null, ['attempted_email' => 'search@example.test'], 'failure');
    }
    $writer->handle(AuditEventType::LoginSucceeded);
    $this->actingAs(auditViewerAdmin())->get(route('admin.audit-trails.index', ['event' => 'auth.login_failed', 'search' => 'search@example.test', 'outcome' => 'failure']))
        ->assertInertia(fn (Assert $page) => $page->component('admin/audit-trails/index')
            ->where('events.total', 27)->has('events.data', 25)
            ->where('events.data.0.id', 27)
            ->where('events.data.24.id', 3)
            ->where('filters.search', 'search@example.test'));
    $this->get(route('admin.audit-trails.index', ['event' => 'auth.login_failed', 'page' => 2]))
        ->assertInertia(fn (Assert $page) => $page->has('events.data', 2)->where('events.data.0.id', 2));
});

test('audit date filters include the full UTC end day and accept an end date alone', function () {
    $this->travelTo(now('UTC')->setDate(2026, 10, 1)->startOfDay());
    app(RecordAuditEvent::class)->handle(AuditEventType::LoginFailed);
    $this->travelTo(now('UTC')->setDate(2026, 10, 2)->setTime(23, 59, 59));
    app(RecordAuditEvent::class)->handle(AuditEventType::LoginFailed);
    $this->actingAs(auditViewerAdmin())->get(route('admin.audit-trails.index', ['from' => '2026-10-02', 'to' => '2026-10-02']))
        ->assertInertia(fn (Assert $page) => $page->where('events.total', 1));
    $this->get(route('admin.audit-trails.index', ['to' => '2026-10-01']))
        ->assertInertia(fn (Assert $page) => $page->where('events.total', 1));
});

test('invalid filters are rejected and missing events return 404', function () {
    $this->actingAs(auditViewerAdmin())->getJson(route('admin.audit-trails.index', ['event' => 'invalid', 'ip' => 'invalid']))->assertUnprocessable();
    $this->get(route('admin.audit-trails.show', 999999))->assertNotFound();
});

test('audit identities survive deletion and record updates are prohibited', function () {
    $user = User::factory()->create(['name' => '<script>alert(1)</script>']);
    $event = app(RecordAuditEvent::class)->handle(AuditEventType::UserCreated, $user);
    $email = $user->email;
    $user->delete();
    $this->actingAs(auditViewerAdmin())->get(route('admin.audit-trails.show', $event))
        ->assertInertia(fn (Assert $page) => $page->where('event.target_email', $email)->where('event.target_name', '<script>alert(1)</script>'));
    expect(fn () => $event->update(['outcome' => 'failure']))->toThrow(LogicException::class);
    expect(fn () => $event->delete())->toThrow(LogicException::class);
});

test('retention prunes only events strictly older than the cutoff and supports dry run', function () {
    $this->freezeTime();
    $base = app(RecordAuditEvent::class)->handle(AuditEventType::LoginFailed)->toArray();
    unset($base['id']);
    AuditEvent::query()->insert([
        [...$base, 'metadata' => '{}', 'occurred_at' => now('UTC')->subDays(91)],
        [...$base, 'metadata' => '{}', 'occurred_at' => now('UTC')->subDays(90)],
    ]);
    $this->artisan('audit:prune', ['--dry-run' => true])->expectsOutput('1 audit events would be pruned.')->assertSuccessful();
    expect(AuditEvent::count())->toBe(3);
    $this->artisan('audit:prune')->assertSuccessful();
    expect(AuditEvent::count())->toBe(2);
    config(['audit.retention_days' => 0]);
    $this->artisan('audit:prune')->assertFailed();
    expect(AuditEvent::count())->toBe(2);
});
