<?php

namespace Kohana\Tests;

use Exception;

/**
 * Tests Date class
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.date
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @author     BRMatt <matthew@sigswitch.com>
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
class DateTest extends \Kohana\Unittest\TestCase
{
    protected $_original_timezone = null;
    protected $default_locale;

    /**
     * Ensures we have a consistent timezone for testing.
     */
    // @codingStandardsIgnoreStart
    public function setUp(): void
        // @codingStandardsIgnoreEnd
    {
        parent::setUp();

        $this->_original_timezone = date_default_timezone_get();
        $this->default_locale = setlocale(LC_ALL, 0);

        date_default_timezone_set('America/Chicago');
        setlocale(LC_ALL, 'en_US.utf8');
    }

    /**
     * Restores original timezone after testing.
     */
    // @codingStandardsIgnoreStart
    public function tearDown(): void
        // @codingStandardsIgnoreEnd
    {
        date_default_timezone_set($this->_original_timezone);
        setlocale(LC_ALL, $this->default_locale);

        parent::tearDown();
    }

    /**
     * Provides test data for test_offset()
     *
     * @return array
     */
    public function provider_offset(): array
    {
        return [
            [30600, 'Asia/Kolkata', 'America/Argentina/Buenos_Aires'],
        ];
    }

    /**
     * Tests \Kohana\Date::offset()
     *
     * @test
     * @dataProvider provider_offset
     * @covers       \Kohana\Date::offset
     * @param int $expected Expected offset
     * @param string $remote Remote TZ
     * @param string $local Local TZ
     * @param string|int $now Current timestamp
     * @throws Exception
     */
    public function test_offset(int $expected, string $remote, string $local, $now = null)
    {
        $this->assertSame($expected, \Kohana\Date::offset($remote, $local, $now));
    }

    /**
     * Provides test data for test_date()
     *
     * @return array
     */
    public function provider_am_pm(): array
    {
        return [
            // All possible values
            [0, 'AM'],
            [1, 'AM'],
            [2, 'AM'],
            [3, 'AM'],
            [4, 'AM'],
            [5, 'AM'],
            [6, 'AM'],
            [7, 'AM'],
            [8, 'AM'],
            [9, 'AM'],
            [10, 'AM'],
            [11, 'AM'],
            [12, 'PM'],
            [13, 'PM'],
            [14, 'PM'],
            [15, 'PM'],
            [16, 'PM'],
            [17, 'PM'],
            [18, 'PM'],
            [19, 'PM'],
            [20, 'PM'],
            [21, 'PM'],
            [22, 'PM'],
            [23, 'PM'],
            [24, 'PM'],
            // ampm doesn't validate the hour, so I don't think we should test it.
            // test strings are converted
            ['0', 'AM'],
            ['12', 'PM'],
        ];
    }

    /**
     * Tests \Kohana\Date::ampm()
     *
     * @test
     * @covers \Kohana\Date::ampm
     * @dataProvider provider_am_pm
     * @param int $hour
     * @param string $expected
     */
    public function test_am_pm($hour, string $expected)
    {
        $this->assertSame(
            $expected, \Kohana\Date::ampm($hour)
        );
    }

    /**
     * Provides test data for test_adjust()
     *
     * @return array
     */
    public function provider_adjust(): array
    {
        return [
            // Might as well test all possibilities
            [1, 'am', '01'],
            [2, 'am', '02'],
            [3, 'am', '03'],
            [4, 'am', '04'],
            [5, 'am', '05'],
            [6, 'am', '06'],
            [7, 'am', '07'],
            [8, 'am', '08'],
            [9, 'am', '09'],
            [10, 'am', '10'],
            [11, 'am', '11'],
            [12, 'am', '00'],
            [1, 'pm', '13'],
            [2, 'pm', '14'],
            [3, 'pm', '15'],
            [4, 'pm', '16'],
            [5, 'pm', '17'],
            [6, 'pm', '18'],
            [7, 'pm', '19'],
            [8, 'pm', '20'],
            [9, 'pm', '21'],
            [10, 'pm', '22'],
            [11, 'pm', '23'],
            [12, 'pm', '12'],
            // It should also work with strings instead of ints
            ['10', 'pm', '22'],
            ['10', 'am', '10'],
        ];
    }

    /**
     * Tests \Kohana\Date::ampm()
     *
     * @test
     * @dataProvider provider_adjust
     * @param int $hour Hour in 12-hour format
     * @param string $ampm Either am or pm
     * @param string $expected Expected result
     */
    public function test_adjust($hour, string $ampm, string $expected)
    {
        $this->assertSame(
            $expected, \Kohana\Date::adjust($hour, $ampm)
        );
    }

    /**
     * Provides test data for test_days()
     *
     * @return array
     */
    public function provider_days(): array
    {
        return [
            // According to "the rhyme" these should be the same every year
            [9, false, 30],
            [4, false, 30],
            [6, false, 30],
            [11, false, 30],
            [1, false, 31],
            [3, false, 31],
            [5, false, 31],
            [7, false, 31],
            [8, false, 31],
            [10, false, 31],
            // February is such a pain
            [2, 2001, 28],
            [2, 2000, 29],
            [2, 2012, 29],
        ];
    }

    /**
     * Tests \Kohana\Date::days()
     *
     * @test
     * @covers \Kohana\Date::days
     * @dataProvider provider_days
     * @param int $month
     * @param int $year
     * @param int $expected
     */
    public function test_days(int $month, $year, int $expected)
    {
        $days = \Kohana\Date::days($month, $year);

        $this->assertSame(
            $expected, count($days)
        );

        // This should be a mirrored array, days => days
        for ($i = 1; $i <= $expected; ++$i) {
            $this->assertArrayHasKey($i, $days);
            // Combining the type check into this saves about 400-500 assertions!
            $this->assertSame((string) $i, $days[$i]);
        }
    }

    /**
     * Provides test data for test_formatted_time()
     *
     * @return array
     */
    public function provider_formatted_time(): array
    {
        return [
            // Test the default format
            [
                '2010-04-16 17:00:00',
                '5:00PM 16th April 2010'
            ],
            // Now we use our own format
            // Binary date!
            [
                '01/01/2010 01:00',
                '1AM 1st January 2010',
                'd/m/Y H:i'
            ],
            // Timezones (see #3902)
            [
                '2011-04-01 01:23:45 Antarctica/McMurdo',
                '2011-04-01 01:23:45',
                'Y-m-d H:i:s e',
                'Antarctica/McMurdo'
            ],
            [
                '2011-04-01 01:23:45 Antarctica/McMurdo',
                '2011-03-31 14:23:45 Europe/Paris',
                'Y-m-d H:i:s e',
                'Antarctica/McMurdo'
            ],
            [
                '2011-04-01 01:23:45 Antarctica/McMurdo',
                '@1301574225',
                'Y-m-d H:i:s e',
                'Antarctica/McMurdo'
            ],
        ];
    }

    /**
     * Tests \Kohana\Date::formatted_time()
     *
     * @test
     * @dataProvider provider_formatted_time
     * @covers       \Kohana\Date::formatted_time
     * @ticket 3035 3902
     * @param string $expected Expected output
     * @param string|integer $datetime_str The datetime timestamp / string
     * @param string|null $timestamp_format The output format
     * @param string|null $timezone The timezone identifier
     * @throws Exception
     */
    public function test_formatted_time(string $expected, $datetime_str, string $timestamp_format = null, string $timezone = null)
    {
        $timestamp = \Kohana\Date::formatted_time($datetime_str, $timestamp_format, $timezone);

        $this->assertSame($expected, $timestamp);
    }

    /**
     * Provider for test_months()
     *
     * @return array Test data
     */
    public function provider_months(): array
    {
        return [
            [
                [
                    1 => "1",
                    2 => "2",
                    3 => "3",
                    4 => "4",
                    5 => "5",
                    6 => "6",
                    7 => "7",
                    8 => "8",
                    9 => "9",
                    10 => "10",
                    11 => "11",
                    12 => "12"
                ],
                null
            ],
            [
                [
                    1 => "1",
                    2 => "2",
                    3 => "3",
                    4 => "4",
                    5 => "5",
                    6 => "6",
                    7 => "7",
                    8 => "8",
                    9 => "9",
                    10 => "10",
                    11 => "11",
                    12 => "12"
                ],
                'Guinness'
            ],
            [
                [
                    1 => "January",
                    2 => "February",
                    3 => "March",
                    4 => "April",
                    5 => "May",
                    6 => "June",
                    7 => "July",
                    8 => "August",
                    9 => "September",
                    10 => "October",
                    11 => "November",
                    12 => "December"
                ],
                \Kohana\Date::MONTHS_LONG
            ],
            [
                [
                    1 => "Jan",
                    2 => "Feb",
                    3 => "Mar",
                    4 => "Apr",
                    5 => "May",
                    6 => "Jun",
                    7 => "Jul",
                    8 => "Aug",
                    9 => "Sep",
                    10 => "Oct",
                    11 => "Nov",
                    12 => "Dec"
                ],
                \Kohana\Date::MONTHS_SHORT
            ],
        ];
    }

    /**
     * \Kohana\Date::months() should allow the user to specify different format types, defaulting
     * to a mirrored month number => month number array if format is null or unrecognised
     *
     * @test
     * @dataProvider provider_months
     * @covers \Kohana\Date::months
     */
    public function test_months($expected, $format)
    {
        $months = \Kohana\Date::months($format);

        $this->assertSame($expected, $months);
    }

    /**
     * Provides test data for test_span()
     *
     * @return array
     */
    public function provider_span(): array
    {
        $time = time();
        return [
            // Test that it must specify an output format
            [
                $time,
                $time,
                '',
                false
            ],
            // Test that providing only one output just returns that output
            [
                $time - 30,
                $time,
                'seconds',
                30
            ],
            // Random tests
            [
                $time - 30,
                $time,
                'years,months,weeks,days,hours,minutes,seconds',
                [
                    'years' => 0,
                    'months' => 0,
                    'weeks' => 0,
                    'days' => 0,
                    'hours' => 0,
                    'minutes' => 0,
                    'seconds' => 30
                ]
            ],
            [
                $time - (60 * 60 * 24 * 782) + (60 * 25),
                $time,
                'years,months,weeks,days,hours,minutes,seconds',
                [
                    'years' => 2,
                    'months' => 1,
                    'weeks' => 3,
                    'days' => 0,
                    'hours' => 1,
                    'minutes' => 28,
                    'seconds' => 24
                ]
            ],
            // Should be able to compare with the future & that it only uses formats specified
            [
                $time + (60 * 60 * 24 * 15) + (60 * 5),
                $time,
                'weeks,days,hours,minutes,seconds',
                [
                    'weeks' => 2,
                    'days' => 1,
                    'hours' => 0,
                    'minutes' => 5,
                    'seconds' => 0
                ]
            ],
            [
                // Add a bit of extra time to account for phpunit processing
                $time + (14 * 31 * 24 * 60 * 60) + (79 * 80),
                null,
                'months,years',
                [
                    'months' => 2,
                    'years' => 1
                ]
            ],
        ];
    }

    /**
     * Tests \Kohana\Date::span()
     *
     * @test
     * @covers \Kohana\Date::span
     * @dataProvider provider_span
     * @param int $time1 Time in the past
     * @param mixed $time2 Time to compare against
     * @param string $output Units to output
     * @param mixed $expected Array of $outputs => values
     */
    public function test_span(int $time1, $time2, string $output, $expected)
    {
        $this->assertSame(
            $expected, \Kohana\Date::span($time1, $time2, $output)
        );
    }

    /**
     * Provides test data to test_fuzzy_span
     *
     * This test data is provided on the assumption that it
     * won't take phpunit more than 30 seconds to get the
     * data from this provider to the test... ;)
     *
     * @return array Test Data
     */
    public function provider_fuzzy_span(): array
    {
        $now = time();

        return [
            ['moments ago', $now - 30, $now],
            ['in moments', $now + 30, $now],
            ['a few minutes ago', $now - 10 * 60, $now],
            ['in a few minutes', $now + 10 * 60, $now],
            ['less than an hour ago', $now - 45 * 60, $now],
            ['in less than an hour', $now + 45 * 60, $now],
            ['a couple of hours ago', $now - 2 * 60 * 60, $now],
            ['in a couple of hours', $now + 2 * 60 * 60, $now],
            ['less than a day ago', $now - 12 * 60 * 60, $now],
            ['in less than a day', $now + 12 * 60 * 60, $now],
            ['about a day ago', $now - 30 * 60 * 60, $now],
            ['in about a day', $now + 30 * 60 * 60, $now],
            ['a couple of days ago', $now - 3 * 24 * 60 * 60, $now],
            ['in a couple of days', $now + 3 * 24 * 60 * 60, $now],
            ['less than a week ago', $now - 5 * 24 * 60 * 60, $now],
            ['in less than a week', $now + 5 * 24 * 60 * 60, $now],
            ['about a week ago', $now - 9 * 24 * 60 * 60, $now],
            ['in about a week', $now + 9 * 24 * 60 * 60, $now],
            ['less than a month ago', $now - 20 * 24 * 60 * 60, $now],
            ['in less than a month', $now + 20 * 24 * 60 * 60, $now],
            ['about a month ago', $now - 40 * 24 * 60 * 60, $now],
            ['in about a month', $now + 40 * 24 * 60 * 60, $now],
            ['a couple of months ago', $now - 3 * 30 * 24 * 60 * 60, $now],
            ['in a couple of months', $now + 3 * 30 * 24 * 60 * 60, $now],
            ['less than a year ago', $now - 7 * 31 * 24 * 60 * 60, $now],
            ['in less than a year', $now + 7 * 31 * 24 * 60 * 60, $now],
            ['about a year ago', $now - 18 * 31 * 24 * 60 * 60, $now],
            ['in about a year', $now + 18 * 31 * 24 * 60 * 60, $now],
            ['a couple of years ago', $now - 3 * 12 * 31 * 24 * 60 * 60, $now],
            ['in a couple of years', $now + 3 * 12 * 31 * 24 * 60 * 60, $now],
            ['a few years ago', $now - 5 * 12 * 31 * 24 * 60 * 60, $now],
            ['in a few years', $now + 5 * 12 * 31 * 24 * 60 * 60, $now],
            ['about a decade ago', $now - 11 * 12 * 31 * 24 * 60 * 60, $now],
            ['in about a decade', $now + 11 * 12 * 31 * 24 * 60 * 60, $now],
            ['a couple of decades ago', $now - 20 * 12 * 31 * 24 * 60 * 60, $now],
            ['in a couple of decades', $now + 20 * 12 * 31 * 24 * 60 * 60, $now],
            ['several decades ago', $now - 50 * 12 * 31 * 24 * 60 * 60, $now],
            ['in several decades', $now + 50 * 12 * 31 * 24 * 60 * 60, $now],
            ['a long time ago', $now - pow(10, 10), $now],
            ['in a long time', $now + pow(10, 10), $now],
        ];
    }

    /**
     * Test of \Kohana\Date::fuzy_span()
     *
     * @test
     * @dataProvider provider_fuzzy_span
     * @param string $expected Expected output
     * @param int $timestamp Timestamp to use
     * @param int $local_timestamp The local timestamp to use
     */
    public function test_fuzzy_span(string $expected, int $timestamp, int $local_timestamp)
    {
        $this->assertSame(
            $expected, \Kohana\Date::fuzzy_span($timestamp, $local_timestamp)
        );
    }

    /**
     * Provides test data for test_years()
     *
     * @return array Test Data
     */
    public function provider_years(): array
    {
        return [
            [
                [
                    2005 => '2005',
                    2006 => '2006',
                    2007 => '2007',
                    2008 => '2008',
                    2009 => '2009',
                    2010 => '2010',
                    2011 => '2011',
                    2012 => '2012',
                    2013 => '2013',
                    2014 => '2014',
                    2015 => '2015',
                ],
                2005,
                2015
            ],
        ];
    }

    /**
     * Tests Data::years()
     *
     * @test
     * @dataProvider provider_years
     */
    public function test_years($expected, $start = false, $end = false)
    {
        $this->assertSame(
            $expected, \Kohana\Date::years($start, $end)
        );
    }

    public function provider_hours(): array
    {
        return [
            [
                [
                    1 => '1',
                    2 => '2',
                    3 => '3',
                    4 => '4',
                    5 => '5',
                    6 => '6',
                    7 => '7',
                    8 => '8',
                    9 => '9',
                    10 => '10',
                    11 => '11',
                    12 => '12',
                ]
            ],
        ];
    }

    /**
     * Test for \Kohana\Date::hours
     *
     * @test
     * @dataProvider provider_hours
     */
    public function test_hours($expected, $step = 1, $long = false, $start = null)
    {
        $this->assertSame(
            $expected, \Kohana\Date::hours($step, $long, $start)
        );
    }

    /**
     * Provides test data for test_seconds
     *
     * @return array Test data
     */
    public function provider_seconds(): array
    {
        return [
            [
                // Thank god for var_export()
                [
                    0 => '00', 1 => '01', 2 => '02', 3 => '03', 4 => '04',
                    5 => '05', 6 => '06', 7 => '07', 8 => '08', 9 => '09',
                    10 => '10', 11 => '11', 12 => '12', 13 => '13', 14 => '14',
                    15 => '15', 16 => '16', 17 => '17', 18 => '18', 19 => '19',
                    20 => '20', 21 => '21', 22 => '22', 23 => '23', 24 => '24',
                    25 => '25', 26 => '26', 27 => '27', 28 => '28', 29 => '29',
                    30 => '30', 31 => '31', 32 => '32', 33 => '33', 34 => '34',
                    35 => '35', 36 => '36', 37 => '37', 38 => '38', 39 => '39',
                    40 => '40', 41 => '41', 42 => '42', 43 => '43', 44 => '44',
                    45 => '45', 46 => '46', 47 => '47', 48 => '48', 49 => '49',
                    50 => '50', 51 => '51', 52 => '52', 53 => '53', 54 => '54',
                    55 => '55', 56 => '56', 57 => '57', 58 => '58', 59 => '59',
                ],
                1,
                0,
                60
            ],
        ];
    }

    /**
     *
     * @test
     * @dataProvider provider_seconds
     * @covers \Kohana\Date::seconds
     */
    public function test_seconds($expected, $step = 1, $start = 0, $end = 60)
    {
        $this->assertSame(
            $expected, \Kohana\Date::seconds($step, $start, $end)
        );
    }

    /**
     * Provides test data for test_minutes
     *
     * @return array Test data
     */
    public function provider_minutes(): array
    {
        return [
            [
                [
                    0 => '00', 5 => '05', 10 => '10',
                    15 => '15', 20 => '20', 25 => '25',
                    30 => '30', 35 => '35', 40 => '40',
                    45 => '45', 50 => '50', 55 => '55',
                ],
                5
            ],
        ];
    }

    /**
     *
     * @test
     * @dataProvider provider_minutes
     */
    public function test_minutes($expected, $step)
    {
        $this->assertSame(
            $expected, \Kohana\Date::minutes($step)
        );
    }

    /**
     * This tests that the minutes helper defaults to using a $step of 5
     * and thus returns an array of 5 minute intervals
     *
     * @test
     * @covers \Kohana\Date::minutes
     */
    public function test_minutes_defaults_to_using_step_of5()
    {
        $minutes = [
            0 => '00', 5 => '05', 10 => '10',
            15 => '15', 20 => '20', 25 => '25',
            30 => '30', 35 => '35', 40 => '40',
            45 => '45', 50 => '50', 55 => '55',
        ];

        $this->assertSame(
            $minutes, \Kohana\Date::minutes()
        );
    }

    /**
     * Provides test data for test_unix2dos
     *
     * @return array Test Data
     */
    public function provider_unix2dos(): array
    {
        return [
            [1024341746, 1281786936],
            [2162688, 315554400],
        ];
    }

    /**
     * Test \Kohana\Date::unix2dos()
     *
     * You should always pass a timestamp as otherwise the current
     * date/time would be used and that's obviously variable
     *
     * Geert seems to be the only person who knows how unix2dos() works,
     * so we just throw in some random values and see what happens
     *
     * @test
     * @dataProvider provider_unix2dos
     * @covers \Kohana\Date::unix2dos
     * @param int $expected  Expected output
     * @param int $timestamp Input timestamp
     */
    public function test_unix2dos(int $expected, int $timestamp)
    {
        $this->assertSame($expected, \Kohana\Date::unix2dos($timestamp));
    }

    /**
     * Provides test data for test_dos2unix
     *
     * @return array Test data
     */
    public function provider_dos2unix(): array
    {
        return [
            [1281786936, 1024341746],
            [315554400, 2162688],
        ];
    }

    /**
     * Tests \Kohana\Date::dos2unix
     *
     * @test
     * @dataProvider provider_dos2unix
     * @param int $expected  Expected output
     * @param int $timestamp Input timestamp
     */
    public function test_dos2unix(int $expected, int $timestamp)
    {
        $this->assertEquals($expected, \Kohana\Date::dos2unix($timestamp));
    }

}
