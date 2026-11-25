<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\RefreshDatabases;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabases;

    public function test_guest_cannot_open_profile(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
    }

    public function test_user_can_open_profile(): void
    {
        $this->actingAs(User::factory()->create())->get(route('profile.show'))->assertOk()->assertSee('Isi saldo');
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
            'phone' => '0812',
        ])->assertRedirect(route('profile.show'));

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('baru@example.com', $user->email);
        $this->assertSame('0812', $user->phone);
    }

    public function test_profile_update_cannot_change_balance(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'balance' => 999999999,
        ]);

        $this->assertSame(0, $user->fresh()->balance);
    }

    public function test_user_can_change_password_only_with_correct_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'salah',
            'password' => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('passwordbaru1', $user->fresh()->password));
    }
}
