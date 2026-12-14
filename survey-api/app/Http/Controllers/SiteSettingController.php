<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SiteSettingController extends Controller
{
    private const PUBLIC_KEYS = [
        'site_title',
        'site_logo',
        'site_favicon',
        'login_page_image',
        'register_page_image',
        'forgot_password_page_image',
        'reset_password_page_image',
        'company_code',
        'company_name',
        'company_name_nepali',
        'company_address',
        'company_address_nepali',
        'company_phone',
        'company_fax',
        'company_email',
        'company_website',
        'company_vat_no',
        'company_pan_no',
        'english_date_format',
        'nepali_date_format',
        'default_stamp_duty',
        'schedule_language_by_department',
    ];

    private const SECTIONS = ['site', 'company'];

    public function index(Request $request): JsonResponse
    {
        $section = $this->validatedSection($request);

        $settings = Cache::remember(
            $this->cacheKey('index.'.($section ?? 'all').'.'.$request->string('type')),
            3600,
            fn () => $this->settingsQuery($section)
                ->when($request->filled('type'), fn (Builder $query) => $query->where('type', $request->string('type')))
                ->get()
                ->toArray()
        );

        return response()->json(['data' => $settings]);
    }

    public function publicShow(string $key): JsonResponse
    {
        abort_unless(in_array($key, self::PUBLIC_KEYS, true), 404);

        $setting = SiteSetting::query()->where('key', $key)->first();
        abort_unless($setting, 404);

        return response()->json(['data' => $setting]);
    }

    public function publicIndex(): JsonResponse
    {
        $settings = Cache::remember($this->cacheKey('public'), 3600, fn () => SiteSetting::query()
            ->whereIn('key', self::PUBLIC_KEYS)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->toArray());

        return response()->json(['data' => $settings]);
    }

    public function update(Request $request): JsonResponse
    {
        $section = $this->validatedSection($request);
        $settings = $request->input('settings');

        if (! is_array($settings) || $settings === []) {
            throw ValidationException::withMessages([
                'settings' => 'The settings payload must be a non-empty array.',
            ]);
        }

        foreach ($settings as $key => $settingData) {
            if (! is_array($settingData)) {
                throw ValidationException::withMessages([
                    "settings.$key" => 'Each setting must be an object.',
                ]);
            }

            $settingKey = (string) ($settingData['key'] ?? $key);
            $setting = SiteSetting::query()
                ->where('key', $settingKey)
                ->when($section, fn (Builder $query) => $query->where('section', $section))
                ->first();

            if (! $setting) {
                throw ValidationException::withMessages([
                    "settings.$settingKey.key" => 'The setting does not exist in the requested section.',
                ]);
            }

            $this->updateValue($request, $setting, $settingData);
        }

        Cache::forever('site_settings.v', (int) Cache::get('site_settings.v', 1) + 1);

        return response()->json([
            'message' => 'Site settings updated successfully.',
            'data' => $this->settingsQuery($section)->get(),
        ]);
    }

    private function updateValue(Request $request, SiteSetting $setting, array $settingData): void
    {
        $payload = [
            'value_text' => null,
            'value_number' => null,
            'value_boolean' => null,
            'value_photo' => null,
            'value_fiscal_year' => null,
        ];

        if ($setting->type === 'text') {
            $payload['value_text'] = $settingData['value_text'] ?? $settingData['value'] ?? null;
        } elseif ($setting->type === 'date_format') {
            $dateFormat = strtoupper(trim((string) ($settingData['value_text'] ?? $settingData['value'] ?? '')));

            if (! $this->isValidDateFormat($dateFormat)) {
                throw ValidationException::withMessages([
                    "settings.{$setting->key}.value_text" => 'Date format must contain YYYY, MM, and DD exactly once, separated by / or -.',
                ]);
            }

            $payload['value_text'] = $dateFormat;
        } elseif ($setting->type === 'schedule_language') {
            $payload['value_text'] = $this->scheduleLanguageValue($setting, $settingData['value_text'] ?? $settingData['value'] ?? null);
        } elseif (in_array($setting->type, ['number', 'percentage'], true)) {
            $numberValue = $settingData['value_number'] ?? $settingData['value'] ?? null;

            if ($numberValue !== null && $numberValue !== '' && ! is_numeric($numberValue)) {
                throw ValidationException::withMessages([
                    "settings.{$setting->key}.value_number" => 'The setting value must be a number.',
                ]);
            }

            if ($setting->type === 'percentage' && $numberValue !== null && $numberValue !== '' && ((float) $numberValue < 0 || (float) $numberValue > 100)) {
                throw ValidationException::withMessages([
                    "settings.{$setting->key}.value_number" => 'The percentage must be between 0 and 100.',
                ]);
            }

            $payload['value_number'] = $numberValue === '' ? null : $numberValue;
        } elseif ($setting->type === 'boolean') {
            $booleanValue = $settingData['value_boolean'] ?? $settingData['value'] ?? false;
            $payload['value_boolean'] = filter_var($booleanValue, FILTER_VALIDATE_BOOLEAN);
        } elseif ($setting->type === 'photo') {
            $file = $request->file("settings.{$setting->key}.file");
            $payload['value_photo'] = $file
                ? $file->storePublicly('site-settings', 'public')
                : ($settingData['value_photo'] ?? $settingData['value'] ?? $setting->value_photo);
        } elseif ($setting->type === 'fiscal_year') {
            $fiscalValue = $settingData['value_fiscal_year'] ?? $settingData['value'] ?? null;

            if ($fiscalValue !== null && $fiscalValue !== '') {
                if (! preg_match('/^\d{4}\/\d{4}$/', (string) $fiscalValue)) {
                    throw ValidationException::withMessages([
                        "settings.{$setting->key}.value_fiscal_year" => 'Fiscal year must be in the format YYYY/YYYY (e.g. 2025/2026).',
                    ]);
                }

                [$startYear, $endYear] = explode('/', (string) $fiscalValue);
                if ((int) $endYear !== (int) $startYear + 1) {
                    throw ValidationException::withMessages([
                        "settings.{$setting->key}.value_fiscal_year" => 'Fiscal year end must be exactly one year after the start.',
                    ]);
                }
            }

            $payload['value_fiscal_year'] = $fiscalValue === '' ? null : $fiscalValue;
        } else {
            throw ValidationException::withMessages([
                "settings.{$setting->key}.type" => 'The stored setting type is not supported.',
            ]);
        }

        $setting->update($payload);
    }

    /**
     * Default schedule language per department, stored as JSON {"<department id>": "en"|"ne"}.
     */
    private function scheduleLanguageValue(SiteSetting $setting, mixed $value): string
    {
        $languages = is_array($value) ? $value : json_decode((string) ($value ?? '{}'), true);

        if (! is_array($languages)) {
            throw ValidationException::withMessages([
                "settings.{$setting->key}.value_text" => 'Schedule languages must be a list of departments and languages.',
            ]);
        }

        $clean = [];
        foreach ($languages as $departmentId => $language) {
            if (! ctype_digit((string) $departmentId) || ! in_array($language, ['en', 'ne'], true)) {
                throw ValidationException::withMessages([
                    "settings.{$setting->key}.value_text" => 'Each department must be set to English or Nepali.',
                ]);
            }
            $clean[(string) $departmentId] = $language;
        }

        return json_encode((object) $clean);
    }

    private function cacheKey(string $suffix): string
    {
        return 'site_settings.'.Cache::get('site_settings.v', 1).'.'.$suffix;
    }

    private function settingsQuery(?string $section): Builder
    {
        return SiteSetting::query()
            ->when($section, fn (Builder $query) => $query->where('section', $section))
            ->orderBy('display_order')
            ->orderBy('id');
    }

    private function validatedSection(Request $request): ?string
    {
        $validated = $request->validate([
            'section' => ['nullable', 'string', Rule::in(self::SECTIONS)],
        ]);

        return $validated['section'] ?? null;
    }

    private function isValidDateFormat(string $format): bool
    {
        if (! preg_match('/^(YYYY|MM|DD)([\/-])(YYYY|MM|DD)([\/-])(YYYY|MM|DD)$/', $format, $matches)) {
            return false;
        }

        $tokens = [$matches[1], $matches[3], $matches[5]];
        sort($tokens);

        return $tokens === ['DD', 'MM', 'YYYY'];
    }
}
