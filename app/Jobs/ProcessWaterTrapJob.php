<?php
namespace App\Jobs;

use App\Services\WaterTrapService;
use App\DTOs\WaterTrapResultDTO;

class ProcessWaterTrapJob extends Job
{
    public function __construct(
        private readonly array $heights
    ) {}

    public function handle(WaterTrapService $service)
    {
        $result = $service->calculate($this->heights);
        $dto = new WaterTrapResultDTO($result);
        logger()->info("Water trapped: {$dto->accumulatedWater}");
    }
}
