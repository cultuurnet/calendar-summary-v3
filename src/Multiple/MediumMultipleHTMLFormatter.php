<?php

declare(strict_types=1);

namespace CultuurNet\CalendarSummaryV3\Multiple;

use CultuurNet\CalendarSummaryV3\DateComparison;
use CultuurNet\CalendarSummaryV3\Offer\Offer;
use CultuurNet\CalendarSummaryV3\Translator;
use CultuurNet\CalendarSummaryV3\Single\MediumSingleHTMLFormatter;

final readonly class MediumMultipleHTMLFormatter implements MultipleFormatterInterface
{
    public function __construct(private Translator $translator, private bool $hidePast)
    {
    }

    public function format(Offer $offer): string
    {
        $subEvents = $offer->getSubEvents();
        $formatter = new MediumSingleHTMLFormatter($this->translator);

        $subEventSummaries = [];
        foreach ($subEvents as $subEvent) {
            if (!$this->hidePast || DateComparison::isInTheFuture($subEvent->getEndDate())) {
                $subEventSummaries[] = $formatter->format($subEvent);
            }
        }
        $subEventSummaries = array_unique($subEventSummaries);

        if (empty($subEventSummaries)) {
            return '<span>' . $this->translator->translate('event_concluded') . '</span>';
        }

        $output = '<ul class="cnw-event-date-info">';
        foreach ($subEventSummaries as $subEventSummary) {
            $output .= '<li>' . $subEventSummary . '</li>';
        }
        $output .= '</ul>';

        return $output;
    }
}
