<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WalletTopup;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\RefreshDatabases;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabases;

    public function test_new_user_starts_with_zero_balance(): void
    {
        $this->assertSame(0, User::factory()->create()->fresh()->balance);
    }

    public function test_guest_cannot_open_wallet(): void
    {
        $this->get(route('wallet.index'))->assertRedirect(route('login'));
    }

    public function test_creating_topup_waits_for_payment(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('wallet.topup.store'), ['amount' => 250000, 'method' => 'bca_va']);

        $topup = WalletTopup::query()->sole();
        $response->assertRedirect(route('wallet.topup.show', $topup->reference));
        $this->assertSame('pending', $topup->status);
        $this->assertMatchesRegularExpression('/^TU\d{12}$/', $topup->reference);
        $this->assertStringStartsWith('39358', $topup->payment_code);
        $this->assertSame(0, $user->fresh()->balance);

        $this->get(route('wallet.topup.show', $topup->reference))->assertOk()->assertSee($topup->payment_code);
    }

    public function test_confirming_topup_adds_balance_through_ledger(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('wallet.topup.store'), ['amount' => 250000, 'method' => 'qris']);
        $topup = WalletTopup::query()->sole();

        $this->post(route('wallet.topup.pay', $topup->reference))->assertRedirect(route('wallet.index'));

        $this->assertSame(250000, $user->fresh()->balance);
        $this->assertSame('success', $topup->fresh()->status);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $user->id,
            'type' => 'topup',
            'amount' => 250000,
            'balance_before' => 0,
            'balance_after' => 250000,
            'topup_id' => $topup->id,
        ]);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'topup.paid'], 'pgsql_log');
    }

    public function test_topup_is_only_credited_once(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('wallet.topup.store'), ['amount' => 100000, 'method' => 'gopay']);
        $topup = WalletTopup::query()->sole();

        $this->post(route('wallet.topup.pay', $topup->reference));
        $this->post(route('wallet.topup.pay', $topup->reference))->assertSessionHasErrors('topup');

        $this->assertSame(100000, $user->fresh()->balance);
    }

    public function test_topup_rejects_invalid_amount_or_method(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('wallet.topup.store'), ['amount' => 500, 'method' => 'bca_va'])->assertSessionHasErrors('amount');
        $this->actingAs($user)->post(route('wallet.topup.store'), ['amount' => -100000, 'method' => 'bca_va'])->assertSessionHasErrors('amount');
        $this->actingAs($user)->post(route('wallet.topup.store'), ['amount' => 20000000, 'method' => 'bca_va'])->assertSessionHasErrors('amount');
        $this->actingAs($user)->post(route('wallet.topup.store'), ['amount' => 100000, 'method' => 'kartu_kredit'])->assertSessionHasErrors('method');

        $this->assertSame(0, WalletTopup::query()->count());
    }

    public function test_expired_topup_cannot_be_paid(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('wallet.topup.store'), ['amount' => 100000, 'method' => 'bni_va']);
        $topup = WalletTopup::query()->sole();
        DB::table('wallet_topups')->where('id', $topup->id)->update(['expires_at' => now()->subMinute()]);

        $this->post(route('wallet.topup.pay', $topup->reference))->assertSessionHasErrors('topup');

        $this->assertSame('expired', $topup->fresh()->status);
        $this->assertSame(0, $user->fresh()->balance);
    }

    public function test_user_can_cancel_pending_topup(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('wallet.topup.store'), ['amount' => 100000, 'method' => 'ovo']);
        $topup = WalletTopup::query()->sole();

        $this->post(route('wallet.topup.cancel', $topup->reference))->assertRedirect(route('wallet.index'));
        $this->post(route('wallet.topup.pay', $topup->reference))->assertSessionHasErrors('topup');

        $this->assertSame('cancelled', $topup->fresh()->status);
        $this->assertSame(0, $user->fresh()->balance);
    }

    public function test_user_cannot_open_someone_elses_topup(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->post(route('wallet.topup.store'), ['amount' => 100000, 'method' => 'bca_va']);
        $topup = WalletTopup::query()->sole();

        $this->actingAs(User::factory()->create())->get(route('wallet.topup.show', $topup->reference))->assertNotFound();
        $this->post(route('wallet.topup.pay', $topup->reference))->assertNotFound();
    }

    public function test_wallet_page_shows_ledger(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('wallet.topup.store'), ['amount' => 150000, 'method' => 'bca_va']);
        $this->post(route('wallet.topup.pay', WalletTopup::query()->sole()->reference));

        $this->get(route('wallet.index'))->assertOk()->assertSee('Rp 150.000')->assertSee('Isi saldo');
    }
}
