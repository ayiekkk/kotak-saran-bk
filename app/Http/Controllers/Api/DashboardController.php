<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Recap;
use App\Models\Report;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'period' => ['nullable', 'in:30,custom'],
            'start_date' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d'],
            'end_date' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);

        // Periode default: 30 hari terakhir termasuk hari ini.
        if (($validated['period'] ?? '30') === 'custom') {
            $startDate = Carbon::parse($validated['start_date'])->startOfDay();
            $endDate = Carbon::parse($validated['end_date'])->endOfDay();
        } else {
            $startDate = now()->subDays(29)->startOfDay();
            $endDate = now()->endOfDay();
        }

        // ======================================
        // TOTAL KESELURUHAN
        // ======================================

        $summary = [
            'pending' => Report::where('status', 'pending')->count(),
            'accepted' => Report::where('status', 'accepted')->count(),
            'archived' => Report::where('status', 'archived')->count(),
            'recap' => Recap::count(),
        ];

        // ======================================
        // RINGKASAN STATUS BERDASARKAN PERIODE
        // ======================================

        $reportStats = Report::query()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $reportStats = [
            [
                'status' => 'pending',
                'label' => 'Pending',
                'total' => (int) ($reportStats['pending'] ?? 0),
            ],
            [
                'status' => 'accepted',
                'label' => 'Accepted',
                'total' => (int) ($reportStats['accepted'] ?? 0),
            ],
            [
                'status' => 'archived',
                'label' => 'Archived',
                'total' => (int) ($reportStats['archived'] ?? 0),
            ],
        ];

        // ======================================
        // STATISTIK DIVISI BERDASARKAN PERIODE
        // ======================================

        $divisionStats = Division::query()
            ->leftJoin('reports', function ($join) use ($startDate, $endDate) {
                $join->on('divisions.id', '=', 'reports.division_id')
                    ->whereBetween('reports.created_at', [$startDate, $endDate]);
            })
            ->select('divisions.id', 'divisions.name')
            ->selectRaw('COUNT(reports.id) as total')
            ->groupBy('divisions.id', 'divisions.name')
            ->orderByDesc('total')
            ->get();

        $totalDivisionReports = $divisionStats->sum('total');

        $divisionStats = $divisionStats->map(function ($division) use ($totalDivisionReports) {
            return [
                'id' => $division->id,
                'name' => $division->name,
                'total' => (int) $division->total,
                'percentage' => $totalDivisionReports > 0
                    ? round(($division->total / $totalDivisionReports) * 100, 1)
                    : 0,
            ];
        });

        // ======================================
        // AKTIVITAS LAPORAN TERBARU
        // ======================================

        $recentReports = Report::with('division:id,name')
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($report) {
                return [
                    'type' => 'report',
                    'id' => $report->id,
                    'title' => 'Laporan baru masuk',
                    'description' => 'Dari divisi ' . ($report->division?->name ?? 'Tidak diketahui'),
                    'created_at' => $report->created_at,
                ];
            });

        // ======================================
        // AKTIVITAS REKAP TERBARU
        // ======================================

        $recentRecaps = Recap::with('user:id,name')
            ->latest('exported_at')
            ->take(5)
            ->get()
            ->map(function ($recap) {
                return [
                    'type' => 'recap',
                    'id' => $recap->id,
                    'title' => 'Rekap baru dibuat',
                    'description' => 'Rekap oleh ' . ($recap->user?->name ?? 'Tidak diketahui'),
                    'created_at' => $recap->exported_at,
                ];
            });

        $recentActivities = $recentReports
            ->concat($recentRecaps)
            ->sortByDesc('created_at')
            ->take(7)
            ->values();

        return response()->json([
            'message' => 'Data dashboard berhasil diambil.',
            'data' => [
                'summary' => $summary,
                'report_stats' => $reportStats,
                'division_stats' => $divisionStats,
                'recent_activities' => $recentActivities,
                'period' => [
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                ],
            ],
        ]);
    }
}