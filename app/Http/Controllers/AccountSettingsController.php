<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountPasswordRequest;
use App\Http\Requests\UpdateAccountProfileRequest;
use App\Services\AccountSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountSettingsController extends Controller
{
    public function __construct(private AccountSettingsService $settings) {}

    public function edit(Request $request): Response
    {
        return Inertia::render('Account/Settings', [
            'profile' => $request->user()->only(['name', 'email', 'phone', 'company_name', 'role']),
        ]);
    }

    public function updateProfile(UpdateAccountProfileRequest $request): RedirectResponse
    {
        $this->settings->updateProfile($request->user(), $request->validated());

        return back()->with('success', 'Profil akun berhasil diperbarui.');
    }

    public function updatePassword(UpdateAccountPasswordRequest $request): RedirectResponse
    {
        $this->settings->updatePassword($request->user(), $request->validated('password'));
        $request->session()->regenerate();

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
