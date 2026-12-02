<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->in('Feature');

pest()->extend(Tests\TestCase::class)
    ->in('Unit');

pest()->extend(Tests\TestCase::class)
    ->in('Architecture');

require_once __DIR__.'/Support/UniqueFixtureHelpers.php';
require_once __DIR__.'/Support/SourceReadingHelpers.php';
require_once __DIR__.'/Support/PeopleTestHelpers.php';
require_once __DIR__.'/Support/AcademicsTestHelpers.php';
require_once __DIR__.'/Support/FinanceTestHelpers.php';
require_once __DIR__.'/Support/PrintTestHelpers.php';
require_once __DIR__.'/Support/WebsiteDailyContentHelpers.php';
require_once __DIR__.'/Support/PrayerTimesHelpers.php';
require_once __DIR__.'/Support/MessagingTestHelpers.php';
require_once __DIR__.'/Support/ScreenCensusHelpers.php';
require_once __DIR__.'/Support/CurriculumTestHelpers.php';
require_once __DIR__.'/Support/PortalCastHelpers.php';
require_once __DIR__.'/Support/LibraryTestHelpers.php';
