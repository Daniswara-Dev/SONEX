<?php

namespace App\Http\Controllers;

use App\Enums\EmailTone;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        if ($request->has('minimum_addon_fee')) {
            $rawMinimum = trim((string) $request->input('minimum_addon_fee', ''));

            if ($rawMinimum === '') {
                $request->merge(['minimum_addon_fee' => null]);
            } elseif (preg_match('/^\d{1,3}(?:\.\d{3})+$/', $rawMinimum) === 1) {
                $request->merge(['minimum_addon_fee' => str_replace('.', '', $rawMinimum)]);
            }
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180', 'unique:users,email'],
            'profession' => ['nullable', 'string', 'max:120'],
            'minimum_addon_fee' => ['nullable', 'integer', 'min:0', 'max:50000000'],
            'hourly_rate' => ['nullable', 'integer', 'min:10000', 'max:50000000'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $minimumAddonFee = isset($validated['minimum_addon_fee'])
            ? (int) $validated['minimum_addon_fee']
            : (int) config('sonex.pricing.default_minimum_addon_fee', 250000);

        $defaultHourlyRate = (int) config('sonex.pricing.default_hourly_rate', 150000);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'profession' => $validated['profession'] ?: 'Freelancer Digital',
            'hourly_rate' => isset($validated['hourly_rate']) ? (int) $validated['hourly_rate'] : $defaultHourlyRate,
            'pricing_config' => [
                'minimum_addon_fee' => $minimumAddonFee,
            ],
            'default_tone' => EmailTone::PROFESSIONAL,
            'auto_mask_pii' => true,
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
