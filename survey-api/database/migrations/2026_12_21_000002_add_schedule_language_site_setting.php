<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const KEY = 'schedule_language_by_department';

    /**
     * Default schedule / warranties language per department ({"<department id>": "en"|"ne"}),
     * edited on Company Settings. Seeded with the previous fixed rule: marine and aviation
     * in English, every other department in Nepali.
     */
    public function up(): void
    {
        if (DB::table('site_settings')->where('key', self::KEY)->exists()) {
            return;
        }

        $languages = DB::table('departments')->orderBy('id')->get(['id', 'name'])
            ->mapWithKeys(fn ($department) => [
                (string) $department->id => preg_match('/marine|aviation/i', (string) $department->name) ? 'en' : 'ne',
            ]);

        DB::table('site_settings')->insert([
            'key' => self::KEY,
            'name' => 'Default Schedule Language',
            'type' => 'schedule_language',
            'section' => 'company',
            'display_order' => 245,
            'value_text' => json_encode((object) $languages->all()),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cache::forever('site_settings.v', (int) Cache::get('site_settings.v', 1) + 1);
    }

    public function down(): void
    {
        DB::table('site_settings')->where('key', self::KEY)->delete();
        Cache::forever('site_settings.v', (int) Cache::get('site_settings.v', 1) + 1);
    }
};
