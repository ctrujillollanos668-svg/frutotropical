<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\PaymentMethod;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SupportChatService
{
    public function __construct(
        protected WalletService $walletService
    ) {}

    /**
     * Genera una respuesta inteligente y coherente usando los datos reales de la cuenta.
     *
     * @param  array<int, array{role: string, text: string}>  $history
     * @return array{reply: string, action: ?array{label: string, url: string}, suggestions: array<int, string>, topic: string}
     */
    public function reply(User $user, string $message, array $history = [], string $lastTopic = ''): array
    {
        $cleanMessage = trim($message);
        $context = $this->buildUserContext($user);

        // 1. Si hay API Key de Gemini configurada, usar IA real con contexto vivo de la cuenta
        $geminiKey = trim((string) (Setting::getValue('support_gemini_key', '') ?: env('GEMINI_API_KEY', '')));
        if ($geminiKey !== '') {
            $aiResult = $this->askGemini($geminiKey, $cleanMessage, $history, $context);
            if ($aiResult !== null) {
                return $aiResult;
            }
        }

        // 2. Motor inteligente local con diagnóstico real, comprensión de problemas y memoria de contexto
        return $this->smartLocalReply($user, $cleanMessage, $context, $lastTopic);
    }

    protected function buildUserContext(User $user): array
    {
        $firstName = trim(explode(' ', trim((string) $user->name))[0] ?: 'Cliente');
        $activePlans = $user->activePlans()->with('plan')->get();
        $claimablePlans = $activePlans->filter(fn ($up) => $up->canClaim());
        $nextClaimSeconds = $activePlans
            ->filter(fn ($up) => ! $up->canClaim())
            ->map(fn ($up) => $up->secondsUntilNextClaim())
            ->filter(fn ($s) => $s > 0)
            ->min();

        $pendingDeposit = Deposit::where('user_id', $user->id)->where('status', 'pending')->latest()->first();
        $latestDeposit = Deposit::where('user_id', $user->id)->latest()->first();
        $pendingWithdrawal = Withdrawal::where('user_id', $user->id)->where('status', 'pending')->latest()->first();
        $latestWithdrawal = Withdrawal::where('user_id', $user->id)->latest()->first();

        $catalogPlans = Plan::where('status', true)->orderBy('price')->get();
        $paymentMethods = PaymentMethod::where('status', true)
            ->whereIn('type', ['nequi', 'bancolombia'])
            ->whereNotNull('qr_image')
            ->where('qr_image', '!=', '')
            ->get()
            ->unique('type')
            ->values();

        $referralsCount = $user->referrals()->count();
        $referralEarned = (float) $user->commissionsEarned()->sum('amount');

        return [
            'first_name' => $firstName,
            'balance' => (float) $user->balance,
            'recharge_balance' => (float) $user->rechargeBalance(),
            'withdrawable_balance' => (float) $user->withdrawableBalance(),
            'total_real_deposits' => (float) $user->totalRealDeposits(),
            'claimed_red_packet' => (bool) $user->claimed_red_packet,
            'referral_code' => (string) $user->referral_code,
            'referrals_count' => $referralsCount,
            'referral_earned' => $referralEarned,
            'active_plans' => $activePlans,
            'claimable_count' => $claimablePlans->count(),
            'next_claim_seconds' => $nextClaimSeconds,
            'pending_deposit' => $pendingDeposit,
            'latest_deposit' => $latestDeposit,
            'pending_withdrawal' => $pendingWithdrawal,
            'latest_withdrawal' => $latestWithdrawal,
            'catalog_plans' => $catalogPlans,
            'payment_methods' => $paymentMethods,
            'withdrawal_open' => $this->walletService->isWithdrawalWindowOpen(),
            'hours' => (string) Setting::getValue('support_hours', 'Lunes a Sábado · 8:00 AM – 6:00 PM'),
        ];
    }

    protected function askGemini(string $apiKey, string $message, array $history, array $ctx): ?array
    {
        try {
            $plansSummary = $ctx['catalog_plans']->map(function (Plan $p) {
                return "{$p->name}: precio \${$this->cop($p->price)}, diario \${$this->cop($p->dailyEarningAmount())} ({$p->daily_percentage}%), duración {$p->duration_days} días, retorno máx \${$this->cop($p->max_return)}";
            })->implode('; ');

            $methodsSummary = $ctx['payment_methods']->map(fn ($m) => ucfirst($m->type))->implode(' y ') ?: 'Nequi y Bancolombia';
            $depStatus = $ctx['latest_deposit']
                ? "Última recarga: \${$this->cop($ctx['latest_deposit']->amount)} ({$ctx['latest_deposit']->payment_method}), estado: {$ctx['latest_deposit']->status}, fecha: {$ctx['latest_deposit']->created_at?->diffForHumans()}"
                : 'Sin recargas registradas en el sistema';
            $wdStatus = $ctx['latest_withdrawal']
                ? "Último retiro: \${$this->cop($ctx['latest_withdrawal']->amount)}, estado: {$ctx['latest_withdrawal']->status}, fecha: {$ctx['latest_withdrawal']->created_at?->diffForHumans()}"
                : 'Sin retiros registrados en el sistema';

            $systemPrompt = "Eres un agente humano de soporte de FrutoTropicales en Colombia. Hablas en español colombiano natural, empático, claro y coherente. NUNCA mandes a alguien a 'recargar' si ya te dijo que recargó y no le llega el saldo: primero revisa su estado real abajo y dale una solución real (verificar si subió el comprobante o escribir a WhatsApp/Telegram con la captura).\n\n"
                ."REGLAS REALES DE LA PLATAFORMA:\n"
                ."- Recarga mínima: \$15.000 COP por {$methodsSummary} (QR + referencia + comprobante obligatorios).\n"
                ."- Retiro mínimo: \$25.000 COP, comisión 8%, horario 8:00 AM–12:00 PM y 2:00 PM–6:00 PM. Horario ahora: ".($ctx['withdrawal_open'] ? 'ABIERTO' : 'CERRADO').".\n"
                ."- Solo se retiran ganancias de planes y comisiones de referidos (no recargas ni bono). Para comprar plan se requiere al menos 1 recarga aprobada.\n"
                ."- Reclamo diario cada 24 horas exactas en Mis Planes (no se acumulan días).\n"
                ."- Referidos: 1 solo nivel, 10% cuando el invitado directo compra un plan.\n"
                ."- Bono de bienvenida: 1 sola vez por cuenta, \$1.000 a \$5.000 COP al azar (solo para planes).\n"
                ."- Horario de atención humana: {$ctx['hours']}.\n\n"
                ."ESTADO REAL DE LA CUENTA DE {$ctx['first_name']}:\n"
                ."- Saldo total: \${$this->cop($ctx['balance'])} COP | Recarga/Bono: \${$this->cop($ctx['recharge_balance'])} COP | Retirable: \${$this->cop($ctx['withdrawable_balance'])} COP\n"
                ."- Recargas reales aprobadas: \${$this->cop($ctx['total_real_deposits'])} COP\n"
                ."- Planes activos: {$ctx['active_plans']->count()} (listos para reclamar: {$ctx['claimable_count']})\n"
                ."- {$depStatus} | {$wdStatus}\n"
                ."- Código referido: {$ctx['referral_code']} | Invitados: {$ctx['referrals_count']} | Comisiones: \${$this->cop($ctx['referral_earned'])} COP\n"
                ."- Bono reclamado: ".($ctx['claimed_red_packet'] ? 'Sí' : 'No')."\n"
                ."- Catálogo: {$plansSummary}";

            $contents = [];
            foreach (array_slice($history, -6) as $turn) {
                $contents[] = [
                    'role' => ($turn['role'] ?? 'user') === 'bot' ? 'model' : 'user',
                    'parts' => [['text' => (string) ($turn['text'] ?? '')]],
                ];
            }
            $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

            $response = Http::timeout(10)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={$apiKey}",
                [
                    'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
                    'contents' => $contents,
                    'generationConfig' => ['temperature' => 0.4, 'maxOutputTokens' => 350],
                ]
            );

            if (! $response->successful()) {
                return null;
            }

            $text = trim((string) data_get($response->json(), 'candidates.0.content.parts.0.text', ''));
            if ($text === '') {
                return null;
            }

            return [
                'reply' => $text,
                'action' => $this->inferActionFromText($message.' '.$text),
                'suggestions' => $this->defaultSuggestions($ctx),
                'topic' => $this->detectTopic($this->normalize($message)),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Motor inteligente local: prioriza problemas/reclamos reales antes que preguntas generales.
     */
    protected function smartLocalReply(User $user, string $message, array $ctx, string $lastTopic): array
    {
        $norm = $this->normalize($message);
        $amount = $this->extractAmount($norm);
        $matchedPlan = $this->matchPlanByName($norm, $ctx['catalog_plans']);

        $isProblemOrDelay = $this->hasAny($norm, [
            'no me ha llegado', 'no me llega', 'no llega', 'no llego', 'no ha llegado',
            'llevo', 'hace horas', 'dos hora', 'una hora', 'mucho tiempo', 'esperando',
            'demora', 'demorado', 'tarda', 'atrasad', 'no aparece', 'no me aparece',
            'no refleja', 'no se refleja', 'no me acredit', 'no me sum', 'no me han pagado',
            'no me pagaron', 'no me entro', 'ya pague', 'ya transferi', 'ya consigne',
            'ya recargue', 'recargue pero', 'retire pero', 'mande la plata', 'envie el comprobante',
            'se me perdio', 'problema', 'ayuda con mi', 'pendiente',
        ]);

        // ─── PRIORIDAD 1: PROBLEMAS REALES (DINERO NO LLEGA / ERRORES / BLOQUEOS) ───

        // 1A. Problema con RECARGA que no llega o lleva esperando
        if ($isProblemOrDelay && $this->hasAny($norm, ['recarg', 'deposit', 'consign', 'transfer', 'pague', 'saldo', 'comprobante', 'nequi', 'neki', 'bancolombia', 'bancolobia', 'plata']) && ! $this->hasAny($norm, ['retir', 'sacar'])) {
            return $this->replyDepositDelayOrProblem($ctx);
        }

        // 1B. Problema con RETIRO que no llega o lleva esperando
        if ($isProblemOrDelay && $this->hasAny($norm, ['retir', 'pagado', 'pagaron', 'sacar', 'cuenta'])) {
            return $this->replyWithdrawalDelayOrProblem($ctx);
        }

        // 1C. Error al escribir datos (cuenta mal, referencia mal, comprobante equivocado)
        if ($this->hasAny($norm, ['equivoque', 'equivoco', 'puse mal', 'escribi mal', 'cuenta incorrecta', 'numero mal', 'corregir', 'cancelar retiro', 'cancelar recarga'])) {
            return [
                'reply' => "Tranquilo, {$ctx['first_name']}, eso tiene solución rápida. Escríbenos de una vez por WhatsApp o Telegram (botones de arriba) indicándonos tu correo y el dato correcto.\nSi fue un retiro pendiente, el administrador lo rechaza para que el dinero vuelva completo a tu saldo y puedas pedirlo bien. Si fue una recarga, con la captura del comprobante la ajustamos sin problema.",
                'action' => null,
                'suggestions' => ['Estado de mi recarga', 'Estado de mi retiro', 'Ver mi saldo'],
                'topic' => 'human',
            ];
        }

        // 1D. No me deja comprar un plan
        if ($this->hasAny($norm, ['no me deja comprar', 'no puedo comprar', 'no puedo activar', 'no me deja activar', 'error al comprar'])) {
            return $this->replyCannotBuyPlan($ctx);
        }

        // 1E. No me deja retirar / por qué no puedo retirar
        if ($this->hasAny($norm, ['no me deja retirar', 'no puedo retirar', 'porque no puedo retirar', 'por que no puedo retirar', 'bloqueado el retiro'])) {
            return $this->replyWithdrawals($norm, $ctx);
        }

        // 1F. Invité a alguien y no me llegó la comisión de referido
        if ($this->hasAny($norm, ['referid', 'invit', 'amigo']) && $this->hasAny($norm, ['no me llego', 'no llega', 'no aparece', 'no me dieron', 'no sumo', 'comision'])) {
            return [
                'reply' => "Revisé tu red, {$ctx['first_name']}: actualmente tienes {$ctx['referrals_count']} ".($ctx['referrals_count'] === 1 ? 'invitado registrado' : 'invitados registrados')." y \${$this->cop($ctx['referral_earned'])} COP en comisiones.\nTen en cuenta dos cosas: la comisión del 10% se acredita en el momento en que tu invitado **compra un plan** (no solo al registrarse), y aplica únicamente para tus invitados directos. Si tu amigo ya compró un plan y no te sumó, escríbenos por WhatsApp con el correo de él para revisarlo.",
                'action' => ['label' => 'Ver Mi Red', 'url' => route('my-team')],
                'suggestions' => ['Ver mi saldo', 'Hablar por WhatsApp'],
                'topic' => 'referrals',
            ];
        }

        // ─── PRIORIDAD 2: SALUDOS Y DESPEDIDAS ───

        if (preg_match('/^(hola+|buenas|buenos dias|buenas tardes|buenas noches|hey|que mas|como estas|saludos|epa)\b/', $norm) && str_word_count($norm) <= 5) {
            $extra = $ctx['claimable_count'] > 0
                ? " Por cierto, tienes {$ctx['claimable_count']} ".($ctx['claimable_count'] === 1 ? 'plan listo' : 'planes listos').' para reclamar hoy.'
                : ($ctx['pending_deposit']
                    ? ' Veo que tienes una recarga de $'.$this->cop($ctx['pending_deposit']->amount).' COP en revisión.'
                    : '');

            return [
                'reply' => "Hola {$ctx['first_name']}, ¿cómo vas? Cuéntame qué necesitas y lo reviso directo en tu cuenta.{$extra}",
                'action' => $ctx['claimable_count'] > 0 ? ['label' => 'Reclamar mis planes', 'url' => route('my-plans')] : null,
                'suggestions' => $this->defaultSuggestions($ctx),
                'topic' => 'greeting',
            ];
        }

        if (preg_match('/^(gracias|muchas gracias|mil gracias|listo|perfecto|ok|vale|entendido|chao|adios|hasta luego)\b/', $norm) && str_word_count($norm) <= 5) {
            return [
                'reply' => "Con mucho gusto, {$ctx['first_name']}. Cualquier otra duda aquí estoy, y si necesitas atención directa nos puedes escribir por WhatsApp o Telegram.",
                'action' => null,
                'suggestions' => ['Ver mi saldo', 'Ver planes disponibles', 'Horario de retiros'],
                'topic' => $lastTopic,
            ];
        }

        // ─── PRIORIDAD 3: CONSULTAS ESPECÍFICAS CON CÁLCULOS O DATOS VIVOS ───

        // Plan específico mencionado por fruta
        if ($matchedPlan !== null) {
            $daily = $matchedPlan->dailyEarningAmount();
            $canAfford = $ctx['balance'] >= (float) $matchedPlan->price && $ctx['total_real_deposits'] > 0;
            $affordNote = $canAfford
                ? 'Con tu saldo actual ya te alcanza para activarlo.'
                : ($ctx['total_real_deposits'] <= 0
                    ? 'Para activarlo primero necesitas una recarga aprobada (mínimo $15.000 COP).'
                    : 'Te faltan $'.$this->cop(max(0, (float) $matchedPlan->price - $ctx['balance'])).' COP para activarlo.');

            return [
                'reply' => "{$matchedPlan->name} cuesta \${$this->cop($matchedPlan->price)} COP, te genera \${$this->cop($daily)} COP diarios ({$matchedPlan->daily_percentage}%) durante {$matchedPlan->duration_days} días, hasta completar \${$this->cop($matchedPlan->max_return)} COP. {$affordNote}",
                'action' => ['label' => 'Ver Planes', 'url' => route('plans.index')],
                'suggestions' => ['¿Cada cuánto reclamo?', '¿Cómo recargo?', 'Ver otros planes'],
                'topic' => 'plans',
            ];
        }

        // Hablar con asesor humano / WhatsApp / Telegram
        if ($this->hasAny($norm, ['humano', 'asesor', 'persona real', 'agente', 'whatsapp', 'wasap', 'wh', 'telegram', 'numero de soporte', 'llamar'])) {
            return [
                'reply' => "Claro, {$ctx['first_name']}. Puedes escribirnos directo por WhatsApp o Telegram usando los botones de arriba y un asesor revisa tu caso.\nHorario de atención: {$ctx['hours']}.",
                'action' => null,
                'suggestions' => ['Estado de mi recarga', 'Estado de mi retiro', 'Ver mi saldo'],
                'topic' => 'human',
            ];
        }

        // Cálculo de retiro con monto ("si retiro 50 mil cuanto me llega")
        if ($amount !== null && $this->hasAny($norm, ['retir', 'sacar', 'comision', 'llega', 'descuent', 'neto', 'cobran'])) {
            return $this->replyWithdrawalCalculation($amount, $ctx);
        }

        // Recomendación de plan por presupuesto ("tengo 80 mil que plan compro")
        if ($amount !== null && $this->hasAny($norm, ['plan', 'compr', 'invert', 'alcanz', 'recomiend', 'fruta', 'tengo', 'meter'])) {
            return $this->replyPlanRecommendation($amount, $ctx);
        }

        // ─── PRIORIDAD 4: CONSULTAS GENERALES POR TEMA ───

        if ($this->hasAny($norm, ['retir', 'sacar plata', 'sacar dinero', 'comision', 'horario', 'hora']) || ($lastTopic === 'withdraw' && $this->hasAny($norm, ['cuanto', 'cuando', 'por que', 'porque', 'minimo', 'demora']))) {
            return $this->replyWithdrawals($norm, $ctx);
        }

        if ($this->hasAny($norm, ['recarg', 'deposit', 'consign', 'transfer', 'nequi', 'neki', 'bancolombia', 'bancolobia', 'qr', 'comprobante', 'referencia']) || ($lastTopic === 'deposit' && $this->hasAny($norm, ['cuanto', 'cuando', 'demora', 'minimo', 'como']))) {
            return $this->replyDeposits($norm, $ctx);
        }

        if ($this->hasAny($norm, ['reclam', 'mis planes', 'plan activo', 'cuanto llevo', 'cuando cobro', 'olvida', 'acumul', '24 hora', 'cada cuanto'])) {
            return $this->replyMyPlans($norm, $ctx);
        }

        if ($this->hasAny($norm, ['saldo', 'balance', 'cuanto tengo', 'mi plata', 'mi dinero', 'mi cuenta', 'ganancias'])) {
            return $this->replyBalance($ctx);
        }

        if ($this->hasAny($norm, ['plan', 'producto', 'fruta', 'invertir', 'como gano', 'como funciona', 'catalogo', 'barato', 'economico', 'caro', 'rentable'])) {
            return $this->replyCatalog($ctx);
        }

        if ($this->hasAny($norm, ['referid', 'invit', 'equipo', 'red', 'codigo', 'link', 'enlace', 'amigo', '10%'])) {
            return $this->replyReferrals($ctx);
        }

        if ($this->hasAny($norm, ['bono', 'regalo', 'sobre rojo', 'premio', 'bienvenida', 'candado'])) {
            return $this->replyBonus($ctx);
        }

        if ($this->hasAny($norm, ['contrasena', 'clave', 'password', 'perfil', 'telefono', 'correo', 'cambiar nombre', 'bloqu'])) {
            return [
                'reply' => 'Puedes cambiar tu nombre, teléfono o contraseña directamente en tu Perfil. Si tienes algún problema para entrar o tu cuenta está bloqueada, escríbenos por WhatsApp o Telegram.',
                'action' => ['label' => 'Ir a mi Perfil', 'url' => route('profile.edit')],
                'suggestions' => ['Ver mi saldo', '¿Cómo retiro?', 'Hablar por WhatsApp'],
                'topic' => 'profile',
            ];
        }

        if ($this->hasAny($norm, ['segur', 'confiabl', 'real', 'paga', 'estafa', 'funciona de verdad'])) {
            return [
                'reply' => "En FrutoTropicales cada movimiento queda registrado en tu cuenta: tus recargas con comprobante, tus ganancias diarias cada 24 horas y tus retiros directo a Nequi o Bancolombia. Además siempre tienes atención humana por WhatsApp y Telegram ({$ctx['hours']}).",
                'action' => ['label' => 'Ver Planes', 'url' => route('plans.index')],
                'suggestions' => ['¿Cómo recargo?', '¿Cuándo puedo retirar?', 'Ver planes disponibles'],
                'topic' => 'general',
            ];
        }

        // Fallback honesto y útil
        return [
            'reply' => "No entendí bien esa parte, {$ctx['first_name']}, pero si es algo puntual de tu cuenta puedes explicármelo con otras palabras (por ejemplo: si una recarga o retiro no te llega, cuánto tienes disponible o qué plan te conviene) o escribirnos directo por WhatsApp o Telegram arriba.",
            'action' => null,
            'suggestions' => $this->defaultSuggestions($ctx),
            'topic' => $lastTopic,
        ];
    }

    protected function replyDepositDelayOrProblem(array $ctx): array
    {
        // Caso 1: SÍ tiene una recarga pendiente registrada en la BD
        if ($ctx['pending_deposit']) {
            $dep = $ctx['pending_deposit'];
            $ago = $dep->created_at?->diffForHumans() ?? 'hace un momento';
            $amountStr = '$'.$this->cop($dep->amount).' COP';

            return [
                'reply' => "Entiendo la molestia por la espera, {$ctx['first_name']}. Revisé tu cuenta y efectivamente veo tu recarga de {$amountStr} por {$dep->payment_method} (enviada {$ago}) todavía en estado pendiente.\nComo ya llevas esperando, escríbenos de una vez por WhatsApp o Telegram (botones de arriba) con la foto del comprobante y tu correo para que el administrador te la apruebe en este momento.",
                'action' => null,
                'suggestions' => ['Ver mi saldo', 'Hablar por WhatsApp'],
                'topic' => 'deposit',
            ];
        }

        // Caso 2: Su última recarga fue RECHAZADA
        if ($ctx['latest_deposit'] && $ctx['latest_deposit']->status === 'rejected') {
            $dep = $ctx['latest_deposit'];
            $ago = $dep->created_at?->diffForHumans() ?? 'hace poco';
            $reason = $dep->admin_notes ? " Motivo registrado: \"{$dep->admin_notes}\"." : '';

            return [
                'reply' => "Revisé tu cuenta, {$ctx['first_name']}, y el motivo por el que no ves el saldo es que tu última recarga de \${$this->cop($dep->amount)} COP ({$ago}) fue rechazada.{$reason}\nSi ya hiciste el pago real desde tu banco, envíanos el comprobante por WhatsApp o Telegram para revisarlo y solucionarlo contigo.",
                'action' => null,
                'suggestions' => ['Hablar por WhatsApp', 'Ver mi saldo'],
                'topic' => 'deposit',
            ];
        }

        // Caso 3: Su última recarga YA FUE APROBADA
        if ($ctx['latest_deposit'] && $ctx['latest_deposit']->status === 'approved') {
            $dep = $ctx['latest_deposit'];
            $ago = $dep->created_at?->diffForHumans() ?? 'hace poco';

            return [
                'reply' => "Revisé tu cuenta ahora mismo, {$ctx['first_name']}: no tienes ninguna recarga pendiente. Tu última recarga registrada fue de \${$this->cop($dep->amount)} COP ({$ago}) y ya aparece aprobada (tu saldo actual es \${$this->cop($ctx['balance'])} COP).\nSi hiciste una transferencia NUEVA y no aparece aquí, verifica si alcanzaste a subir el comprobante en la app; si ya lo enviaste o el dinero ya salió de tu Nequi/Bancolombia, escríbenos por WhatsApp o Telegram con la captura para acreditártela de una vez.",
                'action' => null,
                'suggestions' => ['Ver mi saldo', 'Hablar por WhatsApp'],
                'topic' => 'deposit',
            ];
        }

        // Caso 4: NO tiene ninguna recarga registrada en el sistema
        return [
            'reply' => "Revisé tu cuenta ahora mismo, {$ctx['first_name']}, y no me aparece ninguna recarga registrada en el sistema.\nEsto suele pasar cuando transfieres por Nequi o Bancolombia pero todavía falta enviar el formulario con la referencia y la foto del comprobante en la app. Si ya hiciste la transferencia y tienes la captura, súbela en Recargar o envíanosla directo por WhatsApp/Telegram para ayudarte a acreditarla de inmediato.",
            'action' => ['label' => 'Subir comprobante', 'url' => route('deposit.index')],
            'suggestions' => ['Hablar por WhatsApp', 'Ver mi saldo'],
            'topic' => 'deposit',
        ];
    }

    protected function replyWithdrawalDelayOrProblem(array $ctx): array
    {
        if ($ctx['pending_withdrawal']) {
            $wd = $ctx['pending_withdrawal'];
            $ago = $wd->created_at?->diffForHumans() ?? 'hace poco';

            return [
                'reply' => "Revisé tu cuenta, {$ctx['first_name']}: tu retiro por \${$this->cop($wd->amount)} COP (recibes \${$this->cop($wd->net_amount)} COP netos) enviado {$ago} sigue pendiente de pago.\nSi ya pasó bastante tiempo dentro del horario hábil, escríbenos por WhatsApp o Telegram con tu correo para que el administrador verifique y agilice tu transferencia.",
                'action' => null,
                'suggestions' => ['Ver mi saldo', 'Hablar por WhatsApp'],
                'topic' => 'withdraw',
            ];
        }

        if ($ctx['latest_withdrawal'] && $ctx['latest_withdrawal']->status === 'rejected') {
            $wd = $ctx['latest_withdrawal'];
            $reason = $wd->admin_notes ? " Motivo: \"{$wd->admin_notes}\"." : '';

            return [
                'reply' => "Tu último retiro de \${$this->cop($wd->amount)} COP fue rechazado y el dinero se devolvió automáticamente a tu saldo.{$reason} Si necesitas aclararlo, escríbenos por WhatsApp o Telegram.",
                'action' => ['label' => 'Ver mis retiros', 'url' => route('withdraw.index')],
                'suggestions' => ['Ver mi saldo', 'Hablar por WhatsApp'],
                'topic' => 'withdraw',
            ];
        }

        if ($ctx['latest_withdrawal'] && $ctx['latest_withdrawal']->status === 'approved') {
            $wd = $ctx['latest_withdrawal'];
            $ago = $wd->created_at?->diffForHumans() ?? 'hace poco';

            return [
                'reply' => "En el sistema tu último retiro de \${$this->cop($wd->amount)} COP (\${$this->cop($wd->net_amount)} COP netos, enviado {$ago}) ya figura como aprobado y pagado.\nSi todavía no ves la plata reflejada en tu Nequi o Bancolombia, escríbenos de una vez por WhatsApp o Telegram para enviarte el comprobante y revisar la cuenta destino.",
                'action' => null,
                'suggestions' => ['Hablar por WhatsApp', 'Ver mi saldo'],
                'topic' => 'withdraw',
            ];
        }

        return [
            'reply' => "Revisé tu cuenta y no me aparece ningún retiro registrado todavía. Si intentaste solicitarlo y no pasó, revisa que tengas al menos \$25.000 COP en ganancias retirables y que estés dentro del horario (8:00 AM–12:00 PM o 2:00 PM–6:00 PM).",
            'action' => ['label' => 'Ver sección Retirar', 'url' => route('withdraw.index')],
            'suggestions' => ['Ver mi saldo', 'Hablar por WhatsApp'],
            'topic' => 'withdraw',
        ];
    }

    protected function replyCannotBuyPlan(array $ctx): array
    {
        if ($ctx['total_real_deposits'] <= 0) {
            return [
                'reply' => "Revisé tu cuenta, {$ctx['first_name']}: no te deja activar un plan porque aún no tienes ninguna recarga real aprobada (aunque tengas saldo del bono de bienvenida, el sistema pide al menos una recarga aprobada para activar planes).",
                'action' => ['label' => 'Ir a Recargar', 'url' => route('deposit.index')],
                'suggestions' => ['Estado de mi recarga', 'Ver mi saldo'],
                'topic' => 'plans',
            ];
        }

        $cheapest = $ctx['catalog_plans']->first();
        if ($cheapest && $ctx['balance'] < (float) $cheapest->price) {
            $missing = (float) $cheapest->price - $ctx['balance'];

            return [
                'reply' => "Actualmente tienes \${$this->cop($ctx['balance'])} COP en tu cuenta y el plan más económico ({$cheapest->name}) cuesta \${$this->cop($cheapest->price)} COP, así que te faltan \${$this->cop($missing)} COP para activarlo.",
                'action' => ['label' => 'Ir a Recargar', 'url' => route('deposit.index')],
                'suggestions' => ['Ver planes disponibles', 'Ver mi saldo'],
                'topic' => 'plans',
            ];
        }

        return [
            'reply' => "Tu cuenta sí cumple los requisitos para comprar (tienes \${$this->cop($ctx['balance'])} COP disponibles). Asegúrate de seleccionar 'Recargas' en el selector 'Pagar con' del plan que quieres activar; si te sale algún error específico, dímelo o escríbenos por WhatsApp.",
            'action' => ['label' => 'Ir a Planes', 'url' => route('plans.index')],
            'suggestions' => ['Ver mi saldo', 'Hablar por WhatsApp'],
            'topic' => 'plans',
        ];
    }

    protected function replyBalance(array $ctx): array
    {
        $lines = [
            "Así está tu cuenta en este momento, {$ctx['first_name']}:",
            "• Saldo total: \${$this->cop($ctx['balance'])} COP",
            "• Saldo para comprar planes (recargas/bono): \${$this->cop($ctx['recharge_balance'])} COP",
            "• Ganancias retirables: \${$this->cop($ctx['withdrawable_balance'])} COP",
        ];

        if ($ctx['pending_deposit']) {
            $lines[] = '• Además tienes una recarga pendiente de $'.$this->cop($ctx['pending_deposit']->amount).' COP en verificación.';
        }

        if ($ctx['withdrawable_balance'] >= WalletService::MIN_WITHDRAWAL) {
            $lines[] = 'Ya superas el mínimo de $25.000 COP y puedes retirar dentro del horario habilitado.';
            $action = ['label' => 'Ir a Retirar', 'url' => route('withdraw.index')];
        } elseif ($ctx['total_real_deposits'] <= 0) {
            $lines[] = 'Aún no tienes recargas aprobadas. Con tu primera recarga (mínimo $15.000 COP) puedes activar un plan.';
            $action = ['label' => 'Ir a Recargar', 'url' => route('deposit.index')];
        } else {
            $missing = WalletService::MIN_WITHDRAWAL - $ctx['withdrawable_balance'];
            $lines[] = "Te faltan \${$this->cop($missing)} COP en ganancias para llegar al mínimo de retiro (\$25.000 COP).";
            $action = ['label' => 'Ver mis planes', 'url' => route('my-plans')];
        }

        return [
            'reply' => implode("\n", $lines),
            'action' => $action,
            'suggestions' => ['¿Cuándo puedo retirar?', 'Estado de mis planes', 'Estado de mi recarga'],
            'topic' => 'balance',
        ];
    }

    protected function replyDeposits(string $norm, array $ctx): array
    {
        $methods = $ctx['payment_methods']->map(fn ($m) => ucfirst($m->type))->implode(' o ') ?: 'Nequi o Bancolombia';

        if ($this->hasAny($norm, ['estado', 'mia', 'mi recarga', 'mi deposito', 'pendiente', 'aprobaron', 'rechaz'])) {
            return $this->replyDepositDelayOrProblem($ctx);
        }

        $extra = $ctx['pending_deposit']
            ? "\nNota: actualmente tienes una recarga pendiente de \$".$this->cop($ctx['pending_deposit']->amount).' COP en revisión.'
            : '';

        return [
            'reply' => "Para recargar entra a Recargar, escanea el QR de {$methods}, haz la transferencia (mínimo \$15.000 COP) y envía el número de referencia junto con la foto del comprobante. En pocos minutos queda acreditada.{$extra}",
            'action' => ['label' => 'Ir a Recargar', 'url' => route('deposit.index')],
            'suggestions' => ['Estado de mi recarga', 'Ver planes disponibles', 'Ver mi saldo'],
            'topic' => 'deposit',
        ];
    }

    protected function replyWithdrawals(string $norm, array $ctx): array
    {
        if ($this->hasAny($norm, ['estado', 'mi retiro', 'pendiente', 'aprobaron', 'pagaron', 'rechaz'])) {
            return $this->replyWithdrawalDelayOrProblem($ctx);
        }

        $reasons = [];
        if ($ctx['total_real_deposits'] < WalletService::MIN_ACTIVATION_DEPOSIT) {
            $reasons[] = 'primero necesitas al menos $15.000 COP en recargas aprobadas';
        }
        if ($ctx['withdrawable_balance'] < WalletService::MIN_WITHDRAWAL) {
            $reasons[] = 'tienes $'.$this->cop($ctx['withdrawable_balance']).' COP retirables y el mínimo es $25.000 COP (solo se retiran ganancias de planes y referidos, no recargas ni bono)';
        }
        if (! $ctx['withdrawal_open']) {
            $reasons[] = 'ahora mismo estamos fuera de horario (abre de 8:00 AM a 12:00 PM y de 2:00 PM a 6:00 PM)';
        }

        if (empty($reasons)) {
            $net = round($ctx['withdrawable_balance'] * (1 - WalletService::WITHDRAWAL_FEE_RATE));

            return [
                'reply' => "Sí puedes retirar ahora mismo. Tienes \${$this->cop($ctx['withdrawable_balance'])} COP retirables (con la comisión del 8% recibirías \${$this->cop($net)} COP si retiras todo). Horario: 8:00 AM–12:00 PM y 2:00 PM–6:00 PM.",
                'action' => ['label' => 'Solicitar retiro', 'url' => route('withdraw.index')],
                'suggestions' => ['Si retiro 50 mil cuánto llega', 'Estado de mi retiro'],
                'topic' => 'withdraw',
            ];
        }

        $reasonText = ucfirst(implode('; además, ', $reasons)).'.';

        return [
            'reply' => "Condiciones de retiro: mínimo \$25.000 COP, comisión del 8% y horario de 8:00 AM a 12:00 PM y de 2:00 PM a 6:00 PM.\nEn tu cuenta ahora mismo: {$reasonText}",
            'action' => ['label' => 'Ir a Retirar', 'url' => route('withdraw.index')],
            'suggestions' => ['Ver mi saldo', 'Estado de mis planes', '¿Cómo recargo?'],
            'topic' => 'withdraw',
        ];
    }

    protected function replyWithdrawalCalculation(float $amount, array $ctx): array
    {
        if ($amount < WalletService::MIN_WITHDRAWAL) {
            return [
                'reply' => "El monto mínimo para retirar es \$25.000 COP, así que \${$this->cop($amount)} COP todavía no alcanza. Cuando retires \$25.000 COP te llegan \$23.000 COP netos (descontando el 8%).",
                'action' => ['label' => 'Ver mi saldo', 'url' => route('withdraw.index')],
                'suggestions' => ['Ver mi saldo', 'Horario de retiros'],
                'topic' => 'withdraw',
            ];
        }

        $fee = round($amount * WalletService::WITHDRAWAL_FEE_RATE);
        $net = round($amount - $fee);
        $canNow = $ctx['withdrawable_balance'] >= $amount
            ? 'Tu saldo retirable actual sí te alcanza para ese monto.'
            : 'Ahora mismo tienes $'.$this->cop($ctx['withdrawable_balance']).' COP disponibles para retirar.';

        return [
            'reply' => "Si retiras \${$this->cop($amount)} COP, la comisión del 8% es \${$this->cop($fee)} COP y te llegan \${$this->cop($net)} COP netos a tu cuenta. {$canNow}",
            'action' => ['label' => 'Ir a Retirar', 'url' => route('withdraw.index')],
            'suggestions' => ['Horario de retiros', 'Estado de mi retiro'],
            'topic' => 'withdraw',
        ];
    }

    protected function replyMyPlans(string $norm, array $ctx): array
    {
        if ($this->hasAny($norm, ['olvida', 'acumul', 'pierd', 'no reclamo', 'ayer'])) {
            return [
                'reply' => 'Las ganancias no se acumulan automáticamente por varios días: cada reclamo te paga 1 día y reinicia el contador de 24 horas. Lo mejor es entrar una vez al día a Mis Planes para no atrasar tus cobros.',
                'action' => ['label' => 'Ir a Mis Planes', 'url' => route('my-plans')],
                'suggestions' => ['Estado de mis planes', '¿Cuándo puedo retirar?'],
                'topic' => 'plans',
            ];
        }

        $count = $ctx['active_plans']->count();
        if ($count === 0) {
            return [
                'reply' => "Todavía no tienes planes activos, {$ctx['first_name']}. Puedes ver el catálogo desde \$30.000 COP; apenas actives uno, podrás reclamar ganancias cada 24 horas exactas.",
                'action' => ['label' => 'Ver Planes', 'url' => route('plans.index')],
                'suggestions' => ['Ver planes disponibles', '¿Cómo recargo?'],
                'topic' => 'plans',
            ];
        }

        if ($ctx['claimable_count'] > 0) {
            $word = $ctx['claimable_count'] === 1 ? 'plan listo' : 'planes listos';

            return [
                'reply' => "Tienes {$count} ".($count === 1 ? 'plan activo' : 'planes activos')." y {$ctx['claimable_count']} {$word} para reclamar ahora mismo. Entra a Mis Planes y presiona el botón de reclamar.",
                'action' => ['label' => 'Reclamar ahora', 'url' => route('my-plans')],
                'suggestions' => ['Ver mi saldo', '¿Cuándo puedo retirar?'],
                'topic' => 'plans',
            ];
        }

        $timeLeft = $this->formatSeconds($ctx['next_claim_seconds'] ?? 0);

        return [
            'reply' => "Tienes {$count} ".($count === 1 ? 'plan activo' : 'planes activos').". Tu próximo reclamo se habilita en {$timeLeft}. Cada plan se reclama cada 24 horas exactas.",
            'action' => ['label' => 'Ver Mis Planes', 'url' => route('my-plans')],
            'suggestions' => ['Ver mi saldo', 'Ver otros planes'],
            'topic' => 'plans',
        ];
    }

    protected function replyCatalog(array $ctx): array
    {
        /** @var Collection<int, Plan> $plans */
        $plans = $ctx['catalog_plans'];
        if ($plans->isEmpty()) {
            return [
                'reply' => 'En este momento no hay planes activos en el catálogo. Escríbenos por WhatsApp para más información.',
                'action' => null,
                'suggestions' => ['Hablar por WhatsApp', 'Ver mi saldo'],
                'topic' => 'plans',
            ];
        }

        $minPlan = $plans->first();
        $maxPlan = $plans->last();
        $sample = $plans->take(4)->map(fn (Plan $p) => "• {$p->name}: \${$this->cop($p->price)} (ganas \${$this->cop($p->dailyEarningAmount())}/día)")->implode("\n");

        return [
            'reply' => "Tenemos {$plans->count()} planes activos desde \${$this->cop($minPlan->price)} hasta \${$this->cop($maxPlan->price)} COP. Algunos de ellos:\n{$sample}\nDime cuánto piensas invertir (ej: \"tengo 80 mil\") y te recomiendo el ideal.",
            'action' => ['label' => 'Ver todos los Planes', 'url' => route('plans.index')],
            'suggestions' => ['Tengo 50 mil qué plan compro', '¿Cómo recargo?', '¿Cada cuánto reclamo?'],
            'topic' => 'plans',
        ];
    }

    protected function replyPlanRecommendation(float $budget, array $ctx): array
    {
        /** @var Collection<int, Plan> $plans */
        $plans = $ctx['catalog_plans'];
        $fitting = $plans->filter(fn (Plan $p) => (float) $p->price <= $budget)->sortByDesc('price')->first();

        if (! $fitting) {
            $cheapest = $plans->first();
            $cheapestMsg = $cheapest
                ? "El plan más económico actual es {$cheapest->name} por \${$this->cop($cheapest->price)} COP."
                : 'Consulta los planes disponibles en el catálogo.';

            return [
                'reply' => "Con \${$this->cop($budget)} COP aún no te alcanza para activar un plan. {$cheapestMsg}",
                'action' => ['label' => 'Ver Planes', 'url' => route('plans.index')],
                'suggestions' => ['¿Cómo recargo?', 'Ver planes disponibles'],
                'topic' => 'plans',
            ];
        }

        $daily = $fitting->dailyEarningAmount();

        return [
            'reply' => "Con \${$this->cop($budget)} COP te recomiendo el {$fitting->name} (\${$this->cop($fitting->price)} COP): te da \${$this->cop($daily)} COP diarios durante {$fitting->duration_days} días, para un total de \${$this->cop($fitting->max_return)} COP.",
            'action' => ['label' => 'Ver este Plan', 'url' => route('plans.index')],
            'suggestions' => ['¿Cómo recargo?', '¿Cada cuánto reclamo?'],
            'topic' => 'plans',
        ];
    }

    protected function replyReferrals(array $ctx): array
    {
        return [
            'reply' => "Tu código de invitación es {$ctx['referral_code']}. Por cada persona que se registre con tu enlace y compre un plan, ganas el 10% directo en saldo retirable (solo aplica para invitados directos).\nActualmente tienes {$ctx['referrals_count']} ".($ctx['referrals_count'] === 1 ? 'invitado' : 'invitados')." y has ganado \${$this->cop($ctx['referral_earned'])} COP en comisiones.",
            'action' => ['label' => 'Ir a Mi Red', 'url' => route('my-team')],
            'suggestions' => ['Ver mi saldo', '¿Cuándo puedo retirar?'],
            'topic' => 'referrals',
        ];
    }

    protected function replyBonus(array $ctx): array
    {
        if ($ctx['claimed_red_packet']) {
            return [
                'reply' => 'Ya reclamaste tu bono de bienvenida (se entrega una sola vez por cuenta). Recuerda que el bono suma al saldo para comprar planes y no es retirable directamente.',
                'action' => ['label' => 'Ver Planes', 'url' => route('plans.index')],
                'suggestions' => ['Ver mi saldo', 'Ver planes disponibles'],
                'topic' => 'bonus',
            ];
        }

        return [
            'reply' => 'Todavía tienes disponible tu bono de bienvenida. Al abrirlo recibes un premio al azar entre $1.000 y $5.000 COP (una sola vez por cuenta) para usarlo en planes.',
            'action' => ['label' => 'Reclamar Bono', 'url' => route('rewards.red-packet')],
            'suggestions' => ['Ver mi saldo', '¿Cómo recargo?'],
            'topic' => 'bonus',
        ];
    }

    protected function defaultSuggestions(array $ctx): array
    {
        $list = ['Ver mi saldo'];
        if ($ctx['claimable_count'] > 0) {
            $list[] = '¿Cuándo reclamo mis planes?';
        } elseif ($ctx['pending_deposit']) {
            $list[] = 'Estado de mi recarga';
        } else {
            $list[] = '¿Cómo recargo?';
        }
        $list[] = '¿Cuándo puedo retirar?';
        $list[] = 'Ver planes disponibles';

        return array_slice($list, 0, 4);
    }

    protected function inferActionFromText(string $text): ?array
    {
        $norm = $this->normalize($text);
        if ($this->hasAny($norm, ['subir comprobante', 'ir a recargar'])) {
            return ['label' => 'Ir a Recargar', 'url' => route('deposit.index')];
        }
        if ($this->hasAny($norm, ['solicitar retiro', 'ir a retirar'])) {
            return ['label' => 'Ir a Retirar', 'url' => route('withdraw.index')];
        }
        if ($this->hasAny($norm, ['mis planes', 'reclamar ahora'])) {
            return ['label' => 'Ir a Mis Planes', 'url' => route('my-plans')];
        }
        if ($this->hasAny($norm, ['mi red', 'codigo de invitacion'])) {
            return ['label' => 'Ir a Mi Red', 'url' => route('my-team')];
        }

        return null;
    }

    protected function detectTopic(string $norm): string
    {
        if ($this->hasAny($norm, ['retir', 'comision', 'horario'])) {
            return 'withdraw';
        }
        if ($this->hasAny($norm, ['recarg', 'deposit', 'qr', 'nequi', 'bancolombia'])) {
            return 'deposit';
        }
        if ($this->hasAny($norm, ['plan', 'reclam', 'fruta'])) {
            return 'plans';
        }
        if ($this->hasAny($norm, ['referid', 'invit', 'codigo'])) {
            return 'referrals';
        }

        return 'general';
    }

    protected function matchPlanByName(string $norm, Collection $plans): ?Plan
    {
        foreach ($plans as $plan) {
            $planNorm = $this->normalize($plan->name);
            $keywords = array_filter(explode(' ', $planNorm), fn ($w) => strlen($w) >= 4 && ! in_array($w, ['plan', 'hass', 'oro'], true));
            foreach ($keywords as $word) {
                if (str_contains($norm, $word)) {
                    return $plan;
                }
            }
        }

        return null;
    }

    protected function extractAmount(string $norm): ?float
    {
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*millon(?:es)?/', $norm, $m)) {
            return (float) str_replace(',', '.', $m[1]) * 1000000;
        }

        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(?:mil|k)\b/', $norm, $m)) {
            return (float) str_replace(',', '.', $m[1]) * 1000;
        }

        if (preg_match('/\b(\d{1,3}(?:[.,]\d{3})+|\d{4,8})\b/', $norm, $m)) {
            $digits = (float) preg_replace('/\D+/', '', $m[1]);
            if ($digits >= 1000) {
                return $digits;
            }
        }

        return null;
    }

    protected function normalize(string $text): string
    {
        $ascii = Str::ascii(mb_strtolower($text, 'UTF-8'));

        return trim((string) preg_replace('/\s+/', ' ', $ascii));
    }

    protected function hasAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    protected function cop(float|int|string $value): string
    {
        return number_format((float) $value, 0, ',', '.');
    }

    protected function formatSeconds(int $seconds): string
    {
        if ($seconds <= 60) {
            return 'menos de 1 minuto';
        }
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($hours > 0 && $minutes > 0) {
            return "{$hours}h {$minutes}m";
        }
        if ($hours > 0) {
            return "{$hours} horas";
        }

        return "{$minutes} minutos";
    }
}
