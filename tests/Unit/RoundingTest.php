<?php

namespace Tests\Unit;

use App\Services\Statistics;
use PHPUnit\Framework\TestCase;

class RoundingTest extends TestCase
{
    public function test_first_option_wins_tie(): void
    {
        $this->assertSame([34, 33, 33], Statistics::percent([1, 1, 1]));
        $this->assertSame([0, 0], Statistics::percent([0, 0]));
        $this->assertSame(100, array_sum(Statistics::percent([3, 9, 14, 2, 5])));
    }
}
