<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\RejectLeaveRequest;
use App\Http\Requests\Hr\StoreLeaveRequest;
use App\Models\Employee;
use App\Models\FiscalYear;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Services\Hr\LeaveApproverResolver;
use App\Services\Hr\LeaveService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LeaveController extends Controller
{
    public function __construct(private LeaveService $leaves, private LeaveApproverResolver $approvers) {}

    /**
     * HR (view leaves) sees everyone's leave; others see their own plus the leave of the
     * employees they currently approve for. awaiting=me: pending leave the user decides
     * (for HR also pending leave nobody in the hierarchy can decide).
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Leave::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Leave::STATUSES)],
            'employee_id' => ['nullable', 'integer'],
            'leave_type_id' => ['nullable', 'integer'],
            'fiscal_year_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'awaiting' => ['nullable', Rule::in(['me'])],
        ]);
        $user = $request->user();
        $seeAll = $user->can('view leaves');
        $awaiting = ($filters['awaiting'] ?? null) === 'me';
        // Only incharges / override approvers have reports; skip the scan for everyone else.
        $approvesFor = ($awaiting || ! $seeAll) && $this->approvers->isLeaveApprover($user)
            ? $this->approvers->employeeIdsAwaiting($user)
            : [];

        $page = Leave::query()
            // The full employee (with branch) is needed to resolve the approver of pending rows.
            ->with(['employee.branch', 'leaveType:id,name', 'requestedBy:id,name', 'decidedBy:id,name'])
            ->when($awaiting, fn ($q) => $q
                ->where('status', Leave::STATUS_PENDING)
                ->whereIn('employee_id', $user->can('approve leaves')
                    ? array_merge($approvesFor, $this->employeesWithoutApprover())
                    : $approvesFor)
                ->where('employee_id', '!=', $user->id))
            ->when(! $awaiting && ! $seeAll, fn ($q) => $q->where(fn ($w) => $w
                ->where('employee_id', $user->id)
                ->orWhereIn('employee_id', $approvesFor)))
            ->when($seeAll && ! empty($filters['employee_id']), fn ($q) => $q->where('employee_id', $filters['employee_id']))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['leave_type_id'] ?? null, fn ($q, $id) => $q->where('leave_type_id', $id))
            ->when($filters['fiscal_year_id'] ?? null, fn ($q, $id) => $q->where('fiscal_year_id', $id))
            ->when(isset($filters['from']) || isset($filters['to']), fn ($q) => $q->overlapping(
                $filters['from'] ?? '0001-01-01', $filters['to'] ?? '9999-12-31',
            ))
            ->latest('start_date')
            ->latest('id')
            ->paginate($filters['per_page'] ?? 20);

        $page->getCollection()->transform(fn (Leave $leave) => $this->present($leave, $request));

        return response()->json($page);
    }

    public function show(Request $request, Leave $leave): JsonResponse
    {
        Gate::authorize('view', $leave);

        return response()->json($this->present($leave->load(['employee', 'leaveType', 'requestedBy', 'decidedBy']), $request));
    }

    public function store(StoreLeaveRequest $request): JsonResponse
    {
        $employee = Employee::find($request->employeeId());
        abort_if(! $employee, 422, 'No employee record exists for this user. Ask HR to add you as an employee.');

        $leave = $this->leaves->request($employee, $request->validated(), $request->user());

        return response()->json($this->present($leave->load(['employee', 'leaveType', 'requestedBy']), $request), 201);
    }

    /** Days the request would use, and which dates are skipped, before it is submitted. */
    public function preview(StoreLeaveRequest $request): JsonResponse
    {
        $employee = Employee::with('officeShift')->find($request->employeeId());
        abort_if(! $employee, 422, 'No employee record exists for this user. Ask HR to add you as an employee.');

        $result = $this->leaves->countDays(
            $employee,
            LeaveType::findOrFail($request->validated('leave_type_id')),
            CarbonImmutable::parse($request->validated('start_date'))->startOfDay(),
            CarbonImmutable::parse($request->validated('end_date'))->startOfDay(),
            $request->validated('half_day'),
        );

        return response()->json([
            'total_days' => $result['days'],
            'excluded' => collect($result['excluded'])->map(fn ($reason, $date) => ['date' => $date, 'reason' => $reason])->values(),
        ]);
    }

    public function approve(Request $request, Leave $leave): JsonResponse
    {
        Gate::authorize('approve', $leave);
        $data = $request->validate(['remarks' => ['nullable', 'string', 'max:255']]);

        $leave = $this->leaves->approve($leave, $request->user(), $data['remarks'] ?? null);

        return response()->json($this->present($leave->load(['employee', 'leaveType', 'decidedBy']), $request));
    }

    public function reject(RejectLeaveRequest $request, Leave $leave): JsonResponse
    {
        $leave = $this->leaves->reject($leave, $request->user(), $request->validated('remarks'));

        return response()->json($this->present($leave->load(['employee', 'leaveType', 'decidedBy']), $request));
    }

    public function cancel(Request $request, Leave $leave): JsonResponse
    {
        Gate::authorize('cancel', $leave);
        $data = $request->validate(['remarks' => ['nullable', 'string', 'max:255']]);

        $leave = $this->leaves->cancel($leave, $request->user(), $data['remarks'] ?? null);

        return response()->json($this->present($leave->load(['employee', 'leaveType', 'decidedBy']), $request));
    }

    /**
     * Allocated / used / pending / remaining days per leave type for one employee and fiscal year.
     * Defaults: the signed-in employee and the fiscal year containing today.
     */
    public function balances(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'fiscal_year_id' => ['nullable', 'integer', 'exists:fiscal_years,id'],
        ]);
        $user = $request->user();
        $employeeId = (int) ($data['employee_id'] ?? $user->id);

        abort_unless(
            $employeeId === (int) $user->id ? ($user->can('request leave') || $user->can('view leaves')) : $user->can('view leaves'),
            403,
        );

        $fiscalYear = isset($data['fiscal_year_id'])
            ? FiscalYear::findOrFail($data['fiscal_year_id'])
            : $this->currentFiscalYear();
        abort_if(! $fiscalYear, 422, 'No fiscal year is set up for today.');

        return response()->json([
            'employee_id' => $employeeId,
            'fiscal_year' => ['id' => $fiscalYear->id, 'name' => $fiscalYear->fiscal_year],
            'balances' => $this->leaves->summary($employeeId, $fiscalYear),
        ]);
    }

    /** Who will decide this employee's leave: their hierarchy approver, or null for HR. */
    public function approver(Employee $employee): JsonResponse
    {
        return response()->json(['approver' => $this->presentApprover($employee)]);
    }

    /** @return int[] employees with pending leave whom nobody in the hierarchy can approve */
    private function employeesWithoutApprover(): array
    {
        return Employee::query()
            ->with('branch')
            ->whereIn('id', Leave::query()->where('status', Leave::STATUS_PENDING)->select('employee_id'))
            ->get()
            ->filter(fn (Employee $employee) => $this->approvers->approverFor($employee) === null)
            ->pluck('id')
            ->all();
    }

    /** @return array{id:int, name:string, via:string}|null */
    private function presentApprover(Employee $employee): ?array
    {
        $resolved = $this->approvers->approverFor($employee);

        return $resolved ? [
            'id' => $resolved->employee->id,
            'name' => $resolved->employee->full_name,
            'via' => $resolved->via,
        ] : null;
    }

    private function currentFiscalYear(): ?FiscalYear
    {
        $today = CarbonImmutable::today();

        return FiscalYear::query()->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)->first()
            ?? FiscalYear::query()->where('is_default', true)->first();
    }

    private function present(Leave $leave, Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $leave->id,
            'employee_id' => $leave->employee_id,
            'employee_name' => $leave->employee?->full_name,
            'staff_id' => $leave->employee?->staff_id,
            'leave_type_id' => $leave->leave_type_id,
            'leave_type' => $leave->leaveType?->name,
            'fiscal_year_id' => $leave->fiscal_year_id,
            'start_date' => $leave->start_date->toDateString(),
            'end_date' => $leave->end_date->toDateString(),
            'half_day' => $leave->half_day,
            'total_days' => $leave->total_days,
            'leave_reason' => $leave->leave_reason,
            'remarks' => $leave->remarks,
            'status' => $leave->status,
            // Who decides it now (pending only); null = HR.
            'approver' => $leave->status === Leave::STATUS_PENDING && $leave->employee ? $this->presentApprover($leave->employee) : null,
            'requested_by' => $leave->requestedBy?->name,
            'decided_by' => $leave->decidedBy?->name,
            'decided_at' => $leave->decided_at?->toDateTimeString(),
            'created_at' => $leave->created_at?->toDateTimeString(),
            // What the signed-in user may do now, so the UI can show the right buttons.
            'can' => [
                'approve' => $leave->status === Leave::STATUS_PENDING && $user->can('approve', $leave) && (int) $leave->employee_id !== (int) $user->id,
                'reject' => $leave->status === Leave::STATUS_PENDING && $user->can('reject', $leave) && (int) $leave->employee_id !== (int) $user->id,
                'cancel' => in_array($leave->status, Leave::ACTIVE_STATUSES, true) && $user->can('cancel', $leave)
                    && ($leave->status !== Leave::STATUS_APPROVED || (int) $leave->employee_id !== (int) $user->id),
            ],
        ];
    }
}
