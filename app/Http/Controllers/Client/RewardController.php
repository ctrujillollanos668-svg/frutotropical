<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class RewardController extends Controller
{
    public function redPacket(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->claimed_red_packet) {
            return redirect()->route('dashboard')
                ->with('error', 'Ya reclamaste tu bono de bienvenida. Solo está disponible una vez por cuenta.');
        }

        return view('client.red-packet', [
            'user' => $user,
        ]);
    }

    public function claimRedPacket(Request $request): JsonResponse|RedirectResponse
    {
        try {
            $result = DB::transaction(function () use ($request) {
                $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();

                if ($user->claimed_red_packet) {
                    throw new RuntimeException('Ya reclamaste tu Bono de Bienvenida.');
                }

                // Premio aleatorio entre $1.000 y $5.000 COP (1 sola vez por cuenta)
                $options = [1000, 1500, 2000, 2500, 3000, 3500, 4000, 4500, 5000];
                $reward = $options[array_rand($options)];

                $user->claimed_red_packet = true;
                $user->balance = round((float) $user->balance + $reward, 2);
                $user->save();

                $user->recordTransaction(
                    'welcome_bonus',
                    (float) $reward,
                    'Bono de Bienvenida: $'.number_format($reward, 0, ',', '.').' COP (bono para planes)'
                );

                return [
                    'reward' => $reward,
                    'new_balance' => (float) $user->balance,
                ];
            });
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return redirect()->route('dashboard')->with('error', $e->getMessage());
        }

        $formatted = '$'.number_format($result['reward'], 0, ',', '.').' COP';
        $msg = "¡Reclamaste tu Bono de Bienvenida y ganaste {$formatted}!";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'reward' => $result['reward'],
                'new_balance' => $result['new_balance'],
            ]);
        }

        return redirect()->route('dashboard')->with('success', $msg);
    }
}
