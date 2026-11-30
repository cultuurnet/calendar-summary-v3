<?php

declare(strict_types=1);

namespace CultuurNet\CalendarSummaryV3;

final class Json
{
    public static function encode(mixed $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR);
    }

    public static function decodeAssociatively(string $data): mixed
    {
        return json_decode($data, true, 512, JSON_THROW_ON_ERROR);
    }
}
