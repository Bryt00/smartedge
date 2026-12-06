<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $table = 'system_settings';

    protected $fillable = [
        'key',
        'group',
        'label',
        'value',
        'type',
        'description',
        'is_public',
        'updated_by',
    ];

    protected $casts = [
        'is_public' => 'boolean',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Parse and cast stored value according to setting type.
     */
    public function getParsedValue(): mixed
    {
        if ($this->value === null) {
            return null;
        }

        return match ($this->type) {
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'number' => is_numeric($this->value) ? (str_contains((string) $this->value, '.') ? (float) $this->value : (int) $this->value) : $this->value,
            'json' => json_decode((string) $this->value, true) ?? [],
            default => (string) $this->value,
        };
    }

    /**
     * Retrieve a setting value by key, with caching and fallback.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $cacheKey = "setting_{$key}";

        return Cache::rememberForever($cacheKey, function () use ($key, $default): mixed {
            try {
                $setting = static::query()->where('key', $key)->first();
                if ($setting) {
                    return $setting->getParsedValue();
                }
            } catch (\Throwable) {
                // Table may not exist yet in certain early migrations/tests
            }

            return $default;
        });
    }

    /**
     * Update or create a setting value and clear its cache.
     */
    public static function set(string $key, mixed $value, ?int $userId = null): self
    {
        $setting = static::query()->where('key', $key)->first();

        $rawValue = is_array($value) || is_object($value)
            ? json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            : (is_bool($value) ? ($value ? 'true' : 'false') : (string) $value);

        if ($setting) {
            $setting->value = $rawValue;
            if ($userId) {
                $setting->updated_by = $userId;
            }
            $setting->save();
        } else {
            $setting = static::query()->create([
                'key' => $key,
                'group' => 'general',
                'label' => ucwords(str_replace('_', ' ', $key)),
                'value' => $rawValue,
                'type' => is_bool($value) ? 'boolean' : (is_numeric($value) ? 'number' : (is_array($value) ? 'json' : 'text')),
                'updated_by' => $userId,
            ]);
        }

        Cache::forget("setting_{$key}");
        Cache::forget('settings_public');
        Cache::forget('settings_all_grouped');

        return $setting;
    }

    /**
     * Retrieve all settings grouped by their category.
     */
    public static function getGrouped(): array
    {
        return Cache::rememberForever('settings_all_grouped', function (): array {
            $settings = static::query()->with('updatedBy:id,full_name,email')->orderBy('id')->get();
            $grouped = [];

            foreach ($settings as $setting) {
                $grouped[$setting->group][] = [
                    'id' => $setting->id,
                    'key' => $setting->key,
                    'group' => $setting->group,
                    'label' => $setting->label,
                    'value' => $setting->getParsedValue(),
                    'raw_value' => $setting->value,
                    'type' => $setting->type,
                    'description' => $setting->description,
                    'is_public' => $setting->is_public,
                    'updated_by' => $setting->updatedBy?->full_name,
                    'updated_at' => $setting->updated_at?->toIso8601String(),
                ];
            }

            return $grouped;
        });
    }

    /**
     * Retrieve all public settings for client application consumption.
     */
    public static function getPublicSettings(): array
    {
        return Cache::rememberForever('settings_public', function (): array {
            $public = [];
            try {
                $settings = static::query()->where('is_public', true)->get();
                foreach ($settings as $s) {
                    $public[$s->key] = $s->getParsedValue();
                }
            } catch (\Throwable) {
                // Table might not exist in early tests
            }

            return $public;
        });
    }

    /**
     * Return normalized Contact Info object for public header, footer & pages.
     */
    public static function getContact(): array
    {
        return [
            'name' => static::get('institution_name', 'SmartEdge Tech Academy'),
            'motto' => static::get('institution_motto', 'Code · Innovate · Elevate'),
            'campus' => static::get('campus_name', 'Paynesville Main Campus'),
            'address' => static::get('campus_address', 'Paynesville Commercial Center, Monrovia Bypass, Montserrado County, Liberia'),
            'city' => static::get('campus_city', 'Paynesville'),
            'country' => static::get('campus_country', 'Liberia'),
            'email' => static::get('contact_email_primary', 'info@smartedgetech-academy.net'),
            'admissions_email' => static::get('contact_email_admissions', 'admissions@smartedgetech-academy.net'),
            'registrar_email' => static::get('contact_email_registrar', 'registrar@smartedgetech-academy.net'),
            'finance_email' => static::get('contact_email_finance', 'finance@smartedgetech-academy.net'),
            'helpdesk_email' => static::get('contact_email_helpdesk', 'helpdesk@smartedgetech-academy.net'),
            'phone' => static::get('contact_phone_primary', '+231 770 000 300'),
            'phone_secondary' => static::get('contact_phone_secondary', '+231 880 000 300'),
            'phones' => [
                static::get('contact_phone_primary', '+231 770 000 300'),
                static::get('contact_phone_secondary', '+231 880 000 300'),
            ],
            'hours' => static::get('operating_hours_weekdays', 'Monday – Friday: 8:30 AM – 5:00 PM GMT'),
            'hours_weekend' => static::get('operating_hours_weekends', 'Saturday: 9:00 AM – 4:00 PM GMT (Labs & Weekend Intensive)'),
        ];
    }

    /**
     * Return structured contact email directory by office.
     */
    public static function getContactDirectory(): array
    {
        return [
            'categories' => [
                'Admissions & Enrollment' => [
                    static::get('contact_email_admissions', 'admissions@smartedgetech-academy.net'),
                    'applications@smartedgetech-academy.net',
                ],
                'Academic Affairs & Registrar' => [
                    static::get('contact_email_registrar', 'registrar@smartedgetech-academy.net'),
                    'academicaffairs@smartedgetech-academy.net',
                    'records@smartedgetech-academy.net',
                ],
                'Student Accounts & Finance' => [
                    static::get('contact_email_finance', 'finance@smartedgetech-academy.net'),
                    'studentaccounts@smartedgetech-academy.net',
                ],
                'IT Support & Physical Labs' => [
                    static::get('contact_email_helpdesk', 'helpdesk@smartedgetech-academy.net'),
                    'itsupport@smartedgetech-academy.net',
                ],
                'General & Partnerships' => [
                    static::get('contact_email_primary', 'info@smartedgetech-academy.net'),
                    'partnerships@smartedgetech-academy.net',
                ],
            ],
        ];
    }

    /**
     * Clear all cached settings.
     */
    public static function clearCache(): void
    {
        Cache::forget('settings_public');
        Cache::forget('settings_all_grouped');
    }
}

