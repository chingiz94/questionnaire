<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class Period
{
    const ZONE = 'Asia/Tashkent';

    public static function utc(?string $value): ?Carbon
    {
        return $value ? Carbon::parse($value, self::ZONE)->utc() : null;
    }

    public static function show($date, string $format = 'd.m.Y H:i'): ?string
    {
        return $date?->copy()->timezone(self::ZONE)->format($format);
    }

    public static function filter($query, array $filters, string $column): void
    {
        if ($from = self::utc($filters['from'] ?? null)) {
            $query->where($column, '>=', $from);
        }
        if ($until = self::utc($filters['to'] ?? null)) {
            $query->where($column, '<', $until->addDay());
        }
    }
}
