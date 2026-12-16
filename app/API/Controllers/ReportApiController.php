<?php

namespace App\API\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Ip;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ReportApiController extends Controller
{
    public function ips(Request $request)
    {
        try {
            // Ограничиваем диапазон: от 1 до 30 дней
            $days = (int) $request->query('days', 7);
            $days = max(1, min($days, 30));

            $startDate = Carbon::now()->subDays($days - 1)->startOfDay();
            $endDate   = Carbon::now()->endOfDay();

            // Считаем количество записей Ip по дням одним запросом
            $rows = Ip::whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
                ->groupBy('day')
                ->orderBy('day')
                ->get()
                ->pluck('total', 'day');

            // Заполняем пропущенные дни нулями, чтобы график не "рвался"
            $labels = [];
            $counts = [];
            for ($i = 0; $i < $days; $i++) {
                $day = $startDate->copy()->addDays($i)->format('Y-m-d');
                $labels[] = $startDate->copy()->addDays($i)->format('d.m');
                $counts[] = (int) ($rows[$day] ?? 0);
            }

            return response()->json([
                'days'   => $labels,
                'counts' => $counts,
            ]);

        } catch (\Exception $e) {
            Log::channel('error_file')->error(
                'Ошибка в ReportApiController@ips: ' . $e->getMessage(),
                ['exception_class' => get_class($e)]
            );

            return response()->json([
                'error' => 'Не удалось загрузить данные отчёта',
            ], 500);
        }
    }
}
