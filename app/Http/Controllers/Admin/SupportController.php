<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function edit(): View
    {
        return view('admin.support', [
            'whatsapp' => Setting::getValue('support_whatsapp', '3001002000'),
            'telegram' => Setting::getValue('support_telegram', '@FrutoTropicalesSoporte') ?: '@FrutoTropicalesSoporte',
            'hours' => Setting::getValue('support_hours', 'Lunes a Sábado · 8:00 AM – 6:00 PM'),
            'geminiKey' => Setting::getValue('support_gemini_key', ''),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $cleanWa = preg_replace('/\D+/', '', (string) $request->input('support_whatsapp', ''));
        $request->merge(['support_whatsapp' => $cleanWa]);

        $validated = $request->validate([
            'support_whatsapp' => ['required', 'string', 'digits:10'],
            'support_telegram' => ['nullable', 'string', 'max:120'],
            'support_hours' => ['required', 'string', 'max:120'],
            'support_gemini_key' => ['nullable', 'string', 'max:255'],
        ], [
            'support_whatsapp.required' => 'Ingresa el número de WhatsApp de soporte.',
            'support_whatsapp.digits' => 'El número de WhatsApp debe tener exactamente 10 dígitos.',
            'support_hours.required' => 'Ingresa el horario de atención.',
        ]);

        Setting::setValue('support_whatsapp', $validated['support_whatsapp']);
        Setting::setValue('support_telegram', trim((string) ($validated['support_telegram'] ?? '')));
        Setting::setValue('support_hours', trim($validated['support_hours']));
        Setting::setValue('support_gemini_key', trim((string) ($validated['support_gemini_key'] ?? '')));

        return back()->with('success', 'Canales de soporte actualizados correctamente.');
    }
}
