<?php

declare(strict_types=1);

namespace CultuurNet\CalendarSummaryV3\Multiple;

use CultuurNet\CalendarSummaryV3\DateComparison;
use CultuurNet\CalendarSummaryV3\Offer\Offer;
use CultuurNet\CalendarSummaryV3\Translator;
use CultuurNet\CalendarSummaryV3\Single\LargeSingleHTMLFormatter;

final readonly class LargeMultipleHTMLFormatter implements MultipleFormatterInterface
{
    public function __construct(private Translator $translator, private bool $hidePastDates)
    {
    }

    public function format(Offer $offer): string
    {
        $subEvents = [];
        foreach ($offer->getSubEvents() as $subEvent) {
            if (!$this->hidePastDates || DateComparison::isInTheFuture($subEvent->getEndDate())) {
                $subEvents[] = $subEvent;
            }
        }

        // Every sub-event gets its own list item, so its childcare is nested inside of it.
        $formatter = new LargeSingleHTMLFormatter($this->translator, true);

        $subEventSummaries = [];
        foreach ($subEvents as $subEvent) {
            $subEventSummaries[] = $formatter->format($subEvent);
        }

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
