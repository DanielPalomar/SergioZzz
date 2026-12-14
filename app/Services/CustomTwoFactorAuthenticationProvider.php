<?php

namespace App\Services;

use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider as TwoFactorAuthenticationProviderContract;
use Laravel\Fortify\TwoFactorAuthenticationProvider as BaseProvider;

class CustomTwoFactorAuthenticationProvider extends BaseProvider implements TwoFactorAuthenticationProviderContract
{
    public function verify($secret, $code): bool
    {
        $normalizedCode = preg_replace('/[\s-]+/', '', (string) $code) ?? '';

        if ($normalizedCode === '') {
            return false;
        }

        $this->engine->setWindow(config('fortify-options.two-factor-authentication.window', 2));

        return parent::verify($secret, $normalizedCode);
    }
}
