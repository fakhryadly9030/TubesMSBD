<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Profil pengguna: data diri dan ganti password. Isi saldo ada di WalletController.
 */
class ProfileController extends Controller
{
    public function show()
    {
        $user = auth()->user();

        return view('profile.show', [
            'user' => $user,
            'recentBookings' => $user->bookings()->with('schedule')->latest('id')->limit(3)->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $user->update($data);

        return redirect()->route('profile.show')->with('success', __('messages.profile_flash_updated'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update(['password' => $data['password']]);

        return redirect()->route('profile.show')->with('success', __('messages.profile_flash_password'));
    }
}
