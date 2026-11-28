<?php

namespace Tests\Unit;

use App\Services\UpdateChecker;
use PHPUnit\Framework\TestCase;

class UpdateVersionTest extends TestCase
{
    public function test_version_tags_are_normalised_for_comparison(): void
    {
        $this->assertSame('1.2.0', UpdateChecker::normalise('v1.2.0'));
        $this->assertSame('1.2.0', UpdateChecker::normalise(' V1.2.0 '));
        $this->assertSame('1.2.0', UpdateChecker::normalise('1.2.0'));
    }

    public function test_a_newer_release_compares_greater_than_the_installed_version(): void
    {
        $this->assertTrue(version_compare(UpdateChecker::normalise('v1.10.0'), UpdateChecker::normalise('1.9.3'), '>'));
        $this->assertFalse(version_compare(UpdateChecker::normalise('v1.0.0'), UpdateChecker::normalise('1.0.0'), '>'));
    }
}
