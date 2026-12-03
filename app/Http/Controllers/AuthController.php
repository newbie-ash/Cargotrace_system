<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    /**
     * Show login form.
     */
    public function showLoginForm(Request $request): Response|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        if ($request->filled('intended')) {
            $intended = $request->query('intended');
            // Prevent open redirect: only allow safe internal relative URLs
            if (is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//') && !str_contains($intended, '\\')) {
                session()->put('url.intended', $intended);
            }
        }

        return Inertia::render('Auth/Login');
    }

    /**
     * Handle an authentication attempt.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $throttleKey = Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'email' => "Terlalu banyak percobaan login. Akun dikunci sementara. Silakan coba lagi dalam {$seconds} detik.",
            ])->onlyInput('email');
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Selamat datang kembali, '.Auth::user()->name.'!');
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    /**
     * Show register form.
     */
    public function showRegisterForm(): Response|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Auth/Register');
    }

    /**
     * Handle user registration.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(6)],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan gunakan email lain atau login.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'password' => Hash::make($validated['password']),
            'role' => 'customer',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('success', "Selamat bergabung, {$user->name}! Akun Anda berhasil dibuat sebagai ".ucfirst($user->role).'.');
    }

    /**
     * Show forgot password request form.
     */
    public function showForgotPasswordForm(Request $request): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
            'demoResetUrl' => app()->environment('local') ? $request->session()->get('demo_reset_url') : null,
        ]);
    }

    /**
     * Send a reset email, or expose a local-only demo link.
     */
    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = Str::lower(trim($validated['email']));
        $demoResetUrl = null;
        $callback = app()->environment('local')
            ? function (User $user, string $token) use (&$demoResetUrl): void {
                $demoResetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);
            }
            : null;

        PasswordBroker::sendResetLink(['email' => $email], $callback);

        $response = back()->with('status', 'Jika email terdaftar, tautan reset kata sandi telah disiapkan.');

        return $demoResetUrl ? $response->with('demo_reset_url', $demoResetUrl) : $response;
    }

    /**
     * Show reset password form.
     */
    public function showResetPasswordForm(Request $request, string $token): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    /**
     * Handle password reset.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', Password::min(6)],
        ], [
            'email.required' => 'Email wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $validated['email'] = Str::lower(trim($validated['email']));
        $status = PasswordBroker::reset($validated, function (User $user, string $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();
            event(new PasswordReset($user));
        });

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Token reset kata sandi tidak valid atau telah kedaluwarsa.']);
        }

        return redirect()->route('login')->with('success', 'Kata sandi Anda berhasil diperbarui. Silakan login.');
    }

    /**
     * Social / Google / Apple login simulation for UTS demonstration.
     */
    public function socialLogin(string $provider): RedirectResponse
    {
        // Enforce OWASP security: Mock SSO simulation is restricted to local development
        if (!app()->environment('local')) {
            abort(404, 'Single Sign-On mock endpoint is disabled in production.');
        }

        $providerName = ucfirst($provider);
        $email = strtolower($provider) === 'apple' ? 'buyer.apple@example.com' : 'buyer.google@example.com';
        $userName = strtolower($provider) === 'apple' ? 'Apple Verified Buyer' : 'Google Verified Buyer';

        $demoUser = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $userName,
                'password' => Hash::make('password123'),
                'role' => 'customer',
            ]
        );

        Auth::login($demoUser);

        return redirect()->intended(route('dashboard'))
            ->with('success', "Login Single Sign-On ({$providerName}) berhasil sebagai {$demoUser->name}.");
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')->with('success', 'Anda telah berhasil keluar dari sistem.');
    }
}
