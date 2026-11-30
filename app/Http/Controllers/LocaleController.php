<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class LocaleController extends Controller
{
    /**
     * Switch application language between id and en.
     */
    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:id,en'],
        ]);

        $locale = $validated['locale'];
        $request->session()->put('locale', $locale);
        App::setLocale($locale);

        $cookie = cookie('cargotrace_locale', $locale, 60 * 24 * 365, null, null, false, false);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'locale' => $locale,
                'message' => $locale === 'id' ? 'Bahasa berhasil diubah ke Indonesia' : 'Language changed to English',
            ])->withCookie($cookie);
        }

        return redirect()->back()->withCookie($cookie);
    }
}
