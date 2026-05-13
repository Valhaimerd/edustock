<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class SettingsService
{
    public function get(string $group, string $key, mixed $default = null): mixed
    {
        if (! Schema::hasTable('settings')) {
            return $default;
        }

        $setting = Setting::where('group', $group)->where('key', $key)->first();

        if (! $setting) {
            return $default;
        }

        return $setting->value_json ?? $setting->value ?? $default;
    }

    public function string(string $group, string $key, string $default = ''): string
    {
        return (string) $this->get($group, $key, $default);
    }

    public function integer(string $group, string $key, int $default = 0): int
    {
        return (int) $this->get($group, $key, $default);
    }

    public function boolean(string $group, string $key, bool $default = false): bool
    {
        return filter_var($this->get($group, $key, $default), FILTER_VALIDATE_BOOL);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    public function setMany(string $group, array $settings, bool $isPublic = false): void
    {
        foreach ($settings as $key => $value) {
            $this->set($group, $key, $value, $isPublic);
        }
    }

    public function set(string $group, string $key, mixed $value, bool $isPublic = false): Setting
    {
        $value = $this->sanitize($value);

        return Setting::updateOrCreate(
            ['group' => $group, 'key' => $key],
            [
                'value' => is_scalar($value) || $value === null ? (string) $value : null,
                'value_json' => is_array($value) ? $value : null,
                'is_public' => $isPublic,
            ]
        );
    }

    public function allGrouped(): array
    {
        return Setting::query()
            ->orderBy('group')
            ->orderBy('key')
            ->get()
            ->groupBy('group')
            ->map(fn ($settings) => $settings->mapWithKeys(fn (Setting $setting) => [
                $setting->key => $setting->value_json ?? $setting->value,
            ])->all())
            ->all();
    }

    public function maintenanceEnabled(): bool
    {
        if (! $this->boolean('maintenance', 'enabled', false)) {
            return false;
        }

        $startsAt = $this->string('maintenance', 'starts_at');
        $endsAt = $this->string('maintenance', 'ends_at');
        $now = now();

        if ($startsAt && $now->lt(Carbon::parse($startsAt))) {
            return false;
        }

        if ($endsAt && $now->gt(Carbon::parse($endsAt))) {
            return false;
        }

        return true;
    }

    private function sanitize(mixed $value): mixed
    {
        if (is_string($value)) {
            return trim(strip_tags($value));
        }

        if (is_array($value)) {
            return Arr::map($value, fn ($item) => $this->sanitize($item));
        }

        return $value;
    }
}
