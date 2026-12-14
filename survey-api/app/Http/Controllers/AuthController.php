<?php

namespace App\Http\Controllers;

use App\Services\Hr\EmployeeSync;
use App\Mail\ClientNotificationMail;
use App\Mail\HeadOfficeDeputationMail;
use App\Models\Claim;
use App\Models\ClaimStatus;
use App\Models\Client;
use App\Models\ClientKycDetail;
use App\Models\LookupValue;
use App\Mail\SurveyorAppointmentMail;
use App\Models\Role;
use App\Models\User;
use App\Notifications\RegistrationApprovedNotification;
use App\Notifications\RegistrationApprovalRequestedNotification;
use App\Notifications\RegistrationEmailVerificationNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\TransientToken;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use App\Traits\GeneratesUploadTokens;


class AuthController extends Controller
{
    use GeneratesUploadTokens;

    private function isNative(Request $request): bool
    {
        return $request->header('X-Client-Platform') === 'native';
    }

    private function fillMissingAgencyIdentityFromKyc($users): void
    {
        $usersMissingIdentity = $users->filter(
            fn(User $user) => blank($user->nepali_name) || blank($user->honour)
        );

        if ($usersMissingIdentity->isEmpty()) {
            return;
        }

        $emails = $usersMissingIdentity->pluck('email')->filter()->unique()->values()->all();
        $phones = $usersMissingIdentity->pluck('phone')->filter()->unique()->values()->all();

        if (!$emails && !$phones) {
            return;
        }

        $kycDetails = ClientKycDetail::query()
            ->select('id', 'honour_id', 'name_np', 'email_id', 'phone_no', 'mobile_number', 'updated_at')
            ->with('honour:id,value_en')
            ->where(function ($query) use ($emails, $phones) {
                $query->whereIn('email_id', $emails)
                    ->orWhereIn('phone_no', $phones)
                    ->orWhereIn('mobile_number', $phones);
            })
            ->latest('updated_at')
            ->get();

        $normalizeEmail = static fn($value) => Str::lower(trim((string) $value));
        $normalizePhone = static fn($value) => preg_replace('/\D+/', '', (string) $value);
        $kycByEmail = [];
        $kycByPhone = [];

        foreach ($kycDetails as $kycDetail) {
            $email = $normalizeEmail($kycDetail->email_id);
            if ($email !== '' && !isset($kycByEmail[$email])) {
                $kycByEmail[$email] = $kycDetail;
            }

            foreach ([$kycDetail->mobile_number, $kycDetail->phone_no] as $phoneValue) {
                $phone = $normalizePhone($phoneValue);
                if ($phone !== '' && !isset($kycByPhone[$phone])) {
                    $kycByPhone[$phone] = $kycDetail;
                }
            }
        }

        foreach ($usersMissingIdentity as $user) {
            $kycDetail = $kycByEmail[$normalizeEmail($user->email)]
                ?? $kycByPhone[$normalizePhone($user->phone)]
                ?? null;

            if (!$kycDetail) {
                continue;
            }

            if (blank($user->nepali_name) && filled($kycDetail->name_np)) {
                $user->setAttribute('nepali_name', $kycDetail->name_np);
            }

            if (blank($user->honour) && filled($kycDetail->honour?->value_en)) {
                $user->setAttribute('honour', $kycDetail->honour->value_en);
            }
        }
    }

    private function fillAgencyHonourTranslations($users): void
    {
        $honours = $users->pluck('honour')->filter()->unique()->values()->all();
        if (!$honours) {
            return;
        }

        $lookupValues = LookupValue::query()
            ->select('value_en', 'value_np')
            ->whereHas('type', fn($query) => $query->where('code', 'honour'))
            ->where(function ($query) use ($honours) {
                $query->whereIn('value_en', $honours)
                    ->orWhereIn('value_np', $honours);
            })
            ->get();

        $translations = [];
        foreach ($lookupValues as $lookupValue) {
            $valueNp = trim((string) ($lookupValue->value_np ?: $lookupValue->value_en));
            foreach ([$lookupValue->value_en, $lookupValue->value_np] as $value) {
                $key = Str::lower(trim((string) $value));
                if ($key !== '') {
                    $translations[$key] = $valueNp;
                }
            }
        }

        foreach ($users as $user) {
            $key = Str::lower(trim((string) $user->honour));
            $user->setAttribute('honour_np', $translations[$key] ?? null);
        }
    }
    /** Roles the user may assign: the union over all of the user's roles. */
    private function allowedRoles(User $me): array
    {
        return Role::whereIn('name', $me->getRoleNames())
            ->with('assignableRoles')
            ->get()
            ->flatMap(fn (Role $role) => $role->assignableRoles->pluck('name'))
            ->unique()
            ->values()
            ->all();
    }

