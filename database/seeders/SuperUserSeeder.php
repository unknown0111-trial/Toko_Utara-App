<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class SuperUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SUPER_ADMIN_EMAIL');
        $password = env('SUPER_ADMIN_PASSWORD');

        if (!$email || !$password || strlen($password) < 12) {
            throw new \RuntimeException(
                'SUPER_ADMIN_EMAIL dan SUPER_ADMIN_PASSWORD wajib diisi. Password minimal 12 karakter.'
            );
        }

        $role = Role::firstOrCreate([
            'name' => 'Super Admin',
            'guard_name' => 'web',
        ]);

        $user = User::firstOrNew([
            'email' => $email,
        ]);

        if (!$user->exists) {
            $user->name = 'Administrator';
            $user->password = Hash::make($password);
        }

        $user->is_active = true;
        $user->save();

        if (!$user->hasRole('Super Admin')) {
            $user->assignRole($role);
        }
    }
}
