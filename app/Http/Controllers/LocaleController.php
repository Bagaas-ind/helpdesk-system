<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', 'in:id,en']]);
        session(['locale' => $data['locale']]);
        if ($user = $request->user()) {
            $user->forceFill(['locale' => $data['locale']])->saveQuietly();
        }

        return back();
    }
}
