<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    protected ?string $botToken;
    protected ?string $chatId;

    public function __construct()
    {
        $this->botToken = config('services.telegram.bot_token');
        $this->chatId = config('services.telegram.chat_id');
    }

    public function isConfigured(): bool
    {
        return ! empty($this->botToken) && ! empty($this->chatId);
    }

    public function notifyNewDeposit(Deposit $deposit): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        $deposit->loadMissing('user');
        $user = $deposit->user;
        $amount = number_format((float) $deposit->amount, 0, ',', '.');

        $caption = "🏛️ *NUEVA RECARGA PENDIENTE — FrutoTropicales*\n\n"
            ."🆔 *ID:* `#{$deposit->id}`\n"
            ."👤 *Cliente:* {$user->name}\n"
            ."📧 *Correo:* {$user->email}\n"
            ."📱 *Teléfono:* {$user->phone}\n"
            ."💰 *Monto:* \${$amount} COP\n"
            ."💳 *Método:* {$deposit->payment_method}\n"
            .'🔖 *Referencia:* '.($deposit->transaction_hash ?: 'N/A');

        $replyMarkup = [
            'inline_keyboard' => [
                [
                    ['text' => '✅ Aprobar Recarga', 'callback_data' => "approve_deposit:{$deposit->id}"],
                    ['text' => '❌ Rechazar', 'callback_data' => "reject_deposit:{$deposit->id}"],
                ],
            ],
        ];

        $proofPath = public_path(ltrim($deposit->proof_image, '/'));

        try {
            if (is_file($proofPath) && is_readable($proofPath)) {
                Http::timeout(10)
                    ->attach('photo', file_get_contents($proofPath), basename($proofPath))
                    ->post("https://api.telegram.org/bot{$this->botToken}/sendPhoto", [
                        'chat_id' => $this->chatId,
                        'caption' => $caption,
                        'parse_mode' => 'Markdown',
                        'reply_markup' => json_encode($replyMarkup),
                    ]);
            } else {
                $this->sendMessage($caption, $replyMarkup);
            }
        } catch (\Throwable $e) {
            Log::warning('Telegram deposit notification failed: '.$e->getMessage());
        }
    }

    public function notifyNewWithdrawal(Withdrawal $withdrawal): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        $withdrawal->loadMissing('user');
        $user = $withdrawal->user;
        $gross = number_format((float) $withdrawal->amount, 0, ',', '.');
        $fee = number_format((float) $withdrawal->fee, 0, ',', '.');
        $net = number_format((float) $withdrawal->net_amount, 0, ',', '.');

        $message = "💸 *NUEVA SOLICITUD DE RETIRO — FrutoTropicales*\n\n"
            ."🆔 *ID:* `#{$withdrawal->id}`\n"
            ."👤 *Cliente:* {$user->name} ({$user->email})\n"
            ."🏦 *Método:* ".($withdrawal->payment_method ?: 'Cuenta')."\n"
            ."🪪 *Titular:* {$withdrawal->account_holder_name}\n"
            ."🔢 *Cuenta/Billetera:* `{$withdrawal->wallet_or_account}`\n"
            ."💵 *Bruto:* \${$gross} COP\n"
            ."🧾 *Comisión (8%):* \${$fee} COP\n"
            ."✅ *NETO A PAGAR:* *\${$net} COP*";

        $replyMarkup = [
            'inline_keyboard' => [
                [
                    ['text' => '✅ Marcar Pagado', 'callback_data' => "approve_withdrawal:{$withdrawal->id}"],
                    ['text' => '❌ Rechazar y Reembolsar', 'callback_data' => "reject_withdrawal:{$withdrawal->id}"],
                ],
            ],
        ];

        $this->sendMessage($message, $replyMarkup);
    }

    public function sendMessage(string $text, ?array $replyMarkup = null, ?string $chatId = null): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        $payload = [
            'chat_id' => $chatId ?? $this->chatId,
            'text' => $text,
            'parse_mode' => 'Markdown',
        ];

        if ($replyMarkup) {
            $payload['reply_markup'] = json_encode($replyMarkup);
        }

        try {
            Http::timeout(10)->post("https://api.telegram.org/bot{$this->botToken}/sendMessage", $payload);
        } catch (\Throwable $e) {
            Log::warning('Telegram sendMessage failed: '.$e->getMessage());
        }
    }

    public function answerCallbackQuery(string $callbackQueryId, string $text): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        try {
            Http::timeout(8)->post("https://api.telegram.org/bot{$this->botToken}/answerCallbackQuery", [
                'callback_query_id' => $callbackQueryId,
                'text' => $text,
                'show_alert' => true,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Telegram answerCallbackQuery failed: '.$e->getMessage());
        }
    }
}
