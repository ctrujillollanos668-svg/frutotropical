<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\SupportChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $whatsapp = preg_replace('/\D+/', '', (string) Setting::getValue('support_whatsapp', '3001002000'));
        $telegram = trim((string) Setting::getValue('support_telegram', '@FrutoTropicalesSoporte'));
        if ($telegram === '') {
            $telegram = '@FrutoTropicalesSoporte';
        }
        $hours = (string) Setting::getValue('support_hours', 'Lunes a Sábado · 8:00 AM – 6:00 PM');

        $waNumber = strlen($whatsapp) === 10 ? '57'.$whatsapp : $whatsapp;
        $prefill = urlencode("Hola soporte FrutoTropicales, soy {$user->name} ({$user->email}) y necesito ayuda.");
        $whatsappUrl = $waNumber ? "https://wa.me/{$waNumber}?text={$prefill}" : null;

        $telegramUrl = null;
        if ($telegram !== '') {
            $telegramUrl = str_starts_with($telegram, 'http')
                ? $telegram
                : 'https://t.me/'.ltrim($telegram, '@');
        }

        $firstName = trim(explode(' ', trim((string) $user->name))[0] ?: 'Cliente');
        $initialGreeting = "Hola {$firstName}, pregúntame lo que necesites sobre tu saldo, recargas, retiros, planes o referidos. Reviso tu cuenta al instante.";
        $initialSuggestions = [
            'Ver mi saldo',
            '¿Cuándo puedo retirar?',
            'Estado de mi recarga',
            'Ver planes disponibles',
        ];

        return view('client.support', compact(
            'whatsapp',
            'whatsappUrl',
            'telegram',
            'telegramUrl',
            'hours',
            'initialGreeting',
            'initialSuggestions'
        ));
    }

    public function chat(Request $request, SupportChatService $chatService): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'history' => ['nullable', 'array', 'max:12'],
            'last_topic' => ['nullable', 'string', 'max:40'],
        ], [
            'message.required' => 'Escribe tu consulta.',
            'message.max' => 'El mensaje es demasiado largo (máx. 500 caracteres).',
        ]);

        $result = $chatService->reply(
            $request->user(),
            $validated['message'],
            $validated['history'] ?? [],
            (string) ($validated['last_topic'] ?? '')
        );

        return response()->json($result);
    }
}
