<?php

namespace App\Support;

class ErpOptions
{
    public static function labels(string $key): array
    {
        return config("erp.{$key}", []);
    }

    public static function values(string $key): array
    {
        return array_keys(self::labels($key));
    }

    public static function select(string $key): array
    {
        return collect(self::labels($key))
            ->map(fn (string $label, string $value) => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }
}
