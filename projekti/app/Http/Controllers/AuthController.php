<?php

namespace App\Http\Controllers;

use App\Models\AdminNotification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function registerForm(?string $role = null): View
    {
        if ($role === null) {
            return view('auth.choose-role');
        }

        abort_unless(in_array($role, ['client', 'lawyer'], true), 404);

        return view('auth.form', ['mode' => 'register', 'role' => $role]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:client,lawyer'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
        ]);
        AdminNotification::notifyAdministrators(
            $user->role === 'lawyer' ? ['verifications', 'lawyers'] : ['clients'],
            $user->role === 'lawyer' ? 'New lawyer registration' : 'New client registration',
            $user->name.' created a '.$user->role.' account.',
            $user,
        );

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended($user->role === 'lawyer' ? route('lawyer.profile.edit') : route('client.dashboard'));
    }

    public function loginForm(?string $role = null): View
    {
        abort_unless($role === null || in_array($role, ['client', 'lawyer'], true), 404);

        return view('auth.form', ['mode' => 'login', 'role' => $role ?? 'client']);
    }

    public function adminLoginForm(): View
    {
        return view('auth.form', ['mode' => 'login', 'role' => 'administrator']);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'role' => ['nullable', 'in:client,lawyer,administrator'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (
            ! $user
            || ! $user->is_active
            || ! Hash::check($credentials['password'], $user->password)
            || (isset($credentials['role']) && (
                $credentials['role'] === 'administrator'
                    ? ! in_array($user->role, ['super_admin', 'admin', 'moderator'], true)
                    : $credentials['role'] !== $user->role
            ))
        ) {
            $attemptKey = 'failed-login-alert:'.hash('sha256', (string) $request->ip());
            Cache::add($attemptKey, 0, now()->addMinutes(10));
            if (Cache::increment($attemptKey) === 5) {
                AdminNotification::notifyAdministrators(
                    ['reports'],
                    'Suspicious sign-in activity',
                    'Repeated unsuccessful sign-ins exceeded the alert threshold. Review access and audit activity.',
                );
            }

            throw ValidationException::withMessages([
                'email' => __('auth.invalid_credentials'),
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        Cache::forget('failed-login-alert:'.hash('sha256', (string) $request->ip()));
        $request->session()->regenerate();

        $destination = match ($user->role) {
            'super_admin', 'admin', 'moderator' => route('admin.dashboard'),
            'lawyer' => route('lawyer.dashboard'),
            default => route('client.dashboard'),
        };

        return redirect()->intended($destination);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
