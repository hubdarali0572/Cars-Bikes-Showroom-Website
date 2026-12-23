<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Carbon\CarbonInterface;
use DateTimeZone;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
    ];

    public const DEFAULTS = [
        'showroom_name' => 'Technofog Digital Drive',
        'showroom_phone' => '',
        'showroom_email' => '',
        'showroom_address' => '',
        'showroom_logo' => '',
        'tax_number' => '',
        'currency' => 'PKR',
        'timezone' => 'Asia/Karachi',
        'purchase_prefix' => 'PUR',
        'sale_prefix' => 'SAL',
        'booking_prefix' => 'BOK',
        'payment_prefix' => 'PAY',
        'expense_prefix' => 'EXP',
        'refund_prefix' => 'REF',
        'job_prefix' => 'JOB',
        'default_booking_expiry_days' => '3',
        'invoice_terms' => 'All vehicles are sold on an as-is basis subject to agreed inspection.',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $all = Cache::remember('showroom_settings_all', 300, fn () => Schema::hasTable('settings')
            ? static::query()->pluck('value', 'key')->all()
            : []);

        return array_key_exists($key, $all)
            ? $all[$key]
            : ($default ?? (self::DEFAULTS[$key] ?? null));
    }

    public static function setValue(string $key, ?string $value, string $group = 'general', string $type = 'text'): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group, 'type' => $type],
        );

        Cache::forget('showroom_settings_all');
    }

    public static function timezone(): string
    {
        $timezone = static::getValue('timezone');

        return is_string($timezone) && in_array($timezone, DateTimeZone::listIdentifiers(), true)
            ? $timezone
            : self::DEFAULTS['timezone'];
    }

    public static function referenceNumber(string $type, CarbonInterface $date, int $id): string
    {
        $key = $type.'_prefix';
        $prefix = static::getValue($key);

        return $prefix.'-'.$date->copy()->timezone(static::timezone())->format('Ymd').'-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    public static function localDateTime(?string $value): ?Carbon
    {
        return $value ? Carbon::parse($value, static::timezone())->utc() : null;
    }

    public static function allWithDefaults(): array
    {
        $stored = Schema::hasTable('settings')
            ? static::query()->pluck('value', 'key')->all()
            : [];

        return array_merge(self::DEFAULTS, $stored);
    }

    public static function showroomDetails(): array
    {
        $logo = static::getValue('showroom_logo');

        return [
            'name' => static::getValue('showroom_name', config('app.name', 'Showroom')),
            'logo' => $logo ? asset($logo) : asset('images/technofog.png'),
            'phone' => static::getValue('showroom_phone', ''),
            'email' => static::getValue('showroom_email', ''),
            'address' => static::getValue('showroom_address', ''),
            'tax_number' => static::getValue('tax_number', ''),
            'currency' => static::getValue('currency', 'PKR'),
            'invoice_terms' => static::getValue('invoice_terms', ''),
        ];
    }
}
