<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesCurrentUnit;
use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    use ResolvesCurrentUnit;

    public function __construct(private ReportService $reportService) {}

    public function charts(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        return response()->json($this->reportService->getCharts($unit, $from, $to));
    }

    public function report(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $type = $request->query('type', 'all_attendances');
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        return response()->json($this->reportService->getReport($unit, $type, $from, $to));
    }
}
