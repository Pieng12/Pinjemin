<?php

namespace App;

use Illuminate\Http\Request;

class ListPageSize
{
    public const Options = [5, 10, 15, 25, 50, 100];

    public const Default = 10;

    public static function resolve(Request $request, string $key = 'per_page'): int
    {
        $size = filter_var($request->query()[$key] ?? null, FILTER_VALIDATE_INT);

        return in_array($size, self::Options, true) ? $size : self::Default;
    }

    /** @return array{per_page?: int} */
    public static function query(int $size): array
    {
        return $size === self::Default ? [] : ['per_page' => $size];
    }
}
