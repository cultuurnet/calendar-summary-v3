<?php

declare(strict_types=1);

namespace CultuurNet\CalendarSummaryV3\Middleware;

use Closure;
use CultuurNet\CalendarSummaryV3\Translator;
use CultuurNet\CalendarSummaryV3\Offer\Offer;

final readonly class NonAvailablePlacePlainTextFormatter implements FormatterMiddleware
{
    public function __construct(private Translator $translator)
    {
    }

    public function format(Offer $offer, Closure $next): string
    {
        if ($offer->isPlace()) {
            if ($offer->getStatus()->getType() === 'Unavailable') {
                return $this->translator->translate('permanently_closed');
            }

            if ($offer->getStatus()->getType() === 'TemporarilyUnavailable') {
                return $this->translator->translate('temporarily_closed');
            }
        }

        return $next($offer);
    }
}
