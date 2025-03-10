<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\WaterTrapService;
use App\DTOs\WaterTrapResultDTO;
use App\Jobs\ProcessWaterTrapJob;

class WaterTrapController extends Controller
{
    public function __construct(private WaterTrapService $waterTrapService) {}

    /**
     * @OA\Post(
     *     path="/api/water-trap",
     *     summary="Calculate trapped water amount",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"heights"},
     *             @OA\Property(property="heights", type="array", @OA\Items(type="integer"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *             @OA\Property(property="accumulated_water", type="integer")
     *         )
     *     )
     * )
     */
    public function calculate(Request $request)
    {
        $validated = $request->validate([
            'heights' => 'required|array|min:1',
            'heights.*' => 'required|integer|min:0'
        ]);

        $result = $this->waterTrapService->calculate($validated['heights']);

        dispatch(new ProcessWaterTrapJob($validated['heights']));

        return response()->json(new WaterTrapResultDTO($result));
    }
}
