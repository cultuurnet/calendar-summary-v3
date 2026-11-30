<?php

declare(strict_types=1);

namespace CultuurNet\CalendarSummaryV3\Offer;

enum DayOfWeek: string
{
    case Monday = 'monday';
    case Tuesday = 'tuesday';
    case Wednesday = 'wednesday';
    case Thursday = 'thursday';
    case Friday = 'friday';
    case Saturday = 'saturday';
    case Sunday = 'sunday';

    public function position(): int
    {
        return (int) array_search($this, self::cases(), true);
    }
}
