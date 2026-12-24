<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Recap;
use App\Models\RecapDivision;
use App\Service\RecapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class RecapController extends Controller
{

    public function export(Request $request, RecapService $recapService)
    {
        try {
            $recap = $recapService->export(
                $request->user()->id
            );

            return response()->json([
                'message' => 'Rekap berhasil dibuat.',
                'data' => $recap,
            ], 201);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Terjadi kesalahan saat membuat rekap.',
            ], 500);
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $recaps = Recap::with([
            'user:id,name',
            'recapDivisions.division:id,name'
        ])
            ->latest('exported_at')
            ->get();

        return response()->json([
            'message' => 'Riwayat rekap berhasil diambil',
            'data' => $recaps
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Recap $recap)
    {
        $recap->load([
            'user:id,name',
            'recapDivisions.division:id,name',
            'recapDivisions.recapReports.report',
        ]);

        return response()->json([
            'message' => 'Detail rekap berhasil diambil.',
            'data' => $recap,
        ]);
    }

    public function download(RecapDivision $recapDivision)
    {
        // Pastikan relasi division tersedia
        $recapDivision->load('division');

        // Ambil lokasi file dari database
        $filePath = $recapDivision->file_path;

        // Periksa apakah file benar-benar tersedia
        if (!Storage::disk('local')->exists($filePath)) {
            return response()->json([
                'message' => 'File rekap tidak ditemukan.',
            ], 404);
        }

        // Buat nama file yang akan diunduh
        $divisionName = Str::slug($recapDivision->division->name);

        $fileName = "rekap-{$divisionName}-{$recapDivision->recap_id}.xlsx";

        // Kirim file sebagai download
        return Storage::disk('local')->download(
            $filePath,
            $fileName
        );
    }
}
