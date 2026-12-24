<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Usuario Administrador por defecto
        $admin = User::updateOrCreate(
            ['email' => 'admin@aureliacapital.co'],
            [
                'name' => 'Administrador Aurelia',
                'phone' => '3001002000',
                'password' => Hash::make('Admin1234!'),
                'role' => 'admin',
                'balance' => 0,
                'referral_code' => 'VIPADMIN1',
                'status' => 'active',
                'roulette_spins' => 5,
                'claimed_red_packet' => true,
            ]
        );

        // 2. Cliente de prueba
        User::updateOrCreate(
            ['email' => 'cliente@aureliacapital.co'],
            [
                'name' => 'Camila Torres',
                'phone' => '3105551234',
                'password' => Hash::make('Cliente1234!'),
                'role' => 'cliente',
                'balance' => 0,
                'referral_code' => 'VIPCAMILA',
                'referred_by' => $admin->id,
                'status' => 'active',
                'roulette_spins' => 1,
                'claimed_red_packet' => false,
            ]
        );

        // 3. 10 Productos / Planes VIP de frutas tropicales en COP
        $plans = [
            [
                'name' => 'Plan Fresa',
                'description' => 'Plan inicial de fresa fresca con rendimiento diario estable.',
                'price' => 30000,
                'daily_percentage' => 6.00,
                'duration_days' => 30,
                'max_return' => 54000,
                'badge' => 'Inicial',
                'stock' => null,
                'status' => true,
                'show_on_home' => true,
            ],
            [
                'name' => 'Plan Maracuyá',
                'description' => 'Fruta de la pasión con excelente retorno diario en COP.',
                'price' => 50000,
                'daily_percentage' => 6.50,
                'duration_days' => 30,
                'max_return' => 97500,
                'badge' => 'Popular',
                'stock' => null,
                'status' => true,
                'show_on_home' => true,
            ],
            [
                'name' => 'Plan Mango',
                'description' => 'Mango dulce tropical, favorito por su equilibrio y rentabilidad.',
                'price' => 80000,
                'daily_percentage' => 7.00,
                'duration_days' => 30,
                'max_return' => 168000,
                'badge' => 'Favorito',
                'stock' => 200,
                'status' => true,
                'show_on_home' => true,
            ],
            [
                'name' => 'Plan Piña',
                'description' => 'Piña oro miel con ganancias diarias aceleradas.',
                'price' => 120000,
                'daily_percentage' => 7.20,
                'duration_days' => 30,
                'max_return' => 259200,
                'badge' => 'Nuevo',
                'stock' => 150,
                'status' => true,
                'show_on_home' => true,
            ],
            [
                'name' => 'Plan Sandía',
                'description' => 'Sandía fresca con mayor retorno por ciclo completo.',
                'price' => 180000,
                'daily_percentage' => 7.50,
                'duration_days' => 30,
                'max_return' => 405000,
                'badge' => 'Recomendado',
                'stock' => 120,
                'status' => true,
                'show_on_home' => true,
            ],
            [
                'name' => 'Plan Kiwi',
                'description' => 'Kiwi premium para socios con metas de ingreso diario alto.',
                'price' => 250000,
                'daily_percentage' => 7.80,
                'duration_days' => 30,
                'max_return' => 585000,
                'badge' => 'VIP',
                'stock' => 100,
                'status' => true,
                'show_on_home' => true,
            ],
            [
                'name' => 'Plan Pitahaya',
                'description' => 'Fruta exótica de alto valor con rendimiento del 8% diario.',
                'price' => 350000,
                'daily_percentage' => 8.00,
                'duration_days' => 30,
                'max_return' => 840000,
                'badge' => 'Exclusivo',
                'stock' => 80,
                'status' => true,
                'show_on_home' => true,
            ],
            [
                'name' => 'Plan Papaya',
                'description' => 'Cosecha dorada de papaya con retorno superior garantizado.',
                'price' => 500000,
                'daily_percentage' => 8.20,
                'duration_days' => 30,
                'max_return' => 1230000,
                'badge' => 'Oro',
                'stock' => 60,
                'status' => true,
                'show_on_home' => true,
            ],
            [
                'name' => 'Plan Coco',
                'description' => 'Coco tropical de alto nivel para portafolios avanzados.',
                'price' => 750000,
                'daily_percentage' => 8.50,
                'duration_days' => 30,
                'max_return' => 1912500,
                'badge' => 'Platino',
                'stock' => 40,
                'status' => true,
                'show_on_home' => true,
            ],
            [
                'name' => 'Plan Aguacate Hass',
                'description' => 'El oro verde colombiano con el máximo rendimiento diario.',
                'price' => 1000000,
                'daily_percentage' => 9.00,
                'duration_days' => 30,
                'max_return' => 2700000,
                'badge' => 'Diamante',
                'stock' => 25,
                'status' => true,
                'show_on_home' => true,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['name' => $plan['name']], $plan);
        }

        // 4. Métodos de pago iniciales (solo Nequi y Bancolombia)
        $methods = [
            [
                'name' => 'Nequi',
                'type' => 'nequi',
                'account_number' => null,
                'account_holder' => null,
                'account_type' => 'QR Nequi',
                'color_theme' => 'navy',
                'status' => true,
            ],
            [
                'name' => 'Bancolombia',
                'type' => 'bancolombia',
                'account_number' => null,
                'account_holder' => null,
                'account_type' => 'QR Bancolombia',
                'color_theme' => 'gold',
                'status' => true,
            ],
        ];

        foreach ($methods as $method) {
            PaymentMethod::updateOrCreate(['name' => $method['name']], $method);
        }

        // 5. Configuración general
        Setting::setValue('platform_name', 'FrutoTropicales');
        Setting::setValue('currency', 'COP');
        Setting::setValue('withdrawal_fee_percent', '8');
    }
}
