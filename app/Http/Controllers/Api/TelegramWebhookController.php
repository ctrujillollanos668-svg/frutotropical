<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\Withdrawal;
use App\Services\TelegramService;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class TelegramWebhookController extends Controller
{
    public function __construct(
        protected WalletService $walletService,
        protected TelegramService $telegramService
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $authorizedChatId = (string) config('services.telegram.chat_id');

        if ($authorizedChatId === '') {
            return response()->json(['ok' => false, 'error' => 'Telegram chat_id no configurado.'], 403);
        }

        // 1) Callback queries de botones inline
        if ($callback = $request->input('callback_query')) {
            $chatId = (string) ($callback['message']['chat']['id'] ?? '');
            if ($chatId !== $authorizedChatId) {
                return response()->json(['ok' => false, 'error' => 'Unauthorized chat'], 403);
            }

            $callbackId = (string) ($callback['id'] ?? '');
            $data = (string) ($callback['data'] ?? '');

            return $this->processCallback($callbackId, $data, $chatId);
        }

        // 2) Comandos de texto (/aprobar, /rechazar, /retiro_aprobar, /retiro_rechazar)
        if ($message = $request->input('message')) {
            $chatId = (string) ($message['chat']['id'] ?? '');
            if ($chatId !== $authorizedChatId) {
                return response()->json(['ok' => false, 'error' => 'Unauthorized chat'], 403);
            }

            $text = trim((string) ($message['text'] ?? ''));

            return $this->processCommand($text, $chatId);
        }

        return response()->json(['ok' => true]);
    }

    protected function processCallback(string $callbackId, string $data, string $chatId): JsonResponse
    {
        [$action, $id] = array_pad(explode(':', $data, 2), 2, null);

        try {
            if ($action === 'approve_deposit' && $id) {
                $deposit = Deposit::findOrFail((int) $id);
                $this->walletService->approveDeposit($deposit, 'Aprobado vía Telegram');
                $this->telegramService->answerCallbackQuery($callbackId, "Depósito #{$id} aprobado.");
                $this->telegramService->sendMessage("✅ Depósito `#{$id}` aprobado correctamente (+3 giros cliente / +2 patrocinador).", null, $chatId);
            } elseif ($action === 'reject_deposit' && $id) {
                $deposit = Deposit::findOrFail((int) $id);
                $this->walletService->rejectDeposit($deposit, 'Rechazado vía Telegram');
                $this->telegramService->answerCallbackQuery($callbackId, "Depósito #{$id} rechazado.");
                $this->telegramService->sendMessage("❌ Depósito `#{$id}` marcado como rechazado.", null, $chatId);
            } elseif ($action === 'approve_withdrawal' && $id) {
                $withdrawal = Withdrawal::findOrFail((int) $id);
                $this->walletService->approveWithdrawal($withdrawal, 'Pagado vía Telegram');
                $this->telegramService->answerCallbackQuery($callbackId, "Retiro #{$id} aprobado.");
                $this->telegramService->sendMessage("✅ Retiro `#{$id}` marcado como pagado.", null, $chatId);
            } elseif ($action === 'reject_withdrawal' && $id) {
                $withdrawal = Withdrawal::findOrFail((int) $id);
                $this->walletService->rejectWithdrawal($withdrawal, 'Rechazado vía Telegram');
                $this->telegramService->answerCallbackQuery($callbackId, "Retiro #{$id} rechazado y reembolsado.");
                $this->telegramService->sendMessage("↩️ Retiro `#{$id}` rechazado y saldo reembolsado al usuario.", null, $chatId);
            }
        } catch (RuntimeException $e) {
            $this->telegramService->answerCallbackQuery($callbackId, $e->getMessage());
        } catch (\Throwable $e) {
            $this->telegramService->answerCallbackQuery($callbackId, 'Registro no encontrado.');
        }

        return response()->json(['ok' => true]);
    }

    protected function processCommand(string $text, string $chatId): JsonResponse
    {
        // Ejemplo: /rechazar 15 Comprobante borroso
        if (preg_match('/^\/rechazar\s+(\d+)(?:\s+(.+))?$/i', $text, $m)) {
            $id = (int) $m[1];
            $reason = trim($m[2] ?? 'Rechazado por administración vía Telegram');
            try {
                $deposit = Deposit::findOrFail($id);
                $this->walletService->rejectDeposit($deposit, $reason);
                $this->telegramService->sendMessage("❌ Depósito `#{$id}` rechazado. Motivo: {$reason}", null, $chatId);
            } catch (\Throwable $e) {
                $this->telegramService->sendMessage("⚠️ Error con depósito `#{$id}`: {$e->getMessage()}", null, $chatId);
            }
        } elseif (preg_match('/^\/aprobar\s+(\d+)$/i', $text, $m)) {
            $id = (int) $m[1];
            try {
                $deposit = Deposit::findOrFail($id);
                $this->walletService->approveDeposit($deposit, 'Aprobado vía comando Telegram');
                $this->telegramService->sendMessage("✅ Depósito `#{$id}` aprobado exitosamente.", null, $chatId);
            } catch (\Throwable $e) {
                $this->telegramService->sendMessage("⚠️ Error con depósito `#{$id}`: {$e->getMessage()}", null, $chatId);
            }
        } elseif (preg_match('/^\/rechazar_retiro\s+(\d+)(?:\s+(.+))?$/i', $text, $m)) {
            $id = (int) $m[1];
            $reason = trim($m[2] ?? 'Retiro rechazado vía Telegram');
            try {
                $withdrawal = Withdrawal::findOrFail($id);
                $this->walletService->rejectWithdrawal($withdrawal, $reason);
                $this->telegramService->sendMessage("↩️ Retiro `#{$id}` rechazado y reembolsado. Motivo: {$reason}", null, $chatId);
            } catch (\Throwable $e) {
                $this->telegramService->sendMessage("⚠️ Error con retiro `#{$id}`: {$e->getMessage()}", null, $chatId);
            }
        }

        return response()->json(['ok' => true]);
    }
}
