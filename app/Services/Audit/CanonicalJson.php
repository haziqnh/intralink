<?php

declare(strict_types=1);

namespace App\Services\Audit;

class CanonicalJson
{
    /**
     * Recursively sorts associative array keys to produce deterministic JSON
     * regardless of MySQL 8 JSON column key reordering.
     */
    public static function normalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(static fn (mixed $item): mixed => self::normalize($item), $value);
        }

        ksort($value, SORT_STRING);

        $sorted = [];
        foreach ($value as $k => $v) {
            $sorted[$k] = self::normalize($v);
        }

        return $sorted;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function encode(array $payload): string
    {
        return json_encode(
            self::normalize($payload),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR
        );
    }
}
