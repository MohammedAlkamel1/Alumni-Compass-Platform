<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = ['key', 'value', 'group'];

    /**
     * Get all settings as a flat key=>value array, optionally filtered by group.
     */
    public static function getGroup(string $group): array
    {
        return self::where('group', $group)->pluck('value', 'key')->toArray();
    }

    /**
     * Get all settings grouped.
     */
    public static function getAllGrouped(): array
    {
        return self::all()->groupBy('group')->map(fn ($rows) => $rows->pluck('value', 'key'))->toArray();
    }

    /**
     * Upsert a batch of key=>value pairs for a given group.
     */
    public static function upsertGroup(string $group, array $data): void
    {
        foreach ($data as $key => $value) {
            self::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => $group]
            );
        }
    }
}
