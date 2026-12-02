<?php

namespace Modules\Setting\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Currency\Entities\Currency;
use Modules\Setting\Entities\Setting;

class SettingDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $currency = Currency::firstOrCreate(
            ['code' => 'IDR'],
            [
                'currency_name' => 'Indonesian Rupiah',
                'symbol' => 'Rp',
                'thousand_separator' => '.',
                'decimal_separator' => ',',
                'exchange_rate' => 1,
            ]
        );

        $setting = Setting::query()->first();

        if ($setting) {
            $setting->update([
                'default_currency_id' => $currency->id,
                'default_currency_position' => 'prefix',
            ]);

            return;
        }

        Setting::create([
            'company_name' => 'Toko Utara',
            'company_email' => 'company@tokoutara.test',
            'company_phone' => '',
            'notification_email' => 'notification@tokoutara.test',
            'default_currency_id' => $currency->id,
            'default_currency_position' => 'prefix',
            'footer_text' => 'Toko Utara',
            'company_address' => '',
        ]);
    }
}
