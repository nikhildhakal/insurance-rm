<?php

namespace App\Services\Accounting;

use RuntimeException;

/** A policy voucher can't be worked out or built; holds every reason found. */
class PolicyVoucherException extends RuntimeException
{
    /** @param  list<string>  $problems */
    public function __construct(public readonly array $problems)
    {
        parent::__construct(implode(' ', $problems));
    }
}
