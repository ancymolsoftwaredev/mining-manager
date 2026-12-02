<?php

namespace App\Http\Requests;

/**
 * Rules shared by the create and update-pool forms.
 */
final class PoolRules
{
    /**
     * Pools usually expect "account.worker". Letters, digits, dot, dash and
     * underscore cover every pool I've used and keep anything shell- or
     * HTML-ish out of a value that ends up in miner configs.
     */
    public static function workerName(): array
    {
        return ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/'];
    }
}
