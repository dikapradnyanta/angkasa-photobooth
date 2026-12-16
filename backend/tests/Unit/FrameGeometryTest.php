<?php

namespace Tests\Unit;

use App\Models\Asset;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class FrameGeometryTest extends TestCase
{
    #[Test]
    public function default_frame_slots_use_fixed_templates_for_three_and_four_photos(): void
    {
        foreach ([3 => 6, 4 => 8] as $photoCount => $slotCount) {
            $slots = Asset::defaultFrameSlots($photoCount, 'strip_2x6');

            $this->assertCount($slotCount, $slots);
            // Slot 4 pose diukur dari lubang artwork (kiri x=57..540, baris y=45..374).
            $this->assertSame($slotCount === 6 ? 0.0436 : 0.0475, $slots[0]['x']);
            $this->assertSame($slotCount === 6 ? 0.0905 : 0.0250, $slots[0]['y']);

            foreach ($slots as $slot) {
                $this->assertGreaterThanOrEqual(0, $slot['x']);
                $this->assertLessThanOrEqual(1, $slot['x'] + $slot['w']);
                $this->assertGreaterThanOrEqual(0, $slot['y']);
                $this->assertLessThanOrEqual(1, $slot['y'] + $slot['h']);
                $this->assertSame('top', $slot['anchor']);
                $this->assertSame('cover', $slot['fit']);
                $this->assertSame(['x' => 0.5, 'y' => 0.5], $slot['focal_point']);
            }
        }
    }
}
