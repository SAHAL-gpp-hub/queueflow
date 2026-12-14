<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Metadata extends Model
{
    protected $table = 'novosga_metadata';

    protected $fillable = ['entity_type', 'entity_id', 'namespace', 'name', 'value'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    public static function getVal(string $entityType, int $entityId, string $namespace, string $name, mixed $default = null): mixed
    {
        $row = static::where([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'namespace' => $namespace,
            'name' => $name,
        ])->first();

        return $row ? ($row->value['v'] ?? $row->value) : $default;
    }

    public static function setVal(string $entityType, int $entityId, string $namespace, string $name, mixed $value): void
    {
        static::updateOrCreate(
            [
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'namespace' => $namespace,
                'name' => $name,
            ],
            ['value' => ['v' => $value]]
        );
    }
}
