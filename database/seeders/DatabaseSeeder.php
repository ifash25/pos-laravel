<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Member;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Models\Recipe;
use App\Models\SubscriptionPlan;
use App\Models\Table;
use App\Models\TableQrCode;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Paket Langganan SaaS (BASIC, PRO & ADVANCE)
        $basicPlan = SubscriptionPlan::updateOrCreate(
            ['code' => 'BASIC'],
            [
                'name' => 'Paket Basic',
                'price' => 45000,
                'duration_days' => 30,
                'max_outlets' => 1,
                'max_devices' => 2,
                'max_users' => 5,
                'max_products' => 100,
                'features' => ['pos', 'inventory', 'hpp', 'reports'],
                'is_active' => true,
            ]
        );

        $proPlan = SubscriptionPlan::updateOrCreate(
            ['code' => 'PRO'],
            [
                'name' => 'Paket Pro',
                'price' => 279000,
                'duration_days' => 30,
                'max_outlets' => 2,
                'max_devices' => 5,
                'max_users' => 12,
                'max_products' => 250,
                'features' => ['pos', 'inventory', 'hpp', 'reports', 'multi_channel'],
                'is_active' => true,
            ]
        );

        $advancePlan = SubscriptionPlan::updateOrCreate(
            ['code' => 'ADVANCE'],
            [
                'name' => 'Paket Advance',
                'price' => 95000,
                'duration_days' => 30,
                'max_outlets' => 3,
                'max_devices' => 10,
                'max_users' => 25,
                'max_products' => 500,
                'features' => ['pos', 'inventory', 'hpp', 'reports', 'kds', 'qr_order', 'multi_channel'],
                'is_active' => true,
            ]
        );

        // 2. Akun Superadmin Platform SaaS
        User::updateOrCreate(
            ['email' => 'superadmin@kopipos.id'],
            [
                'tenant_id' => null,
                'name' => 'Superadmin KopiPOS',
                'password' => Hash::make('password'),
                'role' => 'superadmin',
                'is_active' => true,
            ]
        );

        // 3. Tenant Demo Kafe (Paket ADVANCE)
        $tenant = Tenant::updateOrCreate(
            ['slug' => 'kopisenja'],
            [
                'name' => 'Kopi Senja Cirebon',
                'owner_name' => 'Owner Senja',
                'owner_email' => 'owner@kopisenja.id',
                'owner_phone' => '081234567890',
                'address' => 'Jl. Kartini No. 45, Kota Cirebon',
                'plan_id' => $advancePlan->id,
                'subscription_status' => 'active',
                'subscription_ends_at' => now()->addYear(),
                'tax_rate' => 11,
                'is_active' => true,
            ]
        );

        app(TenantContext::class)->setTenant($tenant);

        // 4. Staf Kafe (Owner, Kasir, Barista) + PIN 6 Digit
        $staffList = [
            ['name' => 'Owner Senja', 'email' => 'owner@kopisenja.id', 'role' => 'owner', 'pin' => '111111'],
            ['name' => 'Rina Kasir', 'email' => 'kasir@kopisenja.id', 'role' => 'kasir', 'pin' => '222222'],
            ['name' => 'Dimas Barista', 'email' => 'barista@kopisenja.id', 'role' => 'barista', 'pin' => '333333'],
        ];

        foreach ($staffList as $staff) {
            User::updateOrCreate(
                ['email' => $staff['email']],
                [
                    'tenant_id' => $tenant->id,
                    'name' => $staff['name'],
                    'password' => Hash::make('password'),
                    'pin_hash' => Hash::make($staff['pin']),
                    'role' => $staff['role'],
                    'is_active' => true,
                ]
            );
        }

        // 5. Kategori Menu & Stasiun KDS
        $catCoffee = Category::firstOrCreate(['name' => 'Espresso Based'], ['station' => 'bar', 'sort_order' => 1, 'is_active' => true]);
        $catNonCoffee = Category::firstOrCreate(['name' => 'Non-Coffee & Signature'], ['station' => 'bar', 'sort_order' => 2, 'is_active' => true]);
        $catPastry = Category::firstOrCreate(['name' => 'Pastry & Bakery'], ['station' => 'kitchen', 'sort_order' => 3, 'is_active' => true]);

        // 6. Bahan Baku Inventaris
        $beans = Ingredient::firstOrCreate(['name' => 'Biji Kopi House Blend'], ['unit' => 'gram', 'stock_qty' => 5000, 'min_stock' => 1000, 'cost_per_unit' => 280]);
        $milk = Ingredient::firstOrCreate(['name' => 'Susu UHT Full Cream'], ['unit' => 'ml', 'stock_qty' => 12000, 'min_stock' => 2000, 'cost_per_unit' => 22]);
        $palmSugar = Ingredient::firstOrCreate(['name' => 'Gula Aren Cair'], ['unit' => 'ml', 'stock_qty' => 3000, 'min_stock' => 500, 'cost_per_unit' => 35]);
        $croissantRaw = Ingredient::firstOrCreate(['name' => 'Butter Croissant Frozen'], ['unit' => 'pcs', 'stock_qty' => 40, 'min_stock' => 10, 'cost_per_unit' => 11500]);

        // 7. Produk, Varian & Resep HPP Otomatis
        $kopiSusu = Product::firstOrCreate(
            ['sku' => 'KSG-001'],
            [
                'category_id' => $catCoffee->id,
                'name' => 'Es Kopi Susu Gula Aren',
                'base_price' => 24000,
                'takeaway_price' => 25000,
                'hpp' => 9180,
                'is_available' => true,
                'is_sold_out' => false,
            ]
        );

        ProductVariant::firstOrCreate(['product_id' => $kopiSusu->id, 'name' => 'Regular (12oz)'], ['extra_price' => 0, 'is_active' => true]);
        ProductVariant::firstOrCreate(['product_id' => $kopiSusu->id, 'name' => 'Large (16oz)'], ['extra_price' => 5000, 'is_active' => true]);

        Recipe::updateOrCreate(['product_id' => $kopiSusu->id, 'variant_id' => null, 'ingredient_id' => $beans->id], ['qty' => 18]);
        Recipe::updateOrCreate(['product_id' => $kopiSusu->id, 'variant_id' => null, 'ingredient_id' => $milk->id], ['qty' => 140]);
        Recipe::updateOrCreate(['product_id' => $kopiSusu->id, 'variant_id' => null, 'ingredient_id' => $palmSugar->id], ['qty' => 30]);

        $croissant = Product::firstOrCreate(
            ['sku' => 'PST-001'],
            [
                'category_id' => $catPastry->id,
                'name' => 'French Butter Croissant',
                'base_price' => 22000,
                'takeaway_price' => 22000,
                'hpp' => 11500,
                'is_available' => true,
                'is_sold_out' => false,
            ]
        );
        Recipe::updateOrCreate(['product_id' => $croissant->id, 'variant_id' => null, 'ingredient_id' => $croissantRaw->id], ['qty' => 1]);

        Product::firstOrCreate(
            ['sku' => 'MTC-001'],
            [
                'category_id' => $catNonCoffee->id,
                'name' => 'Uji Matcha Latte',
                'base_price' => 28000,
                'takeaway_price' => 29000,
                'hpp' => 10500,
                'is_available' => true,
                'is_sold_out' => false,
            ]
        );

        // 8. Meja Kafe & QR Code Mandiri
        foreach (range(1, 6) as $num) {
            $table = Table::firstOrCreate(
                ['number' => 'M-' . str_pad((string) $num, 2, '0', STR_PAD_LEFT)],
                [
                    'name' => "Meja {$num}",
                    'capacity' => $num <= 4 ? 2 : 4,
                    'is_active' => true,
                ]
            );

            TableQrCode::firstOrCreate(
                ['table_id' => $table->id],
                [
                    'token' => Str::random(64),
                    'is_active' => true,
                ]
            );
        }

        // 9. Member & Promo
        Member::firstOrCreate(
            ['phone' => '081234567890'],
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'level' => 'silver',
                'points' => 25,
                'total_spent' => 250000,
            ]
        );

        Promotion::firstOrCreate(
            ['name' => 'Diskon Sore 10%'],
            [
                'type' => 'percent',
                'value' => 10,
                'min_purchase' => 40000,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonths(6),
                'is_active' => true,
            ]
        );
    }
}
