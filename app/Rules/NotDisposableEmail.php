<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NotDisposableEmail implements ValidationRule
{
    protected array $blockedDomains = [
        'yopmail.com',
        'yopmail.fr',
        'yopmail.net',
        'tempmail.com',
        'temp-mail.org',
        'temp-mail.io',
        'guerrillamail.com',
        'guerrillamail.net',
        'guerrillamail.org',
        'guerrillamail.biz',
        'mailinator.com',
        '10minutemail.com',
        '10minutemail.net',
        'throwaway.email',
        'fakeinbox.com',
        'sharklasers.com',
        'trashmail.com',
        'trashmail.net',
        'dispostable.com',
        'getnada.com',
        'mohmal.com',
        'maildrop.cc',
        'mintemail.com',
        'tempail.com',
        'emailondeck.com',
        'burnermail.io',
        'mailsac.com',
        'mytemp.email',
        'tempmailo.com',
        'mailnesia.com',
        'spamgourmet.com',
        'getairmail.com',
        'crazymailing.com',
        'inboxbear.com',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = strtolower(trim((string) $value));
        $parts = explode('@', $email);

        if (count($parts) !== 2) {
            return;
        }

        $domain = $parts[1];

        foreach ($this->blockedDomains as $blocked) {
            if ($domain === $blocked || str_ends_with($domain, '.'.$blocked)) {
                $fail('No se permiten correos temporales o desechables. Usa un correo personal válido.');

                return;
            }
        }
    }
}
