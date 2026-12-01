<?php

namespace Modules\User\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionsTableSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'edit_own_profile',
            'access_user_management',
            'show_total_stats',
            'show_month_overview',
            'show_weekly_sales_purchases',
            'show_monthly_cashflow',
            'show_notifications',
            'access_products',
            'create_products',
            'show_products',
            'edit_products',
            'delete_products',
            'access_product_categories',
            'print_barcodes',
            'access_adjustments',
            'create_adjustments',
            'show_adjustments',
            'edit_adjustments',
            'delete_adjustments',
            'access_quotations',
            'create_quotations',
            'show_quotations',
            'edit_quotations',
            'delete_quotations',
            'create_quotation_sales',
            'send_quotation_mails',
            // Adjustment bersifat append-only: koreksi dibuat sebagai adjustment baru.
            'edit_adjustments', 'delete_adjustments',
            'access_expenses',
            'create_expenses',
            'edit_expenses',
            'delete_expenses',
            'access_expense_categories',
            'access_customers',
            'create_customers',
            'show_customers',
            'edit_customers',
            'delete_customers',
            'access_suppliers',
            'create_suppliers',
            'show_suppliers',
            'edit_suppliers',
            'delete_suppliers',
            'access_sales',
            'create_sales',
            'show_sales',
            'edit_sales',
            'delete_sales',
            'create_pos_sales',
            'access_sale_payments',
            'edit_product_prices',
            'void_sales',
            'approve_purchases',
            'complete_purchases',
            'void_purchases',
            'access_product_requests',
            'show_product_requests',
            'create_product_requests',
            'review_product_requests',
            'fulfill_product_requests',
            'edit_sale_payments',
            'delete_sale_payments',
            'access_sale_returns',
            'create_sale_returns',
            'show_sale_returns',
            'edit_sale_returns',
            'delete_sale_returns',
            'access_sale_return_payments',
            'access_purchases',
            'create_purchases',
            'show_purchases',
            'edit_purchases',
            'delete_purchases',
            'access_purchase_payments',
            'access_purchase_returns',
            'create_purchase_returns',
            'show_purchase_returns',
            'edit_purchase_returns',
            'delete_purchase_returns',
            'access_purchase_return_payments',
            'access_reports',
            'access_currencies',
            'create_currencies',
            'edit_currencies',
            'delete_currencies',
            'access_settings',
            'access_units',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $owner = Role::firstOrCreate([
            'name' => 'Owner',
            'guard_name' => 'web',
        ]);

                // Modul di luar scope PRD/DFD Toko Utara tidak diberikan ke Owner.
        $outOfScope = [
            'access_quotations', 'create_quotations', 'show_quotations',
            'edit_quotations', 'delete_quotations', 'create_quotation_sales',

            'access_expenses', 'create_expenses', 'edit_expenses',
            'delete_expenses', 'access_expense_categories',
            'access_sale_returns', 'create_sale_returns', 'show_sale_returns',
            'edit_sale_returns', 'delete_sale_returns', 'access_sale_return_payments',
            'access_purchase_returns', 'create_purchase_returns', 'show_purchase_returns',
            'edit_purchase_returns', 'delete_purchase_returns', 'access_purchase_return_payments',
        ];

        $owner->syncPermissions(array_values(array_diff($permissions, $outOfScope)));

        $employee = Role::firstOrCreate([
            'name' => 'Employee',
            'guard_name' => 'web',
        ]);

        $employee->syncPermissions([
            'access_suppliers',
            'show_suppliers',
            'access_purchases',
            'show_purchases',
            'create_purchases',
            'edit_purchases',
            'complete_purchases',
            'access_product_requests',
            'show_product_requests',
            'create_product_requests',
            'fulfill_product_requests',
            'edit_own_profile',
            'access_products',
            'show_products',
            'access_customers',
            'create_customers',
            'show_customers',
            'access_sales',
            'show_sales',
            'create_pos_sales',
            'access_sale_payments',
        ]);
    }
}
