<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Currency\Database\Seeders\CurrencyDatabaseSeeder;
use Modules\People\Database\Seeders\PeopleDatabaseSeeder;
use Modules\Product\Database\Seeders\ProductDatabaseSeeder;
use Modules\Setting\Database\Seeders\SettingDatabaseSeeder;
use Modules\User\Database\Seeders\PermissionsTableSeeder;
use Modules\User\Database\Seeders\DemoUsersSeeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissionsTableSeeder::class,
            SuperUserSeeder::class,
            DemoUsersSeeder::class,
            CurrencyDatabaseSeeder::class,
            SettingDatabaseSeeder::class,
            ProductDatabaseSeeder::class,
            PeopleDatabaseSeeder::class,
        ]);
    }
}
