<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Groups\DeleteGroup;
use App\Actions\Groups\SaveGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GroupRequest;
use App\Models\Group;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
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

    public function store(GroupRequest $request, SaveGroup $saveGroup): RedirectResponse
    {
        $saveGroup->handle(new Group, $request->groupAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Group created.')]);

        return to_route('admin.groups.index');
    }

    public function update(GroupRequest $request, Group $group, SaveGroup $saveGroup): RedirectResponse
    {
        $saveGroup->handle($group, $request->groupAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Group updated.')]);

        return to_route('admin.groups.index');
    }

    public function destroy(Group $group, DeleteGroup $deleteGroup): RedirectResponse
    {
        $deleteGroup->handle($group);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Group deleted.')]);

        return to_route('admin.groups.index');
    }
}
