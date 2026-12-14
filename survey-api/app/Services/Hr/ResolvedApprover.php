<?php

namespace App\Services\Hr;

use App\Models\Employee;

/**
 * Who decides an employee's leave, and why: the hierarchy level name, or 'Approver override'.
 */
final readonly class ResolvedApprover
{
    public const VIA_OVERRIDE = 'Approver override';

    public function __construct(public Employee $employee, public string $via) {}
}
