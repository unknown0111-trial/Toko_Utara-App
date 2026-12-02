<?php

namespace Modules\User\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $accounts = [
            [
                'name' => 'Pemilik Toko',
                'email' => 'owner@tokoutara.test',
                'role' => 'Owner',
            ],
            [
                'name' => 'Karyawan 1',
                'email' => 'karyawan1@tokoutara.test',
                'role' => 'Employee',
            ],
            [
                'name' => 'Karyawan 2',
                'email' => 'karyawan2@tokoutara.test',
                'role' => 'Employee',
            ],
        ];

        foreach ($accounts as $account) {
            $role = Role::firstOrCreate([
                'name' => $account['role'],
                'guard_name' => 'web',
            ]);

            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make('TokoUtara123!'),
                    'is_active' => true,
                ]
            );

            $user->syncRoles([$role]);
        }
    }
}
