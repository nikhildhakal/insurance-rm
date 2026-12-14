<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\UpsertLeaveBalanceRequest;
use App\Models\EmployeeLeaveBalance;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveBalanceController extends Controller
{
    /**
     * Set an employee's allocated days for a leave type and fiscal year
     * (overrides the leave type default). Used days are never edited here.
     */
    public function upsert(UpsertLeaveBalanceRequest $request): JsonResponse
    {
        $data = $request->validated();
        $keys = collect($data)->only(['employee_id', 'leave_type_id', 'fiscal_year_id'])->all();

        $balance = DB::transaction(function () use ($keys, $data) {
            $balance = EmployeeLeaveBalance::where($keys)->lockForUpdate()->first()
                ?? new EmployeeLeaveBalance($keys + ['used_days' => 0]);

            if ((float) $data['allocated_days'] < (float) $balance->used_days) {
                throw ValidationException::withMessages([
                    'allocated_days' => 'Allocated days cannot be less than the '.(float) $balance->used_days.' day(s) already used.',
                ]);
            }

            $balance->allocated_days = $data['allocated_days'];
            $balance->save();

            return $balance;
        });

        return response()->json($balance->fresh());
    }
}
