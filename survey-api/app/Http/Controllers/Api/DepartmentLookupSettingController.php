<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\DepartmentLookupSetting;
use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DepartmentLookupSettingController extends Controller
{
    private const GENERAL_SETTING_KEYS = [
        'default_stamp_duty',
        'direct_discount',
    ];

    public function generalSettings()
    {
        return $this->generalSettingsQuery()->get();
    }

    public function updateGeneralSetting(Request $request, string $key)
    {
        abort_unless(in_array($key, self::GENERAL_SETTING_KEYS, true), 404);

        $setting = SiteSetting::query()
            ->where('section', 'company')
            ->where('key', $key)
            ->firstOrFail();

        $rules = ['required', 'numeric', 'min:0', 'decimal:0,6'];
        if ($setting->type === 'percentage') {
            $rules[] = 'max:100';
        } else {
            $rules[] = 'max:99999999999999.999999';
        }

        $data = $request->validate(['value' => $rules]);
        $setting->update(['value_number' => $data['value']]);

        return $this->generalSettingsQuery()->where('key', $key)->firstOrFail();
    }

    public function options()
    {
        return Department::query()
            ->where('is_enabled', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function index(Request $request)
    {
        $data = $request->validate([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
        ]);

        return DepartmentLookupSetting::query()
            ->with('updatedBy:id,name')
            ->where('department_id', $data['department_id'])
            ->orderBy('key')
            ->get();
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['updated_by'] = $request->user()?->id;

        $setting = DepartmentLookupSetting::create($data);

        return response()->json($setting->load('updatedBy:id,name'), 201);
    }

    public function update(Request $request, DepartmentLookupSetting $departmentLookupSetting)
    {
        $data = $this->validated($request, $departmentLookupSetting);
        $data['updated_by'] = $request->user()?->id;
        $departmentLookupSetting->update($data);

        return $departmentLookupSetting->fresh()->load('updatedBy:id,name');
    }

    public function destroy(DepartmentLookupSetting $departmentLookupSetting)
    {
        $departmentLookupSetting->delete();

        return response()->json(null, 204);
    }

    private function validated(Request $request, ?DepartmentLookupSetting $setting = null): array
    {
        $rules = [
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'label' => ['required', 'string', 'max:100'],
            'value' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999999999.999999',
                'decimal:0,6',
            ],
        ];

        if ($setting === null) {
            $request->merge(['key' => $this->keyFromLabel($request->input('label'))]);
            $rules['key'] = [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z][a-z0-9_]*$/',
                Rule::unique('department_lookup_settings', 'key')
                    ->where(fn ($query) => $query->where('department_id', $request->integer('department_id'))),
            ];
        }

        return $request->validate($rules, [
            'key.required' => 'The label must contain at least one letter.',
            'key.regex' => 'The generated key must start with a letter. Please change the label.',
            'key.unique' => 'A setting with the same generated key already exists for this department.',
        ]);
    }

    private function keyFromLabel(mixed $label): string
    {
        return Str::of((string) $label)
            ->trim()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_')
            ->toString();
    }

    private function generalSettingsQuery(): Builder
    {
        return SiteSetting::query()
            ->where('section', 'company')
            ->whereIn('key', self::GENERAL_SETTING_KEYS)
            ->orderBy('display_order')
            ->orderBy('id')
            ->select([
                'id',
                'key',
                'name',
                'type',
                'value_number',
                'display_order',
            ]);
    }
}
