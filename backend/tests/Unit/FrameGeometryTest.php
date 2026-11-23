<?php

namespace Tests\Unit;

use App\Models\Asset;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class FrameGeometryTest extends TestCase
{
    #[Test]
    public function default_frame_slots_are_normalized_for_both_layouts(): void
    {
        foreach (['strip_2x6' => 4, 'full_4r' => 6] as $layout => $count) {
            $slots = Asset::defaultFrameSlots($count, $layout);

            $this->assertCount($count, $slots);

            foreach ($slots as $slot) {
                $this->assertGreaterThanOrEqual(0, $slot['x']);
                $this->assertLessThanOrEqual(1, $slot['x'] + $slot['w']);
                $this->assertGreaterThanOrEqual(0, $slot['y']);
                $this->assertLessThanOrEqual(1, $slot['y'] + $slot['h']);
                $this->assertSame('top-left', $slot['anchor']);
                $this->assertSame('cover', $slot['fit']);
                $this->assertSame(['x' => 0.5, 'y' => 0.35], $slot['focal_point']);
            }
        }
    }
}
