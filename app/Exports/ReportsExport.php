<?php

namespace App\Exports;

use App\Models\Report;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

class ReportsExport implements
    FromCollection,
    WithHeadings,
    WithColumnWidths,
    WithCustomStartCell,
    WithEvents
{
    public function __construct(
        private $reports
    ) {}

    public function collection(): Collection
    {
        return $this->reports->values()->map(function (Report $report, $index) {
            return [
                'no' => $index + 1,
                'id' => $report->id,
                'title' => $report->title ?? '-',
                'description' => $report->description,
                'division' => $report->division->name,
                'created_at' => $report->created_at->format('d/m/Y H:i'),
            ];
        });
    }

    public function headings(): array
    {
        return [
            'No',
            'ID',
            'Judul',
            'Deskripsi',
            'Divisi',
            'Tanggal Laporan',
        ];
    }

    public function startCell(): string
    {
        return 'A5';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 8,
            'B' => 10,
            'C' => 25,
            'D' => 55,
            'E' => 20,
            'F' => 22,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $lastRow = $sheet->getHighestRow();

                // Judul laporan
                $sheet->mergeCells('A1:F1');
                $sheet->setCellValue(
                    'A1',
                    'REKAPITULASI LAPORAN KOTAK SARAN BK'
                );

                $sheet->getStyle('A1:F1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 16,
                        'color' => ['rgb' => '1E3A5F'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                $sheet->getRowDimension(1)->setRowHeight(30);

                // Informasi divisi
                $division = $this->reports->first()?->division?->name ?? '-';

                $sheet->mergeCells('A2:F2');
                $sheet->setCellValue('A2', 'Divisi: ' . $division);

                $sheet->getStyle('A2:F2')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 11,
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                    ],
                ]);

                // Tanggal rekap
                $sheet->mergeCells('A3:F3');
                $sheet->setCellValue(
                    'A3',
                    'Tanggal Rekap: ' . now()->format('d/m/Y H:i')
                );

                $sheet->getStyle('A3:F3')->applyFromArray([
                    'font' => [
                        'italic' => true,
                        'size' => 10,
                        'color' => ['rgb' => '666666'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                    ],
                ]);

                // Header tabel
                $sheet->getStyle('A5:F5')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => 'FFFFFF'],
                        'size' => 11,
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '1E3A5F'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                ]);

                $sheet->getRowDimension(5)->setRowHeight(28);

                // Border seluruh tabel
                $sheet->getStyle("A5:F{$lastRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'D1D5DB'],
                        ],
                    ],
                ]);

                // Format isi tabel
                if ($lastRow >= 6) {
                    $sheet->getStyle("A6:F{$lastRow}")->applyFromArray([
                        'alignment' => [
                            'vertical' => Alignment::VERTICAL_TOP,
                        ],
                    ]);

                    $sheet->getStyle("A6:B{$lastRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    $sheet->getStyle("D6:D{$lastRow}")
                        ->getAlignment()
                        ->setWrapText(true);

                    // Warna selang-seling
                    for ($row = 6; $row <= $lastRow; $row++) {
                        if ($row % 2 === 0) {
                            $sheet->getStyle("A{$row}:F{$row}")
                                ->getFill()
                                ->setFillType(Fill::FILL_SOLID);

                            $sheet->getStyle("A{$row}:F{$row}")
                                ->getFill()
                                ->getStartColor()
                                ->setRGB('F1F5F9');
                        }
                    }
                }

                // Filter tabel
                $sheet->setAutoFilter("A5:F{$lastRow}");

                // Freeze header
                $sheet->freezePane('A6');
            },
        ];
    }
}
