<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A leave business rule was broken (overlap, insufficient balance, own approval...).
 * Rendered as a 422 with a message the UI can show as-is.
 */
class LeaveRuleException extends RuntimeException
{
    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 422);
    }
}
