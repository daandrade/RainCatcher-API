<?php
namespace App\Services;

use App\Exceptions\InvalidWaterTrapInputException;

class WaterTrapService
{
    public function calculate(array $heights): int
    {
        if (empty($heights)) {
            throw new InvalidWaterTrapInputException();
        }

        $n = count($heights);
        $leftMax = array_fill(0, $n, 0);
        $rightMax = array_fill(0, $n, 0);
        $leftMax[0] = $heights[0];

        for ($i = 1; $i < $n; $i++) {
            $leftMax[$i] = max($leftMax[$i - 1], $heights[$i]);
        }

        $rightMax[$n - 1] = $heights[$n - 1];
        for ($i = $n - 2; $i >= 0; $i--) {
            $rightMax[$i] = max($rightMax[$i + 1], $heights[$i]);
        }

        $accumulatedWater = 0;
        for ($i = 0; $i < $n; $i++) {
            $accumulatedWater += min($leftMax[$i], $rightMax[$i]) - $heights[$i];
        }

        return $accumulatedWater;
    }
}
