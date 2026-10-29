<?php

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEventType;
use App\Exceptions\AuditWriteFailed;
use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;

uses(RefreshDatabase::class);

test('successful password login is recorded once with no credentials', function () {
    $user = User::factory()->create();
    $this->withHeader('User-Agent', 'Audit test browser')->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect();
    $event = AuditEvent::query()->sole();
    expect($event->event)->toBe('auth.login_succeeded')
        ->and($event->getAttribute('actor_id'))->toBe($user->id)
        ->and($event->metadata['method'])->toBe('password')
        ->and($event->getAttribute('user_agent'))->toBe('Audit test browser')
        ->and(json_encode($event->metadata))->not->toContain('"password":', $user->password);
});

test('failed password login is recorded once without inventing an actor', function () {
    $this->post(route('login.store'), ['email' => 'unknown@example.test', 'password' => 'never-record-me'])->assertSessionHasErrors('email');
    $event = AuditEvent::query()->sole();
    expect($event->event)->toBe('auth.login_failed')
        ->and($event->getAttribute('actor_id'))->toBeNull()
        ->and($event->metadata['attempted_email'])->toBe('unknown@example.test')
        ->and(json_encode($event->toArray()))->not->toContain('never-record-me');
});

test('disabled and portal restricted attempts have explicit audit reasons', function () {
    $disabled = User::factory()->create(['is_active' => false]);
    $this->post(route('login.store'), ['email' => $disabled->email, 'password' => 'password']);
    expect(AuditEvent::query()->sole()->getAttribute('reason'))->toBe('account_disabled');
    config(['sso.portal_superadmin_only' => true]);
    $staff = User::factory()->create();
    $this->post(route('login.store'), ['email' => $staff->email, 'password' => 'password']);
    expect(AuditEvent::query()->latest('id')->first()->getAttribute('reason'))->toBe('portal_access_denied');
    expect(AuditEvent::query()->where('event', 'auth.login_succeeded')->count())->toBe(0);
});

test('rate limited login is recorded as a rejection', function () {
    $user = User::factory()->create();
    RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
    expect(AuditEvent::query()->sole()->getAttribute('reason'))->toBe('rate_limited');
});

test('two factor challenge is pending until the second factor succeeds', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    expect(AuditEvent::query()->sole()->event)->toBe('auth.login_challenged');
    $provider = Mockery::mock(TwoFactorAuthenticationProvider::class);
    $provider->shouldReceive('verify')->andReturn(true);
    $this->app->instance(TwoFactorAuthenticationProvider::class, $provider);
    $this->post(route('two-factor.login.store'), ['code' => '123456'])->assertRedirect();
    expect(AuditEvent::query()->where('event', 'auth.login_succeeded')->count())->toBe(1)
        ->and(AuditEvent::query()->latest('id')->first()->metadata['method'])->toBe('two_factor');
});

test('failed second factor and malformed passkey attempts are recorded without their payloads', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $provider = Mockery::mock(TwoFactorAuthenticationProvider::class);
    $provider->shouldReceive('verify')->andReturn(false);
    $this->app->instance(TwoFactorAuthenticationProvider::class, $provider);
    $this->post(route('two-factor.login.store'), ['code' => '654321']);
    expect(AuditEvent::query()->latest('id')->first()->event)->toBe('auth.login_failed');
    $this->postJson(route('passkey.login'), ['credential' => ['id' => 'private-credential-material']])->assertUnprocessable();
    $event = AuditEvent::query()->latest('id')->first();
    expect($event->metadata['method'])->toBe('passkey')
        ->and(json_encode($event->metadata))->not->toContain('654321', 'private-credential-material');
});

test('logout preserves the identity before the session is cleared', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('logout'))->assertRedirect();
    $event = AuditEvent::query()->sole();
    expect($event->event)->toBe('auth.logout')
        ->and($event->getAttribute('actor_email'))->toBe($user->email)
        ->and($event->getAttribute('reason'))->toBe('user_requested');
});

test('forced logout records its reason', function () {
    $user = User::factory()->create(['is_active' => false]);
    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
    expect(AuditEvent::query()->sole()->getAttribute('reason'))->toBe('account_disabled');
});

test('authentication remains available if its audit write fails', function () {
    $user = User::factory()->create();
    $writer = Mockery::mock(RecordAuditEvent::class);
    $writer->shouldReceive('handle')->once()->andThrow(new AuditWriteFailed);
    $this->app->instance(RecordAuditEvent::class, $writer);
    Log::spy();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($user);
    Log::shouldHaveReceived('error')->once();
});

