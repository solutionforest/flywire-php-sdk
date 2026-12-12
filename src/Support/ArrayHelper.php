<?php

declare(strict_types=1);

namespace SolutionForest\Flywire\Support;

/**
 * @internal
 */
final class ArrayHelper
{
    /**
     * Normalize an array so every key is a string.
     *
     * PHP array keys that come from `json_decode()` are either ints or
     * strings, while the SDK API documents objects as `array<string, mixed>`.
     *
     * @param  array<array-key, mixed>  $value
     *
     * @return array<string, mixed>
     */
    public static function stringKeys(array $value): array
    {
        $normalized = [];

        foreach ($value as $key => $item) {
            $normalized[(string) $key] = $item;
        }

        return $normalized;
    }
}
