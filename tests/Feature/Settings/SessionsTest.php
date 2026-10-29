<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['session.driver' => 'database']);

    $this->user = User::factory()->create();

    DB::table('sessions')->insert([
        'id' => 'other-session', 'user_id' => $this->user->id, 'ip_address' => '10.0.0.1',
        'user_agent' => 'Firefox', 'payload' => '', 'last_activity' => now()->timestamp,
    ]);
});

test('users can see their browser sessions', function () {
    $this->actingAs($this->user)
        ->get(route('sessions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/sessions')
            ->where('sessions.0.user_agent', 'Firefox')
            ->where('sessions.0.is_current', false));
});

test('users can log out other sessions with their password', function () {
    $this->actingAs($this->user)
        ->delete(route('sessions.destroy'), ['password' => 'password'])
        ->assertRedirect(route('sessions.index'));

    expect(DB::table('sessions')->where('id', 'other-session')->exists())->toBeFalse();
});

test('logging out other sessions requires the correct password', function () {
    $this->actingAs($this->user)
        ->delete(route('sessions.destroy'), ['password' => 'wrong'])
        ->assertSessionHasErrors('password');

    expect(DB::table('sessions')->where('id', 'other-session')->exists())->toBeTrue();
});
