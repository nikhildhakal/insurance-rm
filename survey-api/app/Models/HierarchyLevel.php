<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A rank in the employee hierarchy (CEO, DCEO, Department/Province/Branch Incharge, Staff).
 * Rank 1 is the top. The scope is the kind of area its incharges cover.
 */
class HierarchyLevel extends Model
{
    public const SCOPE_COMPANY = 'company';

    public const SCOPE_DEPARTMENT = 'department';

    public const SCOPE_PROVINCE = 'province';

    public const SCOPE_BRANCH = 'branch';

    /** Not assignable: the default level of everyone without a post. */
    public const SCOPE_NONE = 'none';

    public const SCOPES = [self::SCOPE_COMPANY, self::SCOPE_DEPARTMENT, self::SCOPE_PROVINCE, self::SCOPE_BRANCH, self::SCOPE_NONE];

    protected $fillable = ['name', 'rank', 'scope', 'is_active'];

    protected $casts = ['rank' => 'integer', 'is_active' => 'boolean'];

    public function assignments(): HasMany
    {
        return $this->hasMany(HierarchyAssignment::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
