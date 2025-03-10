<?php
namespace Tests\Unit;

use Tests\TestCase;
use App\Services\WaterTrapService;
use App\Exceptions\InvalidWaterTrapInputException;

class WaterTrapServiceTest extends TestCase
{
    public function test_calculate_accumulated_water()
    {
        $service = new WaterTrapService();
        $heights = [7, 10, 2, 5, 13, 3, 4, 1, 5, 9];
        $result = $service->calculate($heights);
        $this->assertEquals(36, $result);
    }

    public function test_empty_input_throws_exception()
    {
        $this->expectException(InvalidWaterTrapInputException::class);
        $service = new WaterTrapService();
        $service->calculate([]);
    }
}
