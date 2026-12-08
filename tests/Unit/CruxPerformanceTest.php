<?php

namespace Tests\Unit;

use App\Services\CruxPerformance;
use Tests\TestCase;

class CruxPerformanceTest extends TestCase
{
    public function test_normalizes_field_data_and_fails_when_inp_needs_improvement(): void
    {
        $data = CruxPerformance::normalize([
            'metrics' => [
                'largest_contentful_paint' => ['percentiles' => ['p75' => 1900], 'histogram' => [['density' => .85], ['density' => .1], ['density' => .05]]],
                'interaction_to_next_paint' => ['percentiles' => ['p75' => 235]],
                'cumulative_layout_shift' => ['percentiles' => ['p75' => '0.00']],
            ],
            'collectionPeriod' => ['firstDate' => ['year' => 2026, 'month' => 11, 'day' => 8], 'endDate' => ['year' => 2026, 'month' => 12, 'day' => 5]],
        ]);
        $this->assertSame('failed', $data['assessment']);
        $this->assertSame('needs-improvement', $data['metrics']['INP']['grade']);
        $this->assertSame(0.0, $data['metrics']['CLS']['value']);
        $this->assertEqualsWithDelta(85, $data['metrics']['LCP']['histogram'][0], .001);
        $this->assertSame('05.12.2026', $data['period']['last']);
    }

    public function test_missing_inp_does_not_prevent_passing_with_good_lcp_and_cls(): void
    {
        $data = CruxPerformance::normalize(['metrics' => [
            'largest_contentful_paint' => ['percentiles' => ['p75' => 2500]],
            'cumulative_layout_shift' => ['percentiles' => ['p75' => '0.10']],
        ]]);
        $this->assertSame('passed', $data['assessment']);
        $this->assertArrayNotHasKey('INP', $data['metrics']);
        $this->assertSame('insufficient', CruxPerformance::normalize([])['assessment']);
    }
}
