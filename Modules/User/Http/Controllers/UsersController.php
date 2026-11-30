<?php

namespace Modules\User\Http\Controllers;

use Modules\User\DataTables\UsersDataTable;
use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Modules\Upload\Entities\Upload;
use Illuminate\Validation\Rule;

class UsersController extends Controller
{
    private function protectSuperAdmin(User $user): void
    {
        abort_if(
            $user->hasRole('Super Admin'),
            403,
            'Super Admin account cannot be modified.'
        );
    }

    private function protectSelf(User $user): void
{
    abort_if(
        auth()->id() === $user->id,
        403,
        'You cannot modify your own account from user management.'
    );
}

    public function index(UsersDataTable $dataTable)
    {
        abort_if(Gate::denies('access_user_management'), 403);

        return $dataTable->render('user::users.index');
    }

    public function create()
    {
        abort_if(Gate::denies('access_user_management'), 403);

        return view('user::users.create');
    }

    public function store(Request $request)
    {
        abort_if(Gate::denies('access_user_management'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'role' => ['required', Rule::in(['Owner', 'Employee'])],
            'is_active' => ['required', Rule::in([0, 1])],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_active' => $validated['is_active'],
        ]);

        $user->assignRole($validated['role']);

        if ($request->has('image')) {
            $tempFile = Upload::where('folder', $request->image)->first();

            if ($tempFile) {
                $user->addMedia(
                    Storage::path('public/temp/' . $request->image . '/' . $tempFile->filename)
                )->toMediaCollection('avatars');

                Storage::deleteDirectory('public/temp/' . $request->image);
                $tempFile->delete();
            }
        }

        toast("User Created & Assigned '{$validated['role']}' Role!", 'success');

        return redirect()->route('users.index');
    }

    public function edit(User $user)
    {
        abort_if(Gate::denies('access_user_management'), 403);
        $this->protectSuperAdmin($user);
        $this->protectSelf($user);

        return view('user::users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        abort_if(Gate::denies('access_user_management'), 403);
        $this->protectSuperAdmin($user);
        $this->protectSelf($user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email,' . $user->id,
            ],
            'role' => ['required', Rule::in(['Owner', 'Employee'])],
            'is_active' => ['required', Rule::in([0, 1])],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $validated['is_active'],
        ]);

        $user->syncRoles($validated['role']);

        if ($request->has('image')) {
            $tempFile = Upload::where('folder', $request->image)->first();

            if ($user->getFirstMedia('avatars')) {
                $user->getFirstMedia('avatars')->delete();
            }

            if ($tempFile) {
                $user->addMedia(
                    Storage::path('public/temp/' . $request->image . '/' . $tempFile->filename)
                )->toMediaCollection('avatars');

                Storage::deleteDirectory('public/temp/' . $request->image);
                $tempFile->delete();
            }
        }

        toast("User Updated & Assigned '{$validated['role']}' Role!", 'info');

        return redirect()->route('users.index');
    }

    public function destroy(User $user)
    {
        abort_if(Gate::denies('access_user_management'), 403);
        $this->protectSuperAdmin($user);
        $this->protectSelf($user);

        $user->delete();

        toast('User Deleted!', 'warning');

        return redirect()->route('users.index');
    }
}
