<?php

namespace Modules\User\Http\Controllers;

use Modules\User\DataTables\RolesDataTable;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class RolesController extends Controller
{
    private function protectSystemRole(Role $role): void
    {
        abort_if(
            in_array($role->name, ['Super Admin', 'Owner', 'Employee'], true),
            403,
            'System roles cannot be modified.'
        );
    }

    public function index(RolesDataTable $dataTable)
    {
        abort_if(Gate::denies('access_user_management'), 403);

        return $dataTable->render('user::roles.index');
    }

    public function create()
    {
        abort_if(Gate::denies('access_user_management'), 403);

        return view('user::roles.create');
    }

    public function store(Request $request)
    {
        abort_if(Gate::denies('access_user_management'), 403);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::notIn(['Super Admin', 'Owner', 'Employee']),
                Rule::unique('roles', 'name')->where('guard_name', 'web'),
            ],
            'permissions.*' => [
    'required',
    'string',
    Rule::notIn(['access_user_management']),
    Rule::exists('permissions', 'name')->where('guard_name', 'web'),
],
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($validated['permissions']);

        toast('Role Created With Selected Permissions!', 'success');

        return redirect()->route('roles.index');
    }

    public function edit(Role $role)
    {
        abort_if(Gate::denies('access_user_management'), 403);
        $this->protectSystemRole($role);

        return view('user::roles.edit', compact('role'));
    }

    public function update(Request $request, Role $role)
    {
        abort_if(Gate::denies('access_user_management'), 403);
        $this->protectSystemRole($role);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::notIn(['Super Admin', 'Owner', 'Employee']),
                Rule::unique('roles', 'name')
                    ->where('guard_name', 'web')
                    ->ignore($role->id),
            ],
            'permissions.*' => [
    'required',
    'string',
    Rule::notIn(['access_user_management']),
    Rule::exists('permissions', 'name')->where('guard_name', 'web'),
],
        ]);

        $role->update([
            'name' => $validated['name'],
        ]);

        $role->syncPermissions($validated['permissions']);

        toast('Role Updated With Selected Permissions!', 'success');

        return redirect()->route('roles.index');
    }

    public function destroy(Role $role)
    {
        abort_if(Gate::denies('access_user_management'), 403);
        $this->protectSystemRole($role);

        $role->delete();

        toast('Role Deleted!', 'success');

        return redirect()->route('roles.index');
    }
}