    private function authenticatedUserPayload(User $user): array
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('roles') && \Illuminate\Support\Facades\Schema::hasTable('model_has_roles')) {
            try {
                $user->load('roles.permissions');
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed loading roles/permissions', ['error' => $e->getMessage()]);
            }
        }

        if (($user->relationLoaded('roles') ? $user->roles->isEmpty() : true) && !empty($user->role)) {
            try {
                $role = \App\Models\Role::query()
                    ->where('name', $user->role)
                    ->with('permissions')
                    ->first();
                if ($role) {
                    $user->setRelation('roles', collect([$role]));
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed hydrating role permissions from users.role', ['error' => $e->getMessage()]);
            }
        }

        if ($user->logo) {
            $user->logo = \Illuminate\Support\Facades\Storage::disk('public')->url($user->logo);
        }

        $roles = [];
        if ($user->relationLoaded('roles') && $user->roles->isNotEmpty()) {
            $roles = $user->roles->map(function ($role) {
                return [
                    'id' => $role->id,
                    'name' => $role->name,
                    'permissions' => $role->permissions->pluck('name')->toArray(),
                ];
            })->toArray();
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'nepali_name' => $user->nepali_name,
            'honour' => $user->honour,
            'code' => $user->code,
            'email' => $user->email,
            'role' => $user->role,
            'role_names' => $roles ? array_column($roles, 'name') : [],
            'permissions' => $roles ? array_merge(...array_column($roles, 'permissions')) : [],
            'roles' => $roles,
            'logo' => $user->logo,
            'profile_photo_url' => $user->profile_photo_url,
            'digital_signature_url' => $user->digital_signature_url,
            'digital_stamp_url' => $user->digital_stamp_url,
            'email_verified_at' => $user->email_verified_at,
            'registration_status' => $user->registration_status,
            'approved_at' => $user->approved_at,
            'approved_by' => $user->approved_by,
            'company_name' => $user->company_name,
            'phone' => $user->phone,
            'branch_id' => $user->branch_id,
            'branch_type' => $user->branch?->type_of_branch,
            // Holds a hierarchy post or is someone's leave approver: shows the leave approvals menu.
            'is_leave_approver' => app(\App\Services\Hr\LeaveApproverResolver::class)->isLeaveApprover($user),
            'branch_code' => $user->branch_code,
            'location' => $user->location,
            'address' => $user->address,
            'designation' => $user->designation,
            'contact_person' => $user->contact_person,
            'license_no' => $user->license_no,
            'agent_registration_no' => $user->agent_registration_no,
            'agent_marketing_code' => $user->agent_marketing_code,
            'agency_profile' => $user->agency_profile,
            'technician_profile' => $user->technician_profile,
            'disabled' => (bool) $user->disabled,
        ];
    }
    public function user(Request $request)
    {
        return response()->json($this->authenticatedUserPayload($request->user()));
    }

    public function index(Request $request)
    {
        try {
            $me = $request->user();

            $query = User::query()
                ->with('roles')
                ->where('id', '!=', $me->id);

            // Filter by role/type
            if ($request->filled('type')) {
                $query->whereHas(
                    'roles',
                    fn($q) =>
                    $q->where('name', $request->type)
                );
            }

            if ($request->filled('search')) {
                $like = '%' . mb_strtolower(trim((string) $request->query('search'))) . '%';
                $query->where(function ($q) use ($like) {
                    $q->whereRaw('LOWER(name) like ?', [$like])
                        ->orWhereRaw('LOWER(code) like ?', [$like])
                        ->orWhereRaw('LOWER(email) like ?', [$like])
                        ->orWhereRaw('LOWER(phone) like ?', [$like]);
                });
            }

            if (!$me->hasAnyRole(['super_admin', 'admin'])) {
                $query->whereHas(
                    'roles',
                    fn($q) =>
                    $q->whereIn('name', $this->allowedRoles($me))
                )->where('created_by', $me->id);
            }

            $users = $query->latest()->when($request->filled('search'), fn($q) => $q->limit(20))->get();

            return response()->json([
                'success' => true,
                'message' => 'Users fetched successfully.',
                'data' => $users,
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch users.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function usersByRole(Request $request): JsonResponse
    {
        $data = $request->validate([
            'role' => ['required', 'string', 'max:255'],
            'search' => ['nullable', 'string', 'min:3', 'max:255'],
        ]);

        $roleNames = [$data['role']];
        if ($data['role'] === 'sub_dev_officer') {
            $roleNames[] = 'sub_development_officer';
        }

        $users = User::query()
            ->select(
                'id',
                'name',
                'nepali_name',
                'honour',
                'code',
                'email',
                'phone',
                'company_name',
                'contact_person',
                'branch_code',
                'location',
                'address',
                'designation',
                'license_no',
                'agent_registration_no',
                'agent_marketing_code',
                'vat_pan_no',
                'agency_profile',
                'technician_profile',
                'disabled',
            )
            ->with('roles:id,name')
            ->whereHas('roles', fn($q) => $q->whereIn('name', $roleNames))
            ->when(! $request->boolean('include_disabled'), fn ($q) => $q->where('disabled', false))
            ->when($data['search'] ?? null, function ($query, $search) {
                $like = '%' . mb_strtolower(trim($search)) . '%';
                $query->where(function ($q) use ($like) {
                    $q->whereRaw('LOWER(name) like ?', [$like])
                        ->orWhereRaw('LOWER(nepali_name) like ?', [$like])
                        ->orWhereRaw('LOWER(code) like ?', [$like]);
                });
            })
            ->orderBy('name')
            ->get();

        if ($data['role'] === 'agent') {
            $this->fillMissingAgencyIdentityFromKyc($users);
            $this->fillAgencyHonourTranslations($users);
        }

        if (!($data['search'] ?? null)) {
            // Append at top value="" and name "N/A"
            $users->prepend((object) ['id' => '', 'name' => 'N/A', 'roles' => []]);
        }

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }
    public function store(Request $request)
    {
        $me = $request->user();
        $allowed = $this->allowedRoles($me);
        $roleNames = array_unique(array_merge(Role::pluck('name')->toArray(), ['claim_team']));
        $canCreateAnyRole = $me->hasAnyRole(['super_admin', 'admin']);
        $data = $request->validate([
            'name'         => 'required|string|max:255',
            'nepali_name'  => 'nullable|string|max:255',
            'honour'       => 'nullable|string|max:50',
            'code'         => 'nullable|string|max:255',
            'email'        => 'required|email|unique:users',
            'role'         => ['nullable', 'string', 'in:' . implode(',', $roleNames)],
            'roles'        => ['required', 'array', 'min:1'],
            'roles.*'      => ['distinct', 'in:' . implode(',', $roleNames)],
            'password'     => 'required|min:8|confirmed',
            'phone' => 'nullable|string',
            'company_name' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'branch_code' => 'nullable|string|max:255',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'location' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:255',
            'license_no'      => 'nullable|string',
            'agent_registration_no' => 'nullable|string|max:255',
            'agent_marketing_code' => 'nullable|string|max:255',
            'vat_pan_no'          => 'nullable|string',
            'expertise'    => 'nullable|string',
            'class'        => 'nullable|string',
            'surveyor_type' => 'nullable|in:individual,firm',
            'registration_type' => 'nullable|in:vat,pan',
            'surveyor_station' => 'nullable|string|max:255',
            'education_degree' => 'nullable|string|max:255',
            'approval_limit' => 'nullable|numeric|min:0',
            'agency_profile' => 'nullable|array',
            'technician_profile' => 'nullable|array',
            'disabled' => 'sometimes|boolean',
        ]);

        $requestedRoles = $this->normalizeRequestedRoles($data);

        if (!$canCreateAnyRole) {
            foreach ($requestedRoles as $requestedRole) {
                if (!in_array($requestedRole, $allowed, true)) {
                    return response()->json(['message' => 'You are not allowed to create this role.'], 403);
                }
            }
        }

        $primaryRole = $requestedRoles[0];
        $data = Arr::except($data, ['roles', 'role']);
        $data['password']   = Hash::make($data['password']);
        $data['created_by'] = $me->id;
        $data['company_name'] = trim((string) ($data['company_name'] ?? '')) !== ''
            ? $data['company_name']
            : (
                ($primaryRole === 'surveyor' && (($data['registration_type'] ?? null) === 'firm'))
                ? $data['name']
                : config('app.name')
            );
        $user = User::create($data);
        $user->syncRoles(array_values(array_diff($requestedRoles, ['claim_team'])));
        app(EmployeeSync::class)->syncAfterRoleChange($user, hadRole: false);

        return response()->json(['user' => $this->authenticatedUserPayload($user->fresh())], 201);
    }

    public function update(Request $request, User $user)
    {
        $me = $request->user();
        $allowed = $this->allowedRoles($me);
        $roleNames = array_unique(array_merge(Role::pluck('name')->toArray(), ['claim_team']));

        // Prevent editing users outside your scope
        // Every role the target user has must be one you may assign.
        $targetRoles = $user->getRoleNames();
        if (($targetRoles->isEmpty() || $targetRoles->diff($allowed)->isNotEmpty()) && !$me->hasAnyRole(['super_admin', 'admin'])) {
            abort(403);
        }

        $data = $request->validate([
            'name'         => 'sometimes|string|max:255',
            'nepali_name'  => 'nullable|string|max:255',
            'honour'       => 'nullable|string|max:50',
            'code'         => 'nullable|string|max:255',
            'email'        => 'sometimes|email|unique:users,email,' . $user->id,
            // 'role'         => 'sometimes|nullable|in:' . implode(',', $roleNames),
            'roles'        => 'sometimes|array|min:1',
            'roles.*'      => 'distinct|in:' . implode(',', $roleNames),
            'update_password' => 'sometimes|boolean',
            'password'     => 'required_if:update_password,1|nullable|min:8|confirmed',
            'phone' => 'nullable|string',
            'company_name' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'branch_code' => 'nullable|string|max:255',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'location' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:255',
            'license_no'      => 'nullable|string',
            'agent_registration_no' => 'nullable|string|max:255',
            'agent_marketing_code' => 'nullable|string|max:255',
            'vat_pan_no'          => 'nullable|string',
            'expertise'    => 'nullable|string',
            'class'        => 'nullable|string',
            'surveyor_type' => 'nullable|in:individual,firm',
            'registration_type' => 'nullable|in:vat,pan',
            'surveyor_station' => 'nullable|string|max:255',
            'approval_limit' => 'nullable|numeric|min:0',
            'vat_pan_no' => 'nullable|string',
            'education_degree' => 'nullable|string|max:255',
            'agency_profile' => 'nullable|array',
            'technician_profile' => 'nullable|array',
            'disabled' => 'sometimes|boolean',
        ]);

        $requestedRoles = $this->normalizeRequestedRoles($data);

        if ($requestedRoles) {
            if (!$me->hasAnyRole(['super_admin', 'admin'])) {
                foreach ($requestedRoles as $requestedRole) {
                    if (!in_array($requestedRole, $allowed, true)) {
                        return response()->json(['message' => 'You are not allowed to assign this role.'], 403);
                    }
                }
            }
        } elseif ($request->filled('role')) {
            $requestedRoles = [$request->input('role')];
        }

        if (($data['update_password'] ?? false) && !empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        $data = Arr::except($data, ['roles', 'update_password']);
        // Map frontend 'vat' field to 'vat_pan_no'
        if ($request->has('vat')) {
            $data['vat_pan_no'] = $request->input('vat');
        }
        $data['company_name'] = trim((string) ($data['company_name'] ?? '')) !== ''
            ? $data['company_name']
            : ($data['name'] ?? $user->company_name);
        $user->update($data);
        if ($requestedRoles) {
            $employeeSync = app(EmployeeSync::class);
            $hadEmployeeRole = $employeeSync->hasEmployeeRole($user);
            $user->syncRoles(array_values(array_diff($requestedRoles, ['claim_team'])));
            $employeeSync->syncAfterRoleChange($user, $hadEmployeeRole);
        }

        return response()->json(['user' => $this->authenticatedUserPayload($user->fresh())]);
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->hasRole('super_admin')) abort(403);

        // Instead of deleting, just soft delete
        $user->delete(); // This now does soft delete

        return response()->json(['message' => 'User deactivated successfully.']);
    }
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if ($this->isNative($request)) {
            $user = User::where('email', $request->email)->first();

            if (!$user || !Hash::check($request->password, $user->password)) {
                \App\Models\LoginHistory::record('failed', $request, $user?->id, $request->email);
                return response()->json(['message' => 'Invalid credentials'], 401);
            }

            \App\Models\LoginHistory::record('login', $request, $user->id, $user->email);
            return response()->json([
                'user'  => $this->authenticatedUserPayload($user),
                'token' => $user->createToken('auth_token', ['*'], now()->addDay())->plainTextToken,
            ]);
        }

        if (!Auth::attempt($request->only('email', 'password'))) {
            \App\Models\LoginHistory::record('failed', $request, null, $request->email);
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        // Allow users who are pending email verification or pending approval to
        // log in so they can be redirected to the frontend registration status
        // page. The frontend will check `isRegistrationApproved` and show the
        // appropriate UI (eg. /registration-status).

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        \App\Models\LoginHistory::record('login', $request, $request->user()->id, $request->user()->email);

        return response()->json(['user' => $this->authenticatedUserPayload($request->user())]);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $status = Password::sendResetLink($request->only('email'));
        return $status === Password::RESET_LINK_SENT
            ? response()->json(['message' => __($status)])
            : response()->json(['message' => __($status)], 422);
    }

    public function resetPasswordLink(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password)])->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? response()->json(['message' => __($status)])
            : response()->json(['message' => __($status)], 422);
    }

    public function logout(Request $request)
    {
        if ($u = $request->user()) \App\Models\LoginHistory::record('logout', $request, $u->id, $u->email);
        $token = $request->user()?->currentAccessToken();

        if ($token && !$token instanceof TransientToken) {
            $token->delete();
        } else {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
        }

        return response()->json(['message' => 'Logged out']);
    }

    public function register(Request $request)
    {
        $roleNames = ['surveyor', 'branch_office', 'claim_team'];

        // If a soft-deleted user exists with the same email we will restore and update
        // that record instead of letting the unique validator block registration.
        $trashedUser = User::withTrashed()->where('email', $request->input('email'))->first();
        $isRestoring = $trashedUser?->trashed() ? true : false;

        $emailRule = $isRestoring && $trashedUser
            ? 'required|email|unique:users,email,' . $trashedUser->id
            : 'required|email|unique:users,email';

        $baseRules = [
            'role' => ['required', 'in:' . implode(',', $roleNames)],
            'name' => ['required', 'string', 'max:255'],
            'email' => $emailRule,
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', 'min:8'],
        ];

        $role = (string) $request->input('role');
        $roleRules = match ($role) {
            'branch_office' => [
                'branch_code' => ['required', 'string', 'max:255'],
                'location' => ['required', 'string', 'max:255'],
            ],
            'claim_team' => [
                'address' => ['required', 'string', 'max:255'],
                'designation' => ['required', 'string', 'max:255'],
            ],
            default => [
                'registration_type' => ['required', 'in:individual,firm'],
                'company_name' => ['required_if:registration_type,firm', 'nullable', 'string', 'max:255'],
                'contact_person' => ['required_if:registration_type,firm', 'nullable', 'string', 'max:255'],
                'surveyor_station' => ['required', 'string', 'max:255'],
                'district_id' => ['required', 'exists:districts,id'],
                'municipality_id' => ['required', 'exists:municipalities,id'],
                'ward_no' => ['required', 'string'],
                'street' => ['required', 'string'],
                'education_degree' => ['nullable', 'string', 'max:255'],
                'expertise' => ['nullable', 'array', 'min:1'],
                'expertise.*' => ['in:Automobile,Property,Marine,CAR,Engineering'],
            ],
        };

        $validated = $request->validate($baseRules + $roleRules);

        if ($role === 'surveyor' && ($validated['registration_type'] ?? null) === 'firm') {
            $validated['name'] = $validated['company_name'] ?? $validated['name'] ?? '';
        }

        if ($isRestoring && $trashedUser) {
            // Restore and update the soft-deleted user instead of creating a new one.
            $user = DB::transaction(function () use ($validated, $role, $trashedUser) {
                $trashedUser->restore();

                $trashedUser->fill([
                    ...$validated,
                    'role' => $role,
                    'company_name' => trim((string) ($validated['company_name'] ?? '')) !== ''
                        ? $validated['company_name']
                        : ((($role === 'surveyor' && (($validated['registration_type'] ?? null) === 'firm')))
                            ? $validated['name']
                            : config('app.name')),
                    'phone' => trim((string) ($validated['phone'] ?? '')) !== ''
                        ? $validated['phone']
                        : null,
                    'password' => Hash::make($validated['password']),
                    'registration_status' => 'pending_email_verification',
                    'email_verified_at' => null,
                    'approved_at' => null,
                    'approved_by' => null,
                ]);

                $trashedUser->save();

                if ($role !== 'claim_team') {
                    $trashedUser->syncRoles([Role::findOrCreate($role, 'sanctum')]);
                }

                return $trashedUser->fresh();
            });
        } else {
            $user = DB::transaction(function () use ($validated, $role) {
                $user = User::create([
                    ...$validated,
                    'role' => $role,
                    'company_name' => trim((string) ($validated['company_name'] ?? '')) !== ''
                        ? $validated['company_name']
                        : ((($role === 'surveyor' && (($validated['registration_type'] ?? null) === 'firm')))
                            ? $validated['name']
                            : config('app.name')),
                    'phone' => trim((string) ($validated['phone'] ?? '')) !== ''
                        ? $validated['phone']
                        : null,
                    'password' => Hash::make($validated['password']),
                    'registration_status' => 'pending_email_verification',
                    'email_verified_at' => null,
                    'approved_at' => null,
                    'approved_by' => null,
                ]);

                // Do not create or sync a Spatie role entry for claim_team users.
                // Claim team accounts are stored as user records but should not be added
                // to the roles table (they don't need role-based permissions).
                if ($role !== 'claim_team') {
                    $user->syncRoles([Role::findOrCreate($role, 'sanctum')]);
                }

                return $user;
            });
        }

        // Send email verification to the user
        $user->notify(new RegistrationEmailVerificationNotification($user));

        // Also notify super admins so they can approve this registration later.
        // Approval is still blocked until the user verifies their email (see approveRegistration()).
        $superAdmins = User::query()
            ->whereHas('roles', fn($q) => $q->whereIn('name', ['super_admin']))
            ->orWhereHas('roles', fn($query) => $query->where('name', 'super_admin'))
            ->get();

        foreach ($superAdmins as $superAdmin) {
            $superAdmin->notify(new RegistrationApprovalRequestedNotification($user));
        }

        if ($this->isNative($request)) {
            return response()->json([
                'user' => $user,
                'token' => $user->createToken('auth_token', ['*'], now()->addDay())->plainTextToken,
            ], 201);
        }

        Auth::login($user);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json(['user' => $this->authenticatedUserPayload($user->fresh())], 201);
    }

    public function resendVerificationEmail(Request $request)
    {
        $user = $request->user();

        if ($user->email_verified_at) {
            return response()->json(['message' => 'Email is already verified.'], 422);
        }

        $user->notify(new RegistrationEmailVerificationNotification($user));

        return response()->json(['message' => 'Verification email sent.']);
    }

    public function verifyRegistrationEmail(Request $request, int $id, string $hash)
    {
        $user = User::findOrFail($id);

        file_put_contents(
            storage_path('logs/verify-debug.log'),
            date('Y-m-d H:i:s')
                . ' | URL: ' . $request->fullUrl()
                . ' | APP_URL: ' . config('app.url')
                . ' | Host: ' . $request->getHost()
                . ' | Scheme: ' . $request->getScheme()
                . ' | Is Secure: ' . ($request->isSecure() ? 'YES' : 'NO')
                . ' | Header Host: ' . $request->headers->get('host')
                . ' | XFH: ' . $request->headers->get('x-forwarded-host')
                . ' | XFP: ' . $request->headers->get('x-forwarded-proto')
                . ' | SERVER_NAME: ' . ($_SERVER['SERVER_NAME'] ?? '')
                . ' | HTTP_HOST: ' . ($_SERVER['HTTP_HOST'] ?? '')
                . ' | APP_KEY: ' . config('app.key')
                . ' | Has Valid Sig: ' . ($request->hasValidSignature() ? 'YES' : 'NO') . "\n",
            FILE_APPEND
        );

        abort_unless(hash_equals(sha1($user->email), $hash), 403);
        abort_unless($request->hasValidSignature(), 403);

        if (!$user->email_verified_at) {
            $user->forceFill([
                'email_verified_at' => now(),
                'registration_status' => 'pending_approval',
            ])->save();

            $superAdmins = User::query()
                ->whereHas('roles', fn($q) => $q->whereIn('name', ['super_admin']))
                ->orWhereHas('roles', fn($query) => $query->where('name', 'super_admin'))
                ->get();

            foreach ($superAdmins as $superAdmin) {
                $superAdmin->notify(new RegistrationApprovalRequestedNotification($user));
            }
        }

        return redirect(rtrim(config('app.frontend_url'), '/') . '/login?verified=1');
    }

    public function approveRegistration(Request $request, User $user)
    {
        if (!$request->user()?->hasRole('super_admin')) {
            abort(403);
        }

        if (!$user->email_verified_at) {
            return response()->json(['message' => 'User must verify their email before approval.'], 422);
        }

        if ($user->registration_status === 'approved' && $user->approved_at) {
            return response()->json(['message' => 'User is already approved.']);
        }

        $user->forceFill([
            'registration_status' => 'approved',
            'approved_at' => now(),
            'approved_by' => $request->user()->id,
        ])->save();

        $user->notify(new RegistrationApprovedNotification($user));

        return response()->json([
            'message' => 'Registration approved successfully.',
            'user' => $this->authenticatedUserPayload($user->fresh()),
        ]);
    }

    public function getRoles()
    {
        return Role::orderBy('name')->get();
    }

    public function getPermissions()
    {
        $permissions = Permission::select('id', 'name')->where('guard_name', 'sanctum')->orderBy('id', 'asc')->get();
        $grouped = $permissions->groupBy(function ($permission) {
            return Str::after($permission->name, ' ');
        });
        return $grouped;
    }

    public function showRole(Role $role)
    {
        return response()->json($role->load('permissions'));
    }

    public function storeRole(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
        ]);

        $slug         = Str::slug($request->name, '_');
        $displayName  = Str::title($request->name);

        // check unique on slug not raw name
        if (Role::where('name', $slug)->exists()) {
            return response()->json(['message' => 'Role already exists.'], 422);
        }

        $role = Role::create([
            'name'         => $slug,
            'display_name' => $displayName,
            'description'  => $request->description,
        ]);

        return response()->json($role, 201);
    }

    public function updateRole(Request $request, Role $role)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'permissions' => 'nullable|array',
            'permissions.*' => 'distinct|exists:permissions,id',
        ]);

        $slug = Str::slug($data['name'], '_');
        $displayName = Str::title($data['name']);

        if (Role::where('name', $slug)->where('id', '!=', $role->id)->exists()) {
            return response()->json(['message' => 'Role already exists.'], 422);
        }

        // Users keep the role through the rename: assignments are stored by role id.
        DB::transaction(function () use ($role, $slug, $displayName, $data) {
            $role->update([
                'name' => $slug,
                'display_name' => $displayName,
                'description' => $data['description'] ?? null,
            ]);

            $permissionIds = $data['permissions'] ?? [];
            $role->syncPermissions($permissionIds);
        });

        return response()->json($role->fresh(['permissions']));
    }

    public function destroyRole(Role $role)
    {
        if (User::whereHas('roles', fn($q) => $q->where('name', $role->name))->exists()) {
            return response()->json([
                'message' => 'Role is assigned to users and cannot be deleted.'
            ], 422);
        }

        DB::transaction(function () use ($role) {
            $role->delete();
        });

        return response()->json(null, 204);
    }

    private function normalizeRequestedRoles(array $data): array
    {
        $roles = $data['roles'] ?? [];

        if (empty($roles) && !empty($data['role'])) {
            $roles = [$data['role']];
        }

        return array_values(array_unique(array_filter($roles)));
    }

    public function getSurveyors(Request $request): JsonResponse
    {
        try {
            $query = User::surveyors()
                ->select('id', 'name', 'phone', 'email', 'company_name', 'license_no', 'vat_pan_no', 'expertise', 'class', 'surveyor_type', 'registration_type', 'surveyor_station', 'contact_person', 'education_degree', 'approval_limit')
                ->withCount([
                    'surveyorClaims as active_claims_count' => function ($query) {
                        $query->whereDoesntHave('status', fn($q) => $q->where('report_submitted', 1));
                    }
                ]);

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('license_no', 'like', "%{$search}%")
                        ->orWhere('vat_pan_no', 'like', "%{$search}%")
                        ->orWhere('expertise', 'like', "%{$search}%");
                });
            }

            $perPage = $request->input('per_page', 20);
            $surveyors = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $surveyors->items(),
                'current_page' => $surveyors->currentPage(),
                'last_page' => $surveyors->lastPage(),
                'total' => $surveyors->total(),
                'per_page' => $surveyors->perPage(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch surveyors.'
            ], 500);
        }
    }

    public function getInhouseSurveyors(Request $request): JsonResponse
    {
        try {
            $query = User::inhousesurveyors()
                ->select('id', 'name', 'phone', 'email', 'company_name', 'license_no', 'vat_pan_no', 'expertise', 'class', 'surveyor_type', 'registration_type', 'surveyor_station', 'contact_person', 'education_degree', 'approval_limit')
                ->withCount([
                    'surveyorClaims as active_claims_count' => function ($query) {
                        $query->whereDoesntHave('status', fn($q) => $q->where('report_submitted', 1));
                    }
                ]);

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('license_no', 'like', "%{$search}%")
                        ->orWhere('vat_pan_no', 'like', "%{$search}%")
                        ->orWhere('expertise', 'like', "%{$search}%");
                });
            }

            $perPage = $request->input('per_page', 20);
            $surveyors = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $surveyors->items(),
                'current_page' => $surveyors->currentPage(),
                'last_page' => $surveyors->lastPage(),
                'total' => $surveyors->total(),
                'per_page' => $surveyors->perPage(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch surveyors.'
            ], 500);
        }
    }

    public function getAssignableUsers(): JsonResponse
    {
        try {
            $users = User::select('id', 'name')
                ->with('roles:id,name')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $users
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch users.',
                'error' => "something went wront" // Remove this in production
            ], 500);
        }
    }

    public function resetPassword(Request $request, $id)
    {
        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::findOrFail($id);
        $user->password = bcrypt($request->password);
        $user->save();

        return response()->json(['message' => 'Password reset successfully']);
    }

    public function assignSurveyor(Request $request)
    {
        $rules = [
            'claim_id' => 'required|exists:claims,id',
        ];

        if ($request->filled('assignments')) {
            $rules += [
                'assignments' => 'required|array|min:1',
                'assignments.*.surveyor_id' => 'required|exists:users,id',
                'assignments.*.deputation_date' => 'required|date',
                'assignments.*.deputation_time' => 'nullable|string',
            ];
        } else {
            $rules += [
                'surveyor_ids' => 'required|array|min:1',
                'surveyor_ids.*' => 'exists:users,id',
                'deputation_date' => 'required|date',
                'deputation_time' => 'nullable|string',
            ];
        }

        $request->validate($rules);

        $claim = DB::transaction(function () use ($request) {
            $claim = Claim::with('client')->findOrFail($request->claim_id);

            $assignments = $request->filled('assignments')
                ? collect($request->assignments)->values()
                : collect($request->surveyor_ids)->map(fn($id) => [
                    'surveyor_id' => $id,
                    'deputation_date' => $request->deputation_date,
                    'deputation_time' => $request->deputation_time,
                ]);
            $surveyors = User::whereIn('id', $assignments->pluck('surveyor_id'))->get()->keyBy('id');
            $first = $assignments->first();

            // Use pivot table for surveyor assignments. Keep deputation fields on claim.
            $claim->updateQuietly([
                'deputation_date' => $first['deputation_date'],
                'deputation_time' => $first['deputation_time'] ?? null,
            ]);

            $syncData = $assignments->mapWithKeys(function ($assignment) use ($surveyors) {
                $surveyor = $surveyors->get($assignment['surveyor_id']);
                return [
                    $assignment['surveyor_id'] => [
                        'role' => $surveyor?->role,
                        'deputation_date' => $assignment['deputation_date'],
                        'deputation_time' => $assignment['deputation_time'] ?? null,
                    ],
                ];
            })->toArray();

            $claim->surveyors()->sync($syncData);

            $client = $claim->client ?: Client::find($claim->client_id);

            if (!$client) {
                throw new \Exception('Client not found for this claim');
            }

            $client->surveyor()->associate($first['surveyor_id']);
            $client->save();

            DB::afterCommit(function () use ($surveyors, $assignments, $client, $claim) {

                $assignmentMap = $assignments->keyBy('surveyor_id');
                $deputedByUser = auth()->user();

                // Generate upload link
                $clientController = app(\App\Http\Controllers\ClientController::class);
                $token = $clientController->generateUploadToken($client->id);
                $uploadLink = url("/upload/{$client->id}/{$token}");
                foreach ($surveyors as $surveyor) {
                    $assignment = $assignmentMap->get($surveyor->id, []);

                    // TO SURVEYOR
                    Mail::to($surveyor->email)->queue(new SurveyorAppointmentMail(
                        $client->fresh(),
                        $claim->fresh(),
                        $surveyor,
                        $assignment,
                        $uploadLink,
                        $deputedByUser
                    ));

                    // Send database notification to surveyor
                    // Uses dispatchSync for immediate delivery without requiring a queue worker
                    // When Redis/Horizon is set up, change to ::dispatch() for async processing
                    try {
                        \App\Jobs\SendSurveyorAssignedNotification::dispatchSync(
                            $client->fresh(),
                            $claim->fresh(),
                            $surveyor
                        );
                    } catch (\Exception $e) {
                        \Log::warning('Surveyor notification dispatch failed: ' . $e->getMessage());
                    }

                    // TO CLIENT
                    Mail::to($client->email)->queue(new ClientNotificationMail(
                        $client->fresh(),
                        $claim->fresh(),
                        $surveyor,
                        $uploadLink
                    ));
                }

                // TO HEAD OFFICE - Add this
                $headOfficeEmail = \App\Models\SiteSetting::getValue('head_office_email') ?? config('app.head_office_email');

                Mail::to($headOfficeEmail)->queue(new HeadOfficeDeputationMail(
                    $claim->fresh(),
                    $surveyors->first(),
                    $deputedByUser
                ));
            });

            return $claim;
        });

        // Update claim_status table after successful transaction
        ClaimStatus::updateOrCreate(
            ['claim_id' => $claim->id],
            [
                'survey_deputation' => 1,
                'survey_deputation_at' => now(),
                'deputed_by' => auth()->id(),
            ]
        );

        return response()->json([
            'message' => 'Surveyor(s) assigned successfully',
            'claim'   => $claim->fresh(['client', 'surveyors']),
        ]);
    }

    public function previewSurveyorAppointmentPdf(Request $request)
    {
        $rules = ['claim_id' => 'required|exists:claims,id'];
        if ($request->filled('assignments')) {
            $rules += [
                'assignments' => 'required|array|min:1',
                'assignments.*.surveyor_id' => 'required|exists:users,id',
                'assignments.*.deputation_date' => 'required|date',
                'assignments.*.deputation_time' => 'nullable|string',
            ];
        } else {
            $rules += [
                'surveyor_ids' => 'required|array|min:1',
                'surveyor_ids.*' => 'exists:users,id',
            ];
        }

        $request->validate($rules);

        $claim = Claim::with(['client', 'policyDetail', 'incidentDetail'])->findOrFail($request->claim_id);
        $assignment = $request->filled('assignments')
            ? collect($request->assignments)->first()
            : [
                'surveyor_id' => $request->surveyor_ids[0],
                'deputation_date' => optional($claim->deputation_date)->toDateString(),
                'deputation_time' => $claim->deputation_time,
            ];
        $surveyor = User::findOrFail($assignment['surveyor_id']);
        $client = $claim->client ?: Client::findOrFail($claim->client_id);

        $pdf = SurveyorAppointmentMail::buildPdf(
            $client,
            $claim,
            $surveyor,
            $assignment,
            auth()->user()->company_name ?? config('app.name')
        );

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="surveyor-appointment-preview.pdf"',
        ]);
    }

    public function assignAccountant(Request $request)
    {
        $request->validate([
            'claim_id' => 'required|exists:claims,id',
            'accountant_id' => 'required|exists:users,id',
            'approval_date' => 'required|date',
        ]);

        $claim = Claim::find($request->claim_id);
        if (!$claim) {
            return response()->json(['message' => 'Claim not found'], 422);
        }

        $status = ClaimStatus::firstOrCreate(['claim_id' => $claim->id]);
        if (!$status->dv_signed_from_client || !$status->dv_signed_from_client_at) {
            return response()->json(['message' => 'Upload signed DV from client first'], 422);
        }

        ClaimStatus::updateOrCreate(
            ['claim_id' => $claim->id],
            [
                'forward_to_account' => 1,
                'forward_to_account_at' => $request->approval_date,
                'forwarded_to_account_by' => auth()->id(),
            ]
        );

        return response()->json(['message' => 'Accountant assigned successfully']);
    }
    public function updateClaim(Request $request, $id)
    {
        $claim = Claim::findOrFail($id);
        $claim->update($request->all());

        return response()->json(['message' => 'Claim updated successfully']);
    }

    public function logs(Request $request)
    {
        abort_if($request->user()->email !== 'superadmin@gmail.com', 403);

        $logFile = storage_path('logs/laravel-' . date('Y-m-d') . '.log');

        if (!file_exists($logFile)) {
            return response()->json(['message' => 'No logs found'], 404);
        }

        $logs = file_get_contents($logFile);

        return response()->json(['logs' => $logs]);
    }
}
