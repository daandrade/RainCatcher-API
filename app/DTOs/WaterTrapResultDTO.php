<?php
namespace App\DTOs;

class WaterTrapResultDTO
{
    public function __construct(
        public readonly int $accumulatedWater
    ) {}
}
