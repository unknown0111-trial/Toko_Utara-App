<?php

namespace Modules\People\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\People\Entities\Customer;
use Modules\People\Entities\Supplier;

class PeopleDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Customer::updateOrCreate(
            ['customer_email' => 'pelanggan.umum@tokoutara.test'],
            [
                'customer_name' => Customer::WALK_IN_NAME,
                'customer_phone' => '-',
                'city' => 'Malang',
                'country' => 'Indonesia',
                'address' => 'Pelanggan umum toko',
            ]
        );

        $customers = [
            ['Budi Santoso', 'budi@pelanggan.test', '081234567801'],
            ['Siti Aminah', 'siti@pelanggan.test', '081234567802'],
            ['Andi Wijaya', 'andi@pelanggan.test', '081234567803'],
            ['Dewi Lestari', 'dewi@pelanggan.test', '081234567804'],
            ['Rudi Hartono', 'rudi@pelanggan.test', '081234567805'],
        ];

        foreach ($customers as $customer) {
            Customer::updateOrCreate(
                ['customer_email' => $customer[1]],
                [
                    'customer_name' => $customer[0],
                    'customer_phone' => $customer[2],
                    'city' => 'Malang',
                    'country' => 'Indonesia',
                    'address' => 'Malang, Jawa Timur',
                ]
            );
        }

        $suppliers = [
            ['CV Sumber Pangan', 'sumberpangan@supplier.test', '081300000001'],
            ['UD Berkah Grosir', 'berkah@supplier.test', '081300000002'],
            ['PT Indo Minuman', 'indominuman@supplier.test', '081300000003'],
            ['CV Mitra Sembako', 'mitrasembako@supplier.test', '081300000004'],
            ['UD Makmur Jaya', 'makmur@supplier.test', '081300000005'],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::updateOrCreate(
                ['supplier_email' => $supplier[1]],
                [
                    'supplier_name' => $supplier[0],
                    'supplier_phone' => $supplier[2],
                    'city' => 'Malang',
                    'country' => 'Indonesia',
                    'address' => 'Malang, Jawa Timur',
                ]
            );
        }
    }
}
