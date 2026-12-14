<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Support\Theme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ThemeController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('settings/Colors', [
            'colors' => Theme::colors(),
            'defaults' => Theme::DEFAULTS,
            'presets' => Theme::PRESETS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $hex = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $data = $request->validate(['sidebar' => $hex, 'primary' => $hex, 'content' => $hex], [
            'regex' => 'Escribe un color en formato #RRGGBB.',
        ]);

        Theme::save($data);

        return back()->with('success', 'Colores guardados.');
    }

    public function destroy(): RedirectResponse
    {
        Theme::reset();

        return back()->with('success', 'Colores restablecidos.');
    }
}
