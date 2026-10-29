<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Tokens\RevokeTokens;
use App\Actions\Users\EndUserSessions;
use App\Actions\Users\ListAuthorizedApplications;
use App\Actions\Users\ListUserSessions;
use App\Actions\Users\SaveUser;
use App\Enums\AuditEventType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Group;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Passport\Token;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('admin/users/index', [
            'users' => User::query()
                ->with('roles:id,name')
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")))
                ->orderBy('name')
                ->paginate(15, ['id', 'name', 'email', 'is_active', 'email_verified_at', 'created_at'])
                ->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/users/create', $this->formOptions());
    }

    public function store(UserRequest $request, SaveUser $saveUser): RedirectResponse
    {
        $user = $saveUser->handle(new User, $request->userAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User created.')]);

        return to_route('admin.users.edit', $user);
    }

    public function edit(Request $request, User $user, ListUserSessions $listUserSessions, ListAuthorizedApplications $listAuthorizedApplications): Response
    {
        return Inertia::render('admin/users/edit', [
            ...$this->formOptions(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'email_verified' => $user->email_verified_at !== null,
                'roles' => $user->roles()->pluck('roles.id'),
                'groups' => $user->groups()->pluck('groups.id'),
                'effective_roles' => $user->allRoleNames(),
                'is_self' => $user->is($request->user()),
            ],
            'sessions' => $listUserSessions->handle($user),
            'applications' => $listAuthorizedApplications->handle($user),
        ]);
    }

    public function update(UserRequest $request, User $user, SaveUser $saveUser): RedirectResponse
    {
        $saveUser->handle($user, $request->userAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User updated.')]);

        return to_route('admin.users.edit', $user);
    }

    public function destroySessions(Request $request, User $user, EndUserSessions $endUserSessions, RecordAuditEvent $recordAuditEvent): RedirectResponse
    {
        DB::transaction(function () use ($request, $user, $endUserSessions, $recordAuditEvent): void {
            $count = $endUserSessions->handle($user, $user->is($request->user()) ? $request->session()->getId() : null);

            if ($request->user() && $request->routeIs('admin.*')) {
                $recordAuditEvent->handle(AuditEventType::UserSessionsEnded, $user, ['count' => $count]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Sessions ended.')]);

        return back();
    }

    public function revokeTokens(Request $request, User $user, RevokeTokens $revokeTokens, RecordAuditEvent $recordAuditEvent): RedirectResponse
    {
        DB::transaction(function () use ($request, $user, $revokeTokens, $recordAuditEvent): void {
            $count = $revokeTokens->handle(Token::query()->where('user_id', $user->id));

            if ($request->user() && $request->routeIs('admin.*')) {
                $recordAuditEvent->handle(AuditEventType::UserTokensRevoked, $user, ['count' => $count]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tokens revoked.')]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'roles' => Role::query()->orderBy('name')->get(['id', 'name']),
            'groups' => Group::query()->orderBy('name')->get(['id', 'name', 'slug']),
        ];
    }
}