test('audit writer strips secrets and bounds untrusted data', function () {
    $event = app(RecordAuditEvent::class)->handle(AuditEventType::LoginFailed, null, [
        'attempted_email' => str_repeat('x', 3000),
        'password' => 'top-secret',
        'before' => ['name' => "test\nname", 'secret' => 'secret-value', 'roles' => ['test']],
        'after' => ['name' => 'new-name', 'two_factor_secret' => 'totp-secret'],
        'password_changed' => true,
    ], 'failure');
    expect($event->metadata)->not->toHaveKey('password')
        ->and($event->metadata['before'])->not->toHaveKey('secret')
        ->and($event->metadata['after'])->not->toHaveKey('two_factor_secret')
        ->and($event->metadata['before']['name'])->toBe('testname')
        ->and(strlen($event->metadata['attempted_email']))->toBe(2048);
});

test('successful passkey authentication is recorded through the login event', function () {
    $user = User::factory()->create();
    Route::post('/audit-test-passkey-login', function () use ($user) {
        Auth::guard('web')->login($user);

        return response()->json(['redirect' => '/dashboard']);
    })->middleware('web')->name('passkey.login');

    $this->postJson('/audit-test-passkey-login')->assertOk();
    $event = AuditEvent::query()->sole();
    expect($event->event)->toBe('auth.login_succeeded')
        ->and($event->metadata['method'])->toBe('passkey')
        ->and($event->getAttribute('actor_id'))->toBe($user->id);
});

test('sign-in context comes from the intended authorization flow instead of query parameters', function () {
    $user = User::factory()->create();
    $client = createOAuthClient(['name' => 'Intended application']);
    $other = createOAuthClient(['name' => 'Other application']);
    $intended = route('passport.authorizations.authorize', [
        'client_id' => $client->id, 'redirect_uri' => 'https://client.test/callback',
        'response_type' => 'code', 'scope' => 'openid',
    ]);
    $this->withSession(['url.intended' => $intended])->withHeader('X-Request-ID', 'untrusted-request-id')
        ->post(route('login.store', ['service' => $other->id]), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect($intended);
    $event = AuditEvent::query()->sole();
    expect($event->getAttribute('client_id'))->toBe($client->id)
        ->and($event->getAttribute('client_name'))->toBe('Intended application')
        ->and($event->getAttribute('request_id'))->not->toBe('untrusted-request-id');
});

test('an old second factor challenge cannot turn a bad password into a pending login', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
    expect(AuditEvent::query()->latest('id')->first()->event)->toBe('auth.login_failed');
});

test('a user disabled during the second factor challenge cannot complete sign in', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $user->update(['is_active' => false]);
    $provider = Mockery::mock(TwoFactorAuthenticationProvider::class);
    $provider->shouldReceive('verify')->andReturn(true);
    $this->app->instance(TwoFactorAuthenticationProvider::class, $provider);
    $this->post(route('two-factor.login.store'), ['code' => '123456'])->assertSessionHasErrors('email');
    $this->assertGuest();
    expect(AuditEvent::query()->latest('id')->first()->getAttribute('reason'))->toBe('account_disabled')
        ->and(AuditEvent::query()->where('event', 'auth.login_succeeded')->count())->toBe(0);
});

test('passkey authorization applies inactive account and portal restrictions before login', function (bool $active) {
    config(['sso.portal_superadmin_only' => true]);
    $user = User::factory()->create(['is_active' => $active]);
    $passkey = new Passkey;
    $passkey->setRelation('user', $user);
    expect(fn () => Passkeys::allowsLogin(request(), $passkey))->toThrow(ValidationException::class);
    expect(request()->attributes->get('audit.reason'))->toBe($active ? 'portal_access_denied' : 'account_disabled');
})->with([true, false]);

test('relying party logout records its validated client context', function () {
    $user = User::factory()->create();
    $client = createOAuthClient(['post_logout_redirect_uris' => ['https://client.test/logout']]);
    $this->actingAs($user)->get(route('oidc.logout', ['client_id' => $client->id, 'post_logout_redirect_uri' => 'https://client.test/logout']));
    $event = AuditEvent::query()->sole();
    expect($event->event)->toBe('auth.logout')
        ->and($event->getAttribute('client_id'))->toBe($client->id)
        ->and($event->getAttribute('reason'))->toBe('rp_initiated');
});

test('remembered browser authentication is recorded once when the session is restored', function () {
    $user = User::factory()->create();
    $guard = Auth::guard('web');
    $cookie = $guard->getRecallerName();
    $value = $user->id.'|'.$user->remember_token.'|'.$user->getAuthPassword();
    Auth::forgetGuards();
    $this->withCookie($cookie, $value)->get(route('dashboard'))->assertOk();
    $event = AuditEvent::query()->sole();
    expect($event->event)->toBe('auth.login_succeeded')
        ->and($event->metadata['method'])->toBe('remember_cookie')
        ->and(json_encode($event->metadata))->not->toContain($user->remember_token);
});
