<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Employee management. An employee shares its id with a survey user
 * (employees.id == users.id): creating one either makes a new login user or
 * links an existing user who has no employee record yet.
 */
class EmployeeController extends Controller
{
    public const GENDERS = ['Male', 'Female', 'Other'];

    public const MARITAL_STATUSES = ['Single', 'Married', 'Divorced', 'Widowed'];

    public const PAYSLIP_TYPES = ['Monthly', 'Hourly'];

    /** Same fixed list as the frontend AddressFields component. */
    public const PROVINCES = [
        1 => 'Koshi', 2 => 'Madhesh', 3 => 'Bagmati', 4 => 'Gandaki',
        5 => 'Lumbini', 6 => 'Karnali', 7 => 'Sudurpashchim',
    ];

    private const SORTABLE = ['staff_id', 'first_name', 'joining_date', 'exit_date', 'created_at'];

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $sortBy = in_array($request->query('sort_by'), self::SORTABLE, true) ? $request->query('sort_by') : 'first_name';
        $direction = $request->query('sort_direction') === 'desc' ? 'desc' : 'asc';

        $page = Employee::query()
            ->with(['department:id,name', 'designation:id,name', 'branch:id,branch_name_english', 'status:id,title'])
            // Every word must match some field, so "ram shrestha" finds Ram Shrestha.
            ->when($search !== '', function ($query) use ($search) {
                foreach (preg_split('/\s+/', $search) as $word) {
                    $like = '%'.$word.'%';
                    $query->where(fn ($q) => $q
                        ->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('staff_id', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('contact_no', 'like', $like));
                }
            })
            ->when($request->filled('hr_department_id'), fn ($q) => $q->where('hr_department_id', $request->integer('hr_department_id')))
            ->when($request->filled('designation_id'), fn ($q) => $q->where('designation_id', $request->integer('designation_id')))
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('employee_status_id'), fn ($q) => $q->where('employee_status_id', $request->integer('employee_status_id')))
            ->when($request->filled('office_shift_id'), fn ($q) => $q->where('office_shift_id', $request->integer('office_shift_id')))
            ->when($request->filled('gender'), fn ($q) => $q->where('gender', $request->query('gender')))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->orderBy($sortBy, $direction)
            ->orderBy('id')
            ->paginate(min(100, max(1, (int) $request->query('per_page', 20))));

        $page->getCollection()->transform(fn (Employee $e) => [
            'id' => $e->id,
            'staff_id' => $e->staff_id,
            'name' => $e->full_name,
            'email' => $e->email,
            'contact_no' => $e->contact_no,
            'department' => $e->department?->name,
            'designation' => $e->designation?->name,
            'branch' => $e->branch?->branch_name_english,
            'status' => $e->status?->title,
            'joining_date' => $e->joining_date?->toDateString(),
            'exit_date' => $e->exit_date?->toDateString(),
            'is_active' => $e->is_active,
        ]);

