<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\Plan;
use App\Models\PromoCode;
use App\Models\User;
use App\Services\WalletService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_and_auth_pages_render(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertStatus(200)->assertSee('FrutoTropicales');
        $this->get('/register')->assertStatus(200);
    }

    public function test_disposable_email_is_blocked_on_registration(): void
    {
        $response = $this->post('/register', [
            'name' => 'Spammer',
            'email' => 'test@yopmail.com',
            'phone' => '3001112233',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'test@yopmail.com']);
    }

    public function test_strict_form_validation_rejects_numbers_in_name_and_non_10_digit_phone(): void
    {
        $this->post('/register', [
            'name' => 'Carlos 123',
            'email' => 'carlos@gmail.com',
            'phone' => '30012345', // solo 8 dígitos
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ])->assertSessionHasErrors(['name', 'phone']);

        $this->post('/register', [
            'name' => 'Carlos Perez',
            'email' => 'carlos2@gmail.com',
            'phone' => '30012345678', // 11 dígitos
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ])->assertSessionHasErrors(['phone']);
    }

    public function test_registration_grants_welcome_spin_and_sponsor_spin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $sponsor = User::where('email', 'cliente@aureliacapital.co')->firstOrFail();
        $initialSpins = $sponsor->roulette_spins;

        $response = $this->post('/register', [
            'name' => 'Nuevo Socio',
            'email' => 'nuevo@gmail.com',
            'phone' => '320-999-8877',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
            'referral_code' => $sponsor->referral_code,
        ]);

        $response->assertRedirect('/dashboard');

        $newUser = User::where('email', 'nuevo@gmail.com')->firstOrFail();
        $this->assertSame('3209998877', $newUser->phone);
        $this->assertSame(1, $newUser->roulette_spins);
        $this->assertFalse($newUser->claimed_red_packet);
        $this->assertSame($initialSpins + 1, $sponsor->fresh()->roulette_spins);
    }

    public function test_armored_wallet_deposit_plan_purchase_commissions_and_daily_claim(): void
    {
        $this->seed(DatabaseSeeder::class);

        $l2 = User::where('email', 'admin@aureliacapital.co')->firstOrFail();
        $l1 = User::where('email', 'cliente@aureliacapital.co')->firstOrFail();

        $buyer = User::create([
            'name' => 'Inversor VIP',
            'email' => 'inversor@gmail.com',
            'phone' => '3157778899',
            'password' => Hash::make('Secret123'),
            'role' => 'cliente',
            'balance' => 0,
            'referral_code' => User::generateUniqueReferralCode(),
            'referred_by' => $l1->id,
            'status' => 'active',
            'roulette_spins' => 1,
        ]);

        $wallet = app(WalletService::class);

        // 1. Aprobar depósito de $50.000
        $deposit = Deposit::create([
            'user_id' => $buyer->id,
            'amount' => 50000,
            'payment_method' => 'Nequi Oficial',
            'proof_image' => 'uploads/proofs/test.jpg',
            'status' => 'pending',
        ]);

        $wallet->approveDeposit($deposit);
        $buyer->refresh();
        $l1->refresh();

        $this->assertEquals(50000.0, (float) $buyer->balance);
        $this->assertEquals(50000.0, $buyer->rechargeBalance());
        $this->assertEquals(0.0, $buyer->withdrawableBalance());
        $this->assertSame(4, $buyer->roulette_spins); // 1 inicial + 3 por recarga
        $this->assertSame(3, $l1->roulette_spins);    // 1 inicial + 2 por recarga de referido

        // 2. Comprar Plan Maracuyá ($50.000) -> Paga 10% ($5.000) solo a L1 (Nivel 2 eliminado)
        $plan = Plan::where('name', 'Plan Maracuyá')->firstOrFail();
        $userPlan = $wallet->purchasePlan($buyer, $plan, 'deposit');

        $buyer->refresh();
        $l1->refresh();
        $l2->refresh();

        $this->assertEquals(0.0, (float) $buyer->balance);
        $this->assertEquals(5000.0, (float) $l1->balance);
        $this->assertEquals(5000.0, $l1->withdrawableBalance());
        $this->assertEquals(0.0, (float) $l2->balance);

        // 3. Reclamo diario después de 24 horas exactas (6.5% de $50.000 = $3.250)
        $this->assertFalse($userPlan->canClaim());
        $userPlan->update(['last_claimed_at' => now()->subHours(25)]);

        $claimResult = $wallet->claimDaily($buyer, $userPlan->fresh());
        $buyer->refresh();

        $this->assertEquals(3250.0, $claimResult['payout']);
        $this->assertEquals(3250.0, $buyer->withdrawableBalance());
    }

    public function test_mobile_api_auth_and_endpoints(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->getJson('/api/plans')->assertStatus(200)->assertJsonCount(10, 'plans');

        $login = $this->postJson('/api/login', [
            'email' => 'cliente@aureliacapital.co',
            'password' => 'Cliente1234!',
        ])->assertStatus(200);

        $token = $login->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/profile')
            ->assertStatus(200)
            ->assertJsonPath('user.email', 'cliente@aureliacapital.co');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/team')
            ->assertStatus(200);
    }

    public function test_full_admin_client_traceability_and_ledger_consistency(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@aureliacapital.co')->firstOrFail();
        $client = User::where('email', 'cliente@aureliacapital.co')->firstOrFail();
        $wallet = app(WalletService::class);

        // 1. Cliente crea depósito y Admin lo aprueba vía ruta HTTP admin
        $deposit = Deposit::create([
            'user_id' => $client->id,
            'amount' => 100000,
            'payment_method' => 'Nequi Oficial',
            'proof_image' => 'uploads/proofs/trace.jpg',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.deposits.approve', $deposit))
            ->assertSessionHas('success');

        $client->refresh();
        $this->assertEquals(100000.0, (float) $client->balance);

        // 2. Cliente compra Plan Maracuyá ($50.000) vía ruta HTTP cliente
        $plan = Plan::where('name', 'Plan Maracuyá')->firstOrFail();
        $this->actingAs($client)
            ->post(route('plans.buy', $plan), ['source' => 'deposit'])
            ->assertRedirect(route('my-plans'));

        // 3. Cliente recibe reclamo diario ($3.000) y Admin le acredita ajuste manual ($20.000)
        $userPlan = $client->userPlans()->firstOrFail();
        $userPlan->update(['last_claimed_at' => now()->subHours(25)]);
        $wallet->claimDaily($client, $userPlan->fresh());

        $this->actingAs($admin)
            ->post(route('admin.users.balance', $client), [
                'action' => 'credit',
                'amount' => '20000',
                'reason' => 'Bono de prueba trazabilidad',
            ])
            ->assertSessionHas('success');

        // 4. Retiro rechazado por Admin reembolsa automáticamente y deja rastro en transactions
        $withdrawal = $client->withdrawals()->create([
            'amount' => 20000,
            'fee' => 1600,
            'net_amount' => 18400,
            'payment_method' => 'Nequi',
            'account_holder_name' => $client->name,
            'wallet_or_account' => $client->phone,
            'status' => 'pending',
        ]);
        $client->refresh();
        $client->balance = round((float) $client->balance - 20000, 2);
        $client->save();
        $client->recordTransaction('withdrawal', -20000, 'Retiro prueba trazabilidad');

        $this->actingAs($admin)
            ->post(route('admin.withdrawals.reject', $withdrawal), ['admin_notes' => 'Datos incorrectos'])
            ->assertSessionHas('success');

        // 5. Verificación de trazabilidad: suma del libro contable == balance real
        $client->refresh();
        $ledgerSum = round((float) $client->transactions()->sum('amount'), 2);
        $this->assertEquals((float) $client->balance, $ledgerSum);
        $this->assertEquals(
            (float) $client->balance,
            round($client->rechargeBalance() + $client->withdrawableBalance(), 2)
        );

        // 6. Modal JSON de detalle en Admin devuelve todo el historial conectado
        $this->actingAs($admin)
            ->getJson(route('admin.users.show', $client))
            ->assertStatus(200)
            ->assertJsonPath('balances.total', (int) $client->balance)
            ->assertJsonCount(1, 'plans')
            ->assertJsonCount(1, 'deposits')
            ->assertJsonCount(1, 'withdrawals');
    }

    public function test_cannot_buy_plan_without_recharge_and_cannot_withdraw_bonus_or_deposit(): void
    {
        $this->seed(DatabaseSeeder::class);

        $client = User::where('email', 'cliente@aureliacapital.co')->firstOrFail();
        $plan = Plan::where('name', 'Plan Maracuyá')->firstOrFail();
        $wallet = app(WalletService::class);

        // 1. Gana $5.000 de bono Sobre Rojo (sin recargar) -> NO puede comprar plan ni retirar
        $client->balance = 5000;
        $client->claimed_red_packet = true;
        $client->save();
        $client->recordTransaction('welcome_bonus', 5000, 'Sobre Rojo de Bienvenida: $5.000 COP');

        $this->assertEquals(0.0, $client->fresh()->withdrawableBalance());

        // Intento de compra sin recarga aprobada debe fallar
        $this->actingAs($client)
            ->post(route('plans.buy', $plan), ['source' => 'deposit'])
            ->assertSessionHas('error');

        // 2. Recarga $30.000 aprobados -> total $35.000 pero retirable sigue siendo $0
        $deposit = Deposit::create([
            'user_id' => $client->id,
            'amount' => 30000,
            'payment_method' => 'Nequi',
            'transaction_hash' => 'REF30K',
            'proof_image' => 'uploads/proofs/test30k.jpg',
            'status' => 'pending',
        ]);
        $wallet->approveDeposit($deposit);

        $client->refresh();
        $this->assertEquals(35000.0, (float) $client->balance);
        $this->assertEquals(0.0, $client->withdrawableBalance());
    }

    public function test_smart_support_chatbot_uses_real_account_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $client = User::where('email', 'cliente@aureliacapital.co')->firstOrFail();

        // 1. Consulta de cálculo de retiro con monto
        $this->actingAs($client)
            ->postJson(route('support.chat'), ['message' => 'si retiro 50 mil cuanto me llega'])
            ->assertStatus(200)
            ->assertJsonFragment(['topic' => 'withdraw'])
            ->assertSee('46.000', false);

        // 2. Consulta por un plan específico por nombre de fruta
        $this->actingAs($client)
            ->postJson(route('support.chat'), ['message' => 'cuanto da el plan fresa'])
            ->assertStatus(200)
            ->assertJsonFragment(['topic' => 'plans'])
            ->assertSee('Plan Fresa', false);

        // 3. Consulta de saldo real
        $this->actingAs($client)
            ->postJson(route('support.chat'), ['message' => 'cual es mi saldo'])
            ->assertStatus(200)
            ->assertJsonFragment(['topic' => 'balance'])
            ->assertSee('Saldo total', false);

        // 4. Reclamo de recarga demorada (sin registro en BD)
        $this->actingAs($client)
            ->postJson(route('support.chat'), ['message' => 'oye recargue pero no me ha llegado el saldo y llevo dos hora'])
            ->assertStatus(200)
            ->assertJsonFragment(['topic' => 'deposit'])
            ->assertSee('no me aparece ninguna recarga', false);

        // 5. Reclamo de recarga demorada (con depósito pendiente real en BD)
        Deposit::create([
            'user_id' => $client->id,
            'amount' => 50000,
            'payment_method' => 'Nequi',
            'transaction_hash' => 'REF50K',
            'proof_image' => 'uploads/proofs/ref50k.jpg',
            'status' => 'pending',
        ]);

        $this->actingAs($client)
            ->postJson(route('support.chat'), ['message' => 'oye recargue pero no me ha llegado el saldo y llevo dos hora'])
            ->assertStatus(200)
            ->assertJsonFragment(['topic' => 'deposit'])
            ->assertSee('50.000', false)
            ->assertSee('pendiente', false);
    }
}
