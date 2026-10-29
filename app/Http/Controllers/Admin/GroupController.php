<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GroupRequest;
use App\Models\Group;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class GroupController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/groups/index', [
            'groups' => Group::query()
                ->with('roles:id,name')
                ->withCount('users')
                ->orderBy('name')
                ->get(),
            'roles' => Role::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(GroupRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $group = Group::create(Arr::except($request->validated(), 'roles'));
            $group->roles()->sync($request->validated('roles', []));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Group created.')]);

        return to_route('admin.groups.index');
    }

    public function update(GroupRequest $request, Group $group): RedirectResponse
    {
        DB::transaction(function () use ($request, $group): void {
            $group->update(Arr::except($request->validated(), 'roles'));
            $group->roles()->sync($request->validated('roles', []));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Group updated.')]);

        return to_route('admin.groups.index');
    }

    public function destroy(Group $group): RedirectResponse
    {
        $group->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Group deleted.')]);

        return to_route('admin.groups.index');
    }
}
