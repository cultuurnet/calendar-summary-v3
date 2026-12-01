<?php

declare(strict_types=1);

namespace CultuurNet\CalendarSummaryV3;

use Cake\Chronos\Chronos;
use CultuurNet\CalendarSummaryV3\Multiple\ExtraSmallMultipleHTMLFormatter;
use CultuurNet\CalendarSummaryV3\Multiple\LargeMultipleHTMLFormatter;
use CultuurNet\CalendarSummaryV3\Multiple\MediumMultipleHTMLFormatter;
use CultuurNet\CalendarSummaryV3\Multiple\SmallMultipleHTMLFormatter;
use CultuurNet\CalendarSummaryV3\Offer\AdjustedDay;
use CultuurNet\CalendarSummaryV3\Offer\BookingAvailability;
use CultuurNet\CalendarSummaryV3\Offer\CalendarType;
use CultuurNet\CalendarSummaryV3\Offer\ClosedDay;
use CultuurNet\CalendarSummaryV3\Offer\Offer;
use CultuurNet\CalendarSummaryV3\Offer\OfferType;
use CultuurNet\CalendarSummaryV3\Offer\OpeningHour;
use CultuurNet\CalendarSummaryV3\Offer\OpeningHours;
use CultuurNet\CalendarSummaryV3\Offer\Status;
use CultuurNet\CalendarSummaryV3\Periodic\ExtraLargePeriodicHTMLFormatter;
use CultuurNet\CalendarSummaryV3\Periodic\ExtraSmallPeriodicHTMLFormatter;
use CultuurNet\CalendarSummaryV3\Periodic\LargePeriodicHTMLFormatter;
use CultuurNet\CalendarSummaryV3\Periodic\MediumPeriodicHTMLFormatter;
use CultuurNet\CalendarSummaryV3\Periodic\SmallPeriodicHTMLFormatter;
use CultuurNet\CalendarSummaryV3\Permanent\ExtraLargePermanentHTMLFormatter;
use CultuurNet\CalendarSummaryV3\Permanent\LargePermanentHTMLFormatter;
use CultuurNet\CalendarSummaryV3\Permanent\MediumPermanentHTMLFormatter;
use CultuurNet\CalendarSummaryV3\Single\LargeSingleHTMLFormatter;
use CultuurNet\CalendarSummaryV3\Single\MediumSingleHTMLFormatter;
use CultuurNet\CalendarSummaryV3\Single\SmallSingleHTMLFormatter;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class CalendarHTMLFormatterTest extends TestCase
{
    use HtmlFixture;

    /**
     * @var CalendarHTMLFormatter
     */
    protected $formatter;

    protected function setUp(): void
    {
        $this->formatter = new CalendarHTMLFormatter();
        Chronos::setTestNow(new Chronos('2021-05-03'));
    }

    protected function tearDown(): void
    {
        Chronos::setTestNow();
    }

    public function testGeneralFormatMethod(): void
    {
        $offer = new Offer(
            OfferType::event(),
            new Status('Available', []),
            new BookingAvailability('Available'),
            new DateTimeImmutable('2018-01-25T20:00:00+01:00'),
            new DateTimeImmutable('2018-01-25T21:30:00+01:00'),
            CalendarType::single()
        );

        $this->assertSame(
            '<span class="cf-weekday cf-meta">Do</span> <span class="cf-date">25</span> <span class="cf-month">jan</span> <span class="cf-year">2018</span>',
            $this->formatter->format($offer, 'xs')
        );
    }

    public function testExtraLargeFormatRendersTheAdjustedAndClosedDays(): void
    {
        $place = (new Offer(
            OfferType::place(),
            new Status('Available', []),
            new BookingAvailability('Available'),
            null,
            null,
            CalendarType::permanent()
        ))->withAdjustedDays(
            [
                new AdjustedDay(
                    new DateTimeImmutable('2030-11-02'),
                    new DateTimeImmutable('2030-11-02'),
                    new OpeningHours(),
                    ['nl' => 'Herfstvakantie']
                ),
            ]
        )->withClosedDays(
            [
                new ClosedDay(
                    new DateTimeImmutable('2030-12-25'),
                    new DateTimeImmutable('2030-12-25'),
                    ['nl' => 'Kerstmis']
                ),
            ]
        );

        $this->assertSame(
            $this->expectedHtml('extra-large-format-renders-the-adjusted-and-closed-days'),
            $this->formatter->format($place, 'xl')
        );

        // The large format does not know about closed days, and without opening hours it
        // has nothing the adjusted days could differ from either.
        $this->assertSame(
            '<p class="cf-openinghours">Alle dagen open</p>',
            $this->formatter->format($place, 'lg')
        );
    }

    /**
     * Single and multiple have no extra large output of their own, so 'xl' has to
     * be accepted and fall back to the large format.
     */
    public function testExtraLargeFormatEqualsTheLargeFormatForSingle(): void
    {
        $event = new Offer(
            OfferType::event(),
            new Status('Available', []),
            new BookingAvailability('Available'),
            new DateTimeImmutable('2018-01-25T20:00:00+01:00'),
            new DateTimeImmutable('2018-01-25T21:30:00+01:00'),
            CalendarType::single()
        );

        $this->assertSame(
            $this->formatter->format($event, 'lg'),
            $this->formatter->format($event, 'xl')
        );
    }

    public function testExtraLargeFormatEqualsTheLargeFormatForMultiple(): void
    {
        $event = (new Offer(
            OfferType::event(),
            new Status('Available', []),
            new BookingAvailability('Available'),
            null,
            null,
            CalendarType::multiple()
        ))->withSubEvents(
            [
                new Offer(
                    OfferType::event(),
                    new Status('Available', []),
                    new BookingAvailability('Available'),
                    new DateTimeImmutable('2018-01-25T20:00:00+01:00'),
                    new DateTimeImmutable('2018-01-25T21:30:00+01:00')
                ),
                new Offer(
                    OfferType::event(),
                    new Status('Available', []),
                    new BookingAvailability('Available'),
                    new DateTimeImmutable('2018-02-01T20:00:00+01:00'),
                    new DateTimeImmutable('2018-02-01T21:30:00+01:00')
                ),
            ]
        );

        $this->assertSame(
            $this->formatter->format($event, 'lg'),
            $this->formatter->format($event, 'xl')
        );
    }

    /**
     * Periodic does have an extra large output of its own, so unlike single and
     * multiple 'xl' has to route to a different formatter than 'lg'.
     */
    public function testExtraLargeFormatRendersTheAdjustedDaysForPeriodic(): void
    {
        $place = (new Offer(
            OfferType::place(),
            new Status('Available', []),
            new BookingAvailability('Available'),
            new DateTimeImmutable('2030-01-01'),
            new DateTimeImmutable('2030-12-31'),
            CalendarType::periodic()
        ))->withAdjustedDays(
            [
                new AdjustedDay(
                    new DateTimeImmutable('2030-11-02'),
                    new DateTimeImmutable('2030-11-02'),
                    new OpeningHours(),
                    ['nl' => 'Herfstvakantie']
                ),
            ]
        );

        $this->assertStringContainsString('Herfstvakantie', $this->formatter->format($place, 'xl'));
        $this->assertStringNotContainsString('Herfstvakantie', $this->formatter->format($place, 'lg'));
    }

    public function testGeneralFormatMethodAndCatchException(): void
    {
        $offer = new Offer(
            OfferType::event(),
            new Status('Available', []),
            new BookingAvailability('Available'),
            new DateTimeImmutable('2018-01-25T20:00:00+01:00'),
            new DateTimeImmutable('2018-01-25T21:30:00+01:00'),
            CalendarType::single()
        );

        $this->expectException(FormatterException::class);
        $this->expectExceptionMessage('sx format not supported for single');
        $this->formatter->format($offer, 'sx');
    }

    /**
     * @dataProvider providesRoutes
     */
    public function testEverySizeRoutesToItsFormatter(Offer $offer, string $size, callable $expectedFormatter): void
    {
        $translator = new Translator('nl_BE');

        $this->assertSame(
            $expectedFormatter($translator)->format($offer),
            $this->formatter->format($offer, $size)
        );
    }

    public function providesRoutes(): array
    {
        $single = $this->single();
        $multiple = $this->multiple();
        $periodic = $this->periodic();
        $permanent = $this->permanent();

        return [
            'single xl' => [$single, 'xl', fn (Translator $t): LargeSingleHTMLFormatter => new LargeSingleHTMLFormatter($t)],
            'single lg' => [$single, 'lg', fn (Translator $t): LargeSingleHTMLFormatter => new LargeSingleHTMLFormatter($t)],
            'single md' => [$single, 'md', fn (Translator $t): MediumSingleHTMLFormatter => new MediumSingleHTMLFormatter($t)],
            'single sm' => [$single, 'sm', fn (Translator $t): SmallSingleHTMLFormatter => new SmallSingleHTMLFormatter($t)],
            'single xs' => [$single, 'xs', fn (Translator $t): SmallSingleHTMLFormatter => new SmallSingleHTMLFormatter($t)],
            'multiple xl' => [$multiple, 'xl', fn (Translator $t): LargeMultipleHTMLFormatter => new LargeMultipleHTMLFormatter($t, false)],
            'multiple lg' => [$multiple, 'lg', fn (Translator $t): LargeMultipleHTMLFormatter => new LargeMultipleHTMLFormatter($t, false)],
            'multiple md' => [$multiple, 'md', fn (Translator $t): MediumMultipleHTMLFormatter => new MediumMultipleHTMLFormatter($t, false)],
            'multiple sm' => [$multiple, 'sm', fn (Translator $t): SmallMultipleHTMLFormatter => new SmallMultipleHTMLFormatter($t)],
            'multiple xs' => [$multiple, 'xs', fn (Translator $t): ExtraSmallMultipleHTMLFormatter => new ExtraSmallMultipleHTMLFormatter($t)],
            'periodic xl' => [$periodic, 'xl', fn (Translator $t): ExtraLargePeriodicHTMLFormatter => new ExtraLargePeriodicHTMLFormatter($t)],
            'periodic lg' => [$periodic, 'lg', fn (Translator $t): LargePeriodicHTMLFormatter => new LargePeriodicHTMLFormatter($t)],
            'periodic md' => [$periodic, 'md', fn (Translator $t): MediumPeriodicHTMLFormatter => new MediumPeriodicHTMLFormatter($t)],
            'periodic sm' => [$periodic, 'sm', fn (Translator $t): SmallPeriodicHTMLFormatter => new SmallPeriodicHTMLFormatter($t)],
            'periodic xs' => [$periodic, 'xs', fn (Translator $t): ExtraSmallPeriodicHTMLFormatter => new ExtraSmallPeriodicHTMLFormatter($t)],
            'permanent xl' => [$permanent, 'xl', fn (Translator $t): ExtraLargePermanentHTMLFormatter => new ExtraLargePermanentHTMLFormatter($t)],
            'permanent lg' => [$permanent, 'lg', fn (Translator $t): LargePermanentHTMLFormatter => new LargePermanentHTMLFormatter($t)],
            'permanent md' => [$permanent, 'md', fn (Translator $t): MediumPermanentHTMLFormatter => new MediumPermanentHTMLFormatter($t)],
            'permanent sm' => [$permanent, 'sm', fn (Translator $t): MediumPermanentHTMLFormatter => new MediumPermanentHTMLFormatter($t)],
            'permanent xs' => [$permanent, 'xs', fn (Translator $t): MediumPermanentHTMLFormatter => new MediumPermanentHTMLFormatter($t)],
        ];
    }

    public function testItFormatsInTheGivenLanguage(): void
    {
        $this->assertSame(
            (new LargeSingleHTMLFormatter(new Translator('fr')))->format($this->single()),
            (new CalendarHTMLFormatter('fr'))->format($this->single(), 'lg')
        );
    }

    public function testItHidesPastDatesWhenAsked(): void
    {
        $multiple = $this->multiple();

        $this->assertSame(
            (new LargeMultipleHTMLFormatter(new Translator('nl_BE'), true))->format($multiple),
            (new CalendarHTMLFormatter('nl_BE', true))->format($multiple, 'lg')
        );
        $this->assertNotSame(
            (new CalendarHTMLFormatter('nl_BE', true))->format($multiple, 'lg'),
            (new CalendarHTMLFormatter('nl_BE', false))->format($multiple, 'lg')
        );
    }

    public function testItFormatsInTheGivenTimeZone(): void
    {
        $previousTimeZone = date_default_timezone_get();
        $event = new Offer(
            OfferType::event(),
            new Status('Available', []),
            new BookingAvailability('Available'),
            new DateTimeImmutable('2030-01-25T23:30:00+00:00'),
            new DateTimeImmutable('2030-01-25T23:45:00+00:00'),
            CalendarType::single()
        );

        try {
            $this->assertStringContainsString('23:30', (new CalendarHTMLFormatter('nl_BE', false, 'UTC'))->format($event, 'lg'));
            $this->assertStringContainsString('00:30', (new CalendarHTMLFormatter('nl_BE', false, 'Europe/Brussels'))->format($event, 'lg'));
        } finally {
            date_default_timezone_set($previousTimeZone);
        }
    }

    /**
     * @dataProvider providesSizes
     */
    public function testAnOpenPlaceThatIsFullyBookedIsSoldOut(string $size): void
    {
        $periodic = (new Offer(
            OfferType::place(),
            new Status('Available', []),
            new BookingAvailability('Unavailable'),
            new DateTimeImmutable('2030-01-01T00:00:00+01:00'),
            new DateTimeImmutable('2030-12-31T23:59:59+01:00'),
            CalendarType::periodic()
        ))->withOpeningHours([
            // Open every day, so xl lists no days of the week as closed.
            new OpeningHour(
                ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'],
                '10:00',
                '18:00'
            ),
        ]);
        $permanent = $this->permanent()->withAvailability(
            new Status('Available', []),
            new BookingAvailability('Unavailable')
        );

        foreach ([$periodic, $permanent] as $place) {
            $html = $this->formatter->format($place, $size);
            $this->assertStringContainsString('Volzet of uitverkocht', $html);
            $this->assertStringNotContainsString('gesloten', $html);
        }
    }

    public function testItEscapesTheStatusReason(): void
    {
        $event = $this->single()->withAvailability(
            new Status('Unavailable', ['nl' => 'Zaal "De Kring" <dicht> & weg']),
            new BookingAvailability('Available')
        );

        $this->assertStringContainsString(
            'title="Zaal &quot;De Kring&quot; &lt;dicht&gt; &amp; weg"',
            $this->formatter->format($event, 'lg')
        );
    }

    public function testItEscapesThePeriodDescription(): void
    {
        $place = $this->permanent()->withClosedDays(
            [
                new ClosedDay(
                    new DateTimeImmutable('2030-12-25'),
                    new DateTimeImmutable('2030-12-25'),
                    ['nl' => 'Kerst & "Nieuwjaar" <b>']
                ),
            ]
        );

        $this->assertStringContainsString(
            '<span class="cf-description">(Kerst &amp; "Nieuwjaar" &lt;b&gt;)</span>',
            $this->formatter->format($place, 'xl')
        );
    }

    /**
     * @dataProvider providesNightsAndClockChanges
     */
    public function testItKeepsTheLocalTimeAtNightAndWhenTheClocksChange(
        string $startDate,
        string $endDate,
        string $expectedTimes
    ): void {
        $event = new Offer(
            OfferType::event(),
            new Status('Available', []),
            new BookingAvailability('Available'),
            new DateTimeImmutable($startDate),
            new DateTimeImmutable($endDate),
            CalendarType::single()
        );

        $html = $this->formatter->format($event, 'lg');

        $this->assertStringContainsString('datetime="' . $startDate . '"', $html);
        $this->assertStringContainsString('datetime="' . $endDate . '"', $html);
        $this->assertSame($expectedTimes, implode(' ', $this->times($html)));
    }

    public function providesNightsAndClockChanges(): array
    {
        return [
            'past midnight' => ['2030-03-08T22:00:00+01:00', '2030-03-09T01:00:00+01:00', '22:00 01:00'],
            'clocks go forward' => ['2030-03-31T01:30:00+01:00', '2030-03-31T03:30:00+02:00', '01:30 03:30'],
            'clocks go back' => ['2030-10-27T01:30:00+02:00', '2030-10-27T02:30:00+01:00', '01:30 02:30'],
        ];
    }

    /**
     * @return string[]
     */
    private function times(string $html): array
    {
        preg_match_all('/<span class="cf-time">([^<]+)<\/span>/', $html, $matches);
        return $matches[1];
    }

    public function providesSizes(): array
    {
        return [['xs'], ['sm'], ['md'], ['lg'], ['xl']];
    }

    private function single(): Offer
    {
        return new Offer(
            OfferType::event(),
            new Status('Available', []),
            new BookingAvailability('Available'),
            new DateTimeImmutable('2030-01-25T20:00:00+01:00'),
            new DateTimeImmutable('2030-01-25T21:30:00+01:00'),
            CalendarType::single()
        );
    }

    private function multiple(): Offer
    {
        return (new Offer(
            OfferType::event(),
            new Status('Available', []),
            new BookingAvailability('Available'),
            new DateTimeImmutable('2021-01-25T20:00:00+01:00'),
            new DateTimeImmutable('2030-02-01T21:30:00+01:00'),
            CalendarType::multiple()
        ))->withSubEvents(
            [
                new Offer(
                    OfferType::event(),
                    new Status('Available', []),
                    new BookingAvailability('Available'),
                    new DateTimeImmutable('2021-01-25T20:00:00+01:00'),
                    new DateTimeImmutable('2021-01-25T21:30:00+01:00')
                ),
                new Offer(
                    OfferType::event(),
                    new Status('Available', []),
                    new BookingAvailability('Available'),
                    new DateTimeImmutable('2030-02-01T20:00:00+01:00'),
                    new DateTimeImmutable('2030-02-01T21:30:00+01:00')
                ),
            ]
        );
    }

    private function periodic(): Offer
    {
        return (new Offer(
            OfferType::event(),
            new Status('Available', []),
            new BookingAvailability('Available'),
            new DateTimeImmutable('2030-01-01T00:00:00+01:00'),
            new DateTimeImmutable('2030-12-31T23:59:59+01:00'),
            CalendarType::periodic()
        ))->withOpeningHours([new OpeningHour(['monday', 'tuesday'], '10:00', '18:00')]);
    }

    private function permanent(): Offer
    {
        return (new Offer(
            OfferType::place(),
            new Status('Available', []),
            new BookingAvailability('Available'),
            null,
            null,
            CalendarType::permanent()
        ))->withOpeningHours([new OpeningHour(['monday', 'tuesday'], '10:00', '18:00')]);
    }
}
