<?php

declare(strict_types=1);

namespace Lapis\Tailwind\Tests;

use Lapis\Testing\LapisTestCase;

/** The tests write into assets/, so they run on a copy of a small site (tests/site, the starter site). */
abstract class TestCase extends LapisTestCase
{
    /** The small site the tests run on. */
    protected ?string $siteRoot = __DIR__ . '/site';

    /** A copy of it for each test, as the tests write into assets/. */
    protected bool $copySite = true;
}
