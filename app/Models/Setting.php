<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'label',
        'description',
        'updated_by',
    ];

    private const CACHE_KEY = 'bumigas_settings_map';

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function allMap(): array
    {
        if (! Schema::hasTable('settings')) {
            return [];
        }

        return Cache::remember(self::CACHE_KEY, 300, function () {
            $map = [];
            foreach (self::query()->get() as $row) {
                $map[$row->key] = self::castValue($row->value, $row->type);
            }

            return $map;
        });
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $map = self::allMap();

        return array_key_exists($key, $map) ? $map[$key] : $default;
    }

    public static function setValue(string $key, mixed $value, ?int $userId = null): void
    {
        $setting = self::query()->where('key', $key)->first();

        $encoded = is_array($value) ? json_encode($value) : (is_bool($value) ? ($value ? '1' : '0') : (string) $value);

        if ($setting) {
            $setting->update([
                'value' => $encoded,
                'updated_by' => $userId,
            ]);
        } else {
            self::query()->create([
                'key' => $key,
                'value' => $encoded,
                'type' => is_array($value) ? 'json' : (is_bool($value) ? 'boolean' : 'string'),
                'group' => 'umum',
                'label' => $key,
                'updated_by' => $userId,
            ]);
        }

        self::clearCache();
    }

    public static function castValue(?string $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'decimal', 'float' => (float) $value,
            'integer', 'int' => (int) $value,
            'boolean', 'bool' => in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true),
            'json' => json_decode($value, true) ?? [],
            default => $value,
        };
    }

    public static function internalViewRoles(): array
    {
        $roles = self::getValue('internal_view_roles', [
            User::ROLE_MARKETING,
            User::ROLE_FINANCE,
            User::ROLE_MANAGEMENT,
            User::ROLE_ADMIN,
        ]);

        return is_array($roles) ? $roles : [User::ROLE_FINANCE, User::ROLE_MANAGEMENT, User::ROLE_ADMIN];
    }

    public static function companyProfile(): array
    {
        return [
            'nama' => (string) self::getValue('company_name', 'PT BUMIGAS MITRA SEJAHTERA'),
            'alamat_baris_1' => (string) self::getValue('company_address_line_1', ''),
            'alamat_baris_2' => (string) self::getValue('company_address_line_2', ''),
            'telepon' => (string) self::getValue('company_phone', ''),
            'fax' => (string) self::getValue('company_fax', ''),
            'email' => (string) self::getValue('company_email', ''),
        ];
    }

    public static function originStation(): array
    {
        return [
            'nama' => (string) self::getValue('origin_name', 'Mother Station Bumigas'),
            'alamat' => (string) self::getValue('origin_address', ''),
            'lat' => self::getValue('origin_lat') !== null && self::getValue('origin_lat') !== ''
                ? (float) self::getValue('origin_lat') : null,
            'lng' => self::getValue('origin_lng') !== null && self::getValue('origin_lng') !== ''
                ? (float) self::getValue('origin_lng') : null,
        ];
    }
}
