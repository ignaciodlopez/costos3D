<?php

namespace Tests\Unit;

use App\Console\Commands\BumpVersion;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class BumpVersionTest extends TestCase
{
    #[Test]
    public function it_computes_the_next_version(): void
    {
        $this->assertSame('1.0.1', BumpVersion::next('1.0.0', 'patch'));
        $this->assertSame('1.1.0', BumpVersion::next('1.0.5', 'minor'));
        $this->assertSame('2.0.0', BumpVersion::next('1.4.2', 'major'));
        $this->assertSame('3.2.1', BumpVersion::next('1.0.0', '3.2.1'));
        $this->assertNull(BumpVersion::next('1.0.0', 'cualquiera'));
    }
}
