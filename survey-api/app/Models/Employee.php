<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * HR employee record. Shares its primary key with users (employees.id == users.id).
 */
class Employee extends Model
{
    use SoftDeletes;

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id', 'first_name', 'last_name', 'staff_id', 'email', 'contact_no',
        'date_of_birth', 'gender', 'marital_status',
        'branch_id', 'hr_department_id', 'designation_id', 'office_shift_id', 'employee_status_id', 'leave_approver_id',
        'joining_date', 'exit_date',
        'province_id', 'district_id', 'local_level_id', 'ward_no', 'tole', 'house_no',
        'latitude', 'longitude', 'location_name', 'cv',
        'basic_salary', 'payslip_type', 'attendance_type', 'pension_type', 'pension_amount',
        'total_leave', 'remaining_leave', 'is_active',
        'skype_id', 'facebook_id', 'twitter_id', 'linkedin_id', 'whatsapp_id',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'joining_date' => 'date',
        'exit_date' => 'date',
        'basic_salary' => 'decimal:2',
        'pension_amount' => 'decimal:2',
        'is_active' => 'boolean',
        'province_id' => 'integer',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function localLevel(): BelongsTo
    {
        return $this->belongsTo(Municipality::class, 'local_level_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrDepartment::class, 'hr_department_id');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function officeShift(): BelongsTo
    {
        return $this->belongsTo(OfficeShift::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(EmployeeStatus::class, 'employee_status_id');
    }

    /** Hierarchy posts this employee holds (Branch Incharge of X, ...). */
    public function hierarchyAssignments(): HasMany
    {
        return $this->hasMany(HierarchyAssignment::class);
    }

    /** Per-employee leave approver override (employees.id == users.id). */
    public function leaveApprover(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'leave_approver_id');
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class);
    }

    /** Clock-in/out sessions, most recent first. */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class)->latest('attendance_date')->latest('clock_in');
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(EmployeeLeaveBalance::class);
    }

    /** Promotions, most recent first. */
    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class)->latest('promotion_date')->latest('id');
    }

    public function awards(): HasMany
    {
        return $this->hasMany(Award::class)->latest('award_date')->latest('id');
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(Transfer::class)->latest('transfer_date')->latest('id');
    }

    public function resignations(): HasMany
    {
        return $this->hasMany(Resignation::class)->latest('resignation_date')->latest('id');
    }

    /** Complaints this employee filed. */
    public function complaintsFiled(): HasMany
    {
        return $this->hasMany(Complaint::class, 'complaint_from')->latest('complaint_date')->latest('id');
    }

    /** Complaints filed against this employee. */
    public function complaintsReceived(): HasMany
    {
        return $this->hasMany(Complaint::class, 'complaint_against')->latest('complaint_date')->latest('id');
    }

    public function warnings(): HasMany
    {
        return $this->hasMany(Warning::class)->latest('warning_date')->latest('id');
    }

    public function terminations(): HasMany
    {
        return $this->hasMany(Termination::class)->latest('termination_date')->latest('id');
    }

    public function travels(): HasMany
    {
        return $this->hasMany(Travel::class)->latest('start_date')->latest('id');
    }

    public function vehicleLogs(): HasMany
    {
        return $this->hasMany(VehicleLog::class)->latest('log_date')->latest('id');
    }

    public function trainings(): BelongsToMany
    {
        return $this->belongsToMany(Training::class)->latest('start_date')->latest('trainings.id');
    }

    /** Emergency contacts, primary first. */
    public function contacts(): HasMany
    {
        return $this->hasMany(EmployeeContact::class)->orderByDesc('is_primary')->orderBy('id');
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(EmployeeQualification::class)->latest('from_date')->latest('id');
    }

    public function workExperiences(): HasMany
    {
        return $this->hasMany(EmployeeWorkExperience::class)->latest('from_date')->latest('id');
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