        return response()->json($page);
    }

    public function show(Employee $employee): JsonResponse
    {
        return response()->json($this->present($employee));
    }

    public function store(Request $request): JsonResponse
    {
        $linkExisting = $request->filled('user_id');

        $data = $request->validate(array_merge($this->employeeRules(), $linkExisting
            ? ['user_id' => [
                'required', 'integer',
                Rule::exists('users', 'id')->whereNull('deleted_at'),
                Rule::unique('employees', 'id'),
            ]]
            : [
                'account_email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')],
                'password' => ['nullable', 'string', 'min:8'],
            ]), [
                'user_id.unique' => 'This user already has an employee record.',
            ]);

        $employee = DB::transaction(function () use ($data, $linkExisting) {
            $user = $linkExisting
                ? User::findOrFail($data['user_id'])
                : User::create([
                    'name' => $this->fullName($data),
                    'email' => $data['account_email'],
                    // No password given: random, so the account cannot sign in until one is set.
                    'password' => $data['password'] ?? Str::random(40),
                    'registration_status' => 'approved',
                    'approved_at' => now(),
                ]);

            $user->assignRole(Role::findByName('employee', 'sanctum'));

            return Employee::create(['id' => $user->id] + $this->employeeFields($data));
        });

        return response()->json($this->present($employee->fresh()), 201);
    }

    public function update(Request $request, Employee $employee): JsonResponse
    {
        $user = $employee->user;

        $data = $request->validate(array_merge($this->employeeRules($employee->id), [
            'account_email' => ['sometimes', 'required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($employee->id)],
            'password' => ['nullable', 'string', 'min:8'],
        ]));

        DB::transaction(function () use ($employee, $user, $data) {
            $employee->update($this->employeeFields($data));

            if ($user) {
                $user->name = $this->fullName($data);
                if (isset($data['account_email'])) {
                    $user->email = $data['account_email'];
                }
                if (! empty($data['password'])) {
                    $user->password = $data['password'];
                }
                $user->save();
            }
        });

        return response()->json($this->present($employee->fresh()));
    }

    /** Sets or replaces the employee's profile photo (stored on their login user). */
    public function photo(Request $request, Employee $employee): JsonResponse
    {
        $request->validate(['photo' => ['required', 'image', 'max:2048']]);
        $user = $employee->user()->firstOrFail();

        $old = $user->profile_photo;
        $user->profile_photo = FileUploadService::uploadDocument($request->file('photo'), $user->id, 'profile_photo');
        $user->save();
        if ($old) {
            FileUploadService::deleteDocument($old);
        }

        return response()->json($this->present($employee->fresh()));
    }

    /** Survey users without an employee record, for linking on create. */
    public function availableUsers(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $users = User::query()
            ->setEagerLoads([])
            ->whereNotIn('id', Employee::withTrashed()->select('id'))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('name')
            ->limit(200)
            ->get(['id', 'name', 'email']);

        return response()->json($users);
    }

    public function options(): JsonResponse
    {
        return response()->json([
            'genders' => self::GENDERS,
            'marital_statuses' => self::MARITAL_STATUSES,
            'payslip_types' => self::PAYSLIP_TYPES,
        ]);
    }

    private function employeeRules(?int $id = null): array
    {
        return [
            'first_name' => ['required', 'string', 'max:191'],
            'last_name' => ['nullable', 'string', 'max:191'],
            'staff_id' => ['nullable', 'string', 'max:191', Rule::unique('employees', 'staff_id')->ignore($id)],
            'email' => ['nullable', 'email', 'max:191'],
            'contact_no' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(self::GENDERS)],
            'marital_status' => ['nullable', Rule::in(self::MARITAL_STATUSES)],

            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'hr_department_id' => ['nullable', 'integer', 'exists:hr_departments,id'],
            'designation_id' => ['nullable', 'integer', 'exists:designations,id'],
            'office_shift_id' => ['nullable', 'integer', 'exists:office_shifts,id'],
            'employee_status_id' => ['nullable', 'integer', 'exists:employee_statuses,id'],
            // Per-employee leave approver override; never the employee themselves.
            'leave_approver_id' => array_filter([
                'nullable', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at'),
                $id ? Rule::notIn([$id]) : null,
            ]),
            'joining_date' => ['nullable', 'date'],
            'exit_date' => ['nullable', 'date', 'after_or_equal:joining_date'],
            'is_active' => ['boolean'],

            'province_id' => ['nullable', 'integer', Rule::in(array_keys(self::PROVINCES))],
            'district_id' => ['nullable', 'integer', 'exists:districts,id'],
            'local_level_id' => [
                'nullable', 'integer',
                Rule::exists('municipalities', 'id')
                    ->when(request()->filled('district_id'), fn ($rule) => $rule->where('district_id', request('district_id'))),
            ],
            'ward_no' => ['nullable', 'string', 'max:20'],
            'tole' => ['nullable', 'string', 'max:191'],
            'house_no' => ['nullable', 'string', 'max:50'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'location_name' => ['nullable', 'string', 'max:191'],

            'basic_salary' => ['nullable', 'numeric', 'min:0'],
            'payslip_type' => ['nullable', Rule::in(self::PAYSLIP_TYPES)],
            'attendance_type' => ['nullable', 'string', 'max:50'],
            'pension_type' => ['nullable', 'string', 'max:50'],
            'pension_amount' => ['nullable', 'numeric', 'min:0'],
            'total_leave' => ['nullable', 'integer', 'min:0'],
            'remaining_leave' => ['nullable', 'integer', 'min:0'],

            'skype_id' => ['nullable', 'string', 'max:64'],
            'facebook_id' => ['nullable', 'string', 'max:64'],
            'twitter_id' => ['nullable', 'string', 'max:64'],
            'linkedin_id' => ['nullable', 'string', 'max:64'],
            'whatsapp_id' => ['nullable', 'string', 'max:64'],
        ];
    }

    private function employeeFields(array $data): array
    {
        $fields = collect($data)->only(array_keys($this->employeeRules()))->all();

        // Numeric columns are NOT NULL with defaults; treat empty as zero.
        foreach (['basic_salary', 'pension_amount', 'total_leave', 'remaining_leave'] as $key) {
            if (array_key_exists($key, $fields) && $fields[$key] === null) {
                $fields[$key] = 0;
            }
        }

        return $fields;
    }

    private function fullName(array $data): string
    {
        return trim(($data['first_name'] ?? '').' '.($data['last_name'] ?? ''));
    }

    private function present(Employee $employee): array
    {
        $employee->loadMissing([
            'user', 'department:id,name', 'designation:id,name', 'branch:id,branch_name_english',
            'district:id,name', 'localLevel:id,name', 'status:id,title', 'officeShift:id,shift_name',
            'leaveApprover:id,first_name,last_name',
        ]);

        // Expose only the account summary below, not the whole user record.
        return array_merge(collect($employee->toArray())->except(['user', 'leave_approver'])->all(), [
            'date_of_birth' => $employee->date_of_birth?->toDateString(),
            'joining_date' => $employee->joining_date?->toDateString(),
            'exit_date' => $employee->exit_date?->toDateString(),
            'full_name' => $employee->full_name,
            // Names alongside the ids, as AddressFields keeps them (used for the map search).
            'province_name' => self::PROVINCES[$employee->province_id] ?? null,
            'district_name' => $employee->district?->name,
            'local_level_name' => $employee->localLevel?->name,
            'leave_approver_name' => $employee->leaveApprover?->full_name,
            'account' => $employee->user ? [
                'id' => $employee->user->id,
                'name' => $employee->user->name,
                'email' => $employee->user->email,
                'disabled' => (bool) $employee->user->disabled,
                'roles' => $employee->user->getRoleNames()->values(),
            ] : null,
            'photo_url' => $employee->user?->profile_photo_url,
        ]);
    }
}
