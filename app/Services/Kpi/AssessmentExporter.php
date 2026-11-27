<?php

namespace App\Services\Kpi;

use App\Models\KpiAssessment;
use App\Models\KpiPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AssessmentExporter
{
    public function __construct(private readonly ScoreCalculator $scoreCalculator)
    {
    }

    public function exportKaryawan(KpiAssessment $assessment): BinaryFileResponse
    {
        $assessment->loadMissing($this->relasiExport());

        $template = $assessment->template;
        if (! $template) {
            throw new KpiExportException('Template KPI untuk penilaian ini tidak ditemukan.');
        }

        $workbookPath = $this->templatePath($assessment);
        $spreadsheet = IOFactory::load($workbookPath);
        $sheet = $spreadsheet->getSheetByName((string) $template->sumber_sheet);

        if (! $sheet) {
            $this->logTemplateError('Sheet cetakan KPI tidak ditemukan.', $assessment, [
                'sumber_file' => $template->sumber_file,
                'sumber_sheet' => $template->sumber_sheet,
            ]);

            throw new KpiExportException('Sheet cetakan KPI tidak ditemukan. Periksa konfigurasi template KPI.');
        }

        for ($index = $spreadsheet->getSheetCount() - 1; $index >= 0; $index--) {
            if ($spreadsheet->getSheet($index) !== $sheet) {
                $spreadsheet->removeSheetByIndex($index);
            }
        }

        $spreadsheet->setActiveSheetIndex(0);

        foreach ($template->indicators as $indicator) {
            if ($indicator->excel_row === null || $indicator->excel_row < 1) {
                $this->logTemplateError('Indikator KPI tidak memiliki baris Excel.', $assessment, [
                    'indicator_id' => $indicator->getKey(),
                    'indicator_nama' => $indicator->nama,
                ]);

                throw new KpiExportException(
                    "Indikator \"{$indicator->nama}\" belum memiliki pemetaan baris pada cetakan Excel."
                );
            }
        }

        $valueColumn = $template->model === 'A' ? 'H' : 'K';
        foreach ($template->indicators as $indicator) {
            $row = (int) $indicator->excel_row;
            $valueCell = $valueColumn.$row;
            if (! $this->isInputCellWritable($sheet, $valueCell, $template->model)) {
                Log::warning('Nilai indikator KPI dilewati karena sel berisi rumus, judul, atau baris total.', [
                    'assessment_id' => $assessment->getKey(),
                    'indicator_id' => $indicator->getKey(),
                    'cell' => $valueCell,
                ]);
                continue;
            }

            $sheet->setCellValue($valueCell, null);
        }

        $scores = $assessment->scores->keyBy('indicator_id');
        foreach ($template->indicators as $indicator) {
            $row = (int) $indicator->excel_row;
            $valueCell = $valueColumn.$row;
            $score = $scores->get($indicator->getKey());

            if ($score?->nilai !== null && $this->isInputCellWritable($sheet, $valueCell, $template->model)) {
                $this->setNumericCell($sheet, $valueCell, (float) $score->nilai);
            }

            if ($score?->catatan && $this->isInputCellWritable($sheet, $valueCell, $template->model)) {
                $sheet->removeComment($valueCell);
                $sheet->getComment($valueCell)
                    ->setAuthor('HRIS')
                    ->getText()
                    ->createTextRun((string) $score->catatan);
            }

            if (
                $template->model === 'A'
                && stripos((string) $indicator->nama, 'job description') !== false
                && $indicator->bobot !== null
                && $this->isInputCellWritable($sheet, 'G'.$row, $template->model)
                && $this->cellIsEmpty($sheet, 'G'.$row)
            ) {
                $this->setNumericCell($sheet, 'G'.$row, (float) $indicator->bobot);
            }
        }

        if ($template->model === 'A') {
            $this->isiIdentitasModelA($sheet, $assessment);
        } elseif ($template->model === 'B') {
            $this->isiIdentitasModelB($sheet, $assessment);
            $this->setTextIfNotFormula(
                $sheet,
                'J4',
                'PERIODE PENILAIAN : '.($assessment->period?->nama ?? '-'),
                $assessment
            );
        } else {
            throw new KpiExportException('Model template KPI tidak valid.');
        }

        $this->isiInfoPeriodeStatus($sheet, $assessment, $template->model);
        $filename = $this->namaFileKaryawan($assessment);

        return $this->download($spreadsheet, $filename, false);
    }

    public function exportRekap(KpiPeriod $periode, array $filter): BinaryFileResponse
    {
        $rows = [];
        $namaBlok = [];
        $query = KpiAssessment::query()
            ->where('period_id', $periode->getKey())
            ->with($this->relasiExport());

        if (($filter['status'] ?? 'submitted') !== 'all') {
            $query->where('status', $filter['status'] ?? 'submitted');
        }

        if (! empty($filter['bagian'])) {
            $query->whereHas('karyawan', fn (Builder $builder) => $builder->where('bagian', $filter['bagian']));
        }

        if (! empty($filter['penilai'])) {
            [$jenisPenilai, $penilaiId] = explode(':', $filter['penilai'], 2);
            $query->where(
                $jenisPenilai === 'user' ? 'atasan_user_id' : 'atasan_auth_id',
                (int) $penilaiId
            );
        }

        if (! empty($filter['q'])) {
            $search = $filter['q'];
            $query->whereHas('karyawan', function (Builder $builder) use ($search) {
                $builder->where('nama', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('pin', 'like', "%{$search}%");
            });
        }

        $query->chunkById(200, function ($assessments) use (&$rows, &$namaBlok): void {
            foreach ($assessments as $assessment) {
                $hasil = $assessment->status === 'final'
                    ? [
                        'skor_akhir' => $assessment->skor_akhir,
                        'predikat' => $assessment->predikat,
                        'per_blok' => $this->scoreCalculator->hitung($assessment)['per_blok'],
                    ]
                    : $this->scoreCalculator->hitung($assessment);

                $scoresBlok = [];
                foreach ($hasil['per_blok'] as $blok) {
                    $namaBlok[$blok['nama']] = true;
                    $scoresBlok[$blok['nama']] = $blok['skor'];
                }

                $employee = $assessment->karyawan;
                $rows[] = [
                    'nama' => $employee?->nama ?: '-',
                    'nip' => $employee?->nip ?: ($employee?->pin ?: '-'),
                    'jabatan' => $employee?->job_title ?: '-',
                    'bagian' => $employee?->bagian ?: '-',
                    'template' => $assessment->template?->nama ?: '-',
                    'penilai' => $this->namaPenilai($assessment),
                    'status' => $this->labelStatus($assessment->status)
                        .($assessment->status === 'final' ? '' : ' (SEMENTARA)'),
                    'skor_akhir' => $hasil['skor_akhir'],
                    'predikat' => $hasil['predikat'] ?: '-',
                    'skor_blok' => $scoresBlok,
                    'submitted_at' => $assessment->submitted_at?->format('d/m/Y H:i') ?: '-',
                    'finalized_at' => $assessment->finalized_at?->format('d/m/Y H:i') ?: '-',
                ];
            }
        });

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap');
        $blockNames = array_keys($namaBlok);
        $headers = [
            'Nama Karyawan',
            'NIP / PIN',
            'Jabatan',
            'Bagian',
            'Template',
            'Penilai',
            'Status',
            'Skor Akhir (0-100)',
            'Predikat',
            ...array_map(fn (string $name) => "Skor: {$name}", $blockNames),
            'Tanggal Kirim',
            'Tanggal Final',
        ];
        $this->tulisHeader($sheet, $headers);

        $rowNumber = 2;
        foreach ($rows as $row) {
            $values = [
                $row['nama'],
                $row['nip'],
                $row['jabatan'],
                $row['bagian'],
                $row['template'],
                $row['penilai'],
                $row['status'],
                $row['skor_akhir'],
                $row['predikat'],
            ];
            foreach ($blockNames as $blockName) {
                $values[] = $row['skor_blok'][$blockName] ?? null;
            }
            $values[] = $row['submitted_at'];
            $values[] = $row['finalized_at'];

            foreach ($values as $index => $value) {
                $cell = Coordinate::stringFromColumnIndex($index + 1).$rowNumber;
                $isScoreColumn = $index === 7 || ($index >= 9 && $index < 9 + count($blockNames));
                if ($isScoreColumn && $value !== null && $value !== '') {
                    $this->setNumericCell($sheet, $cell, (float) $value);
                } else {
                    $this->setTextCell($sheet, $cell, (string) ($value ?? ''));
                }
            }
            $rowNumber++;
        }

        $filename = 'Rekap_KPI_'.$this->bagianNamaFile($periode->nama).'.xlsx';

        return $this->download($spreadsheet, $filename);
    }

    private function templatePath(KpiAssessment $assessment): string
    {
        $template = $assessment->template;
        $filename = (string) $template?->sumber_file;
        $directory = realpath(storage_path('app/kpi-templates'));
        $path = $directory ? realpath($directory.DIRECTORY_SEPARATOR.$filename) : false;

        if (
            $filename === ''
            || basename($filename) !== $filename
            || str_contains($filename, '\\')
            || ! $directory
            || ! $path
            || ! str_starts_with($path, $directory.DIRECTORY_SEPARATOR)
            || ! is_file($path)
        ) {
            $this->logTemplateError('File cetakan KPI tidak ditemukan.', $assessment, [
                'sumber_file' => $template?->sumber_file,
            ]);

            throw new KpiExportException('File cetakan KPI tidak ditemukan. Periksa file template di storage/app/kpi-templates.');
        }

        return $path;
    }

    private function isiIdentitasModelA(Worksheet $sheet, KpiAssessment $assessment): void
    {
        $employee = $assessment->karyawan;
        $values = [
            5 => $employee?->nama ?: '-',
            6 => $employee?->nip ?: ($employee?->pin ?: '-'),
            7 => $employee?->departemen ?: ($employee?->bagian ?: '-'),
            8 => $employee?->job_title ?: '-',
        ];
        $labels = [
            5 => 'NAMA',
            6 => 'NIK',
            7 => 'DEPARTMENT',
            8 => 'JABATAN',
        ];

        foreach ($values as $row => $value) {
            if ($this->normalisasiLabel($this->teksCell($sheet, "B{$row}")) !== $labels[$row]) {
                continue;
            }

            $this->setTextIfNotFormula($sheet, "D{$row}", ': '.$value, $assessment);
        }
    }

    private function isiIdentitasModelB(Worksheet $sheet, KpiAssessment $assessment): void
    {
        $employee = $assessment->karyawan;
        $supervisor = $assessment->atasanUser;
        $values = [
            'D5' => $employee?->nama ?: '-',
            'D6' => $employee?->nip ?: ($employee?->pin ?: '-'),
            'D7' => $employee?->job_title ?: '-',
            'D8' => $employee?->bagian ?: ($employee?->departemen ?: '-'),
            'H5' => $supervisor?->nama ?: ($assessment->atasanAuth?->name ?: '-'),
        ];
        if ($supervisor) {
            $values += [
                'H6' => $supervisor->nip ?: ($supervisor->pin ?: '-'),
                'H7' => $supervisor->job_title ?: '-',
                'H8' => $supervisor->bagian ?: ($supervisor->departemen ?: '-'),
            ];
        }

        foreach ($values as $cell => $value) {
            $this->setTextIfNotFormula($sheet, $cell, (string) $value, $assessment);
        }
    }

    private function teksCell(Worksheet $sheet, string $cell): string
    {
        $value = $sheet->getCell($cell)->getValue();

        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function normalisasiLabel(string $label): string
    {
        return preg_replace('/[^A-Z]/', '', Str::upper($label)) ?? '';
    }

    private function isiInfoPeriodeStatus(Worksheet $sheet, KpiAssessment $assessment, string $model): void
    {
        $status = [
            'draft' => 'Draft',
            'submitted' => 'Dikirim',
            'returned' => 'Dikembalikan',
            'final' => 'Final',
        ][$assessment->status] ?? ucfirst($assessment->status);

        foreach ([9 => ['Periode', $assessment->period?->nama ?: '-'], 10 => ['Status', $status]] as $row => [$label, $value]) {
            $cells = $model === 'A' ? ["B{$row}", "D{$row}"] : ["B{$row}", "C{$row}", "D{$row}"];
            $occupied = array_values(array_filter($cells, fn (string $cell) => ! $this->cellIsEmpty($sheet, $cell)));

            if ($occupied !== []) {
                Log::warning('Informasi periode/status KPI dilewati karena sel cetakan sudah terisi.', [
                    'assessment_id' => $assessment->getKey(),
                    'row' => $row,
                    'cells' => $occupied,
                ]);
                continue;
            }

            foreach ($cells as $cell) {
                if ($sheet->getCell($cell)->getDataType() === DataType::TYPE_FORMULA) {
                    $occupied[] = $cell;
                }
            }

            if ($occupied !== []) {
                Log::warning('Informasi periode/status KPI dilewati karena sel cetakan berisi rumus.', [
                    'assessment_id' => $assessment->getKey(),
                    'row' => $row,
                    'cells' => $occupied,
                ]);
                continue;
            }

            $sheet->duplicateStyle($sheet->getStyle('B5'), "B{$row}");
            $this->setTextCell($sheet, "B{$row}", $label);

            if ($model === 'A') {
                $sheet->duplicateStyle($sheet->getStyle('D5'), "D{$row}");
                $this->setTextCell($sheet, "D{$row}", ': '.$value);
                continue;
            }

            $sheet->duplicateStyle($sheet->getStyle('C5'), "C{$row}");
            $sheet->duplicateStyle($sheet->getStyle('D5'), "D{$row}");
            $this->setTextCell($sheet, "C{$row}", ':');
            $this->setTextCell($sheet, "D{$row}", (string) $value);
        }
    }

    private function isInputCellWritable(Worksheet $sheet, string $cell, string $model): bool
    {
        $excelCell = $sheet->getCell($cell);
        if ($excelCell->getDataType() === DataType::TYPE_FORMULA) {
            return false;
        }

        if ($this->normalisasiLabel(is_scalar($excelCell->getValue()) ? (string) $excelCell->getValue() : '') === 'SCORE') {
            return false;
        }

        return $model !== 'A' || ! $this->isTotalRow($sheet, (int) Coordinate::coordinateFromString($cell)[1]);
    }

    private function isTotalRow(Worksheet $sheet, int $row): bool
    {
        foreach ($sheet->getCellCollection()->getCoordinates() as $coordinate) {
            [, $cellRow] = Coordinate::coordinateFromString($coordinate);
            if ((int) $cellRow !== $row) {
                continue;
            }

            $value = $sheet->getCell($coordinate)->getValue();
            if (is_string($value) && preg_match('/^TOTAL(?:\s+SCORE)?$/i', trim($value))) {
                return true;
            }
        }

        return false;
    }

    private function cellIsEmpty(Worksheet $sheet, string $cell): bool
    {
        $value = $sheet->getCell($cell)->getValue();

        return $value === null || (is_string($value) && trim($value) === '');
    }

    private function setTextIfNotFormula(Worksheet $sheet, string $cell, string $value, KpiAssessment $assessment): void
    {
        if ($sheet->getCell($cell)->getDataType() === DataType::TYPE_FORMULA) {
            Log::warning('Identitas KPI dilewati karena sel cetakan berisi rumus.', [
                'assessment_id' => $assessment->getKey(),
                'cell' => $cell,
            ]);

            return;
        }

        $this->setTextCell($sheet, $cell, $value);
    }

    private function tulisHeader(Worksheet $sheet, array $headers): void
    {
        foreach ($headers as $index => $header) {
            $cell = Coordinate::stringFromColumnIndex($index + 1).'1';
            $this->setTextCell($sheet, $cell, (string) $header);
        }
        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastColumn}1")->getFont()->setBold(true);
        $sheet->freezePane('A2');
    }

    private function namaPenilai(KpiAssessment $assessment): string
    {
        return $assessment->atasanUser?->nama
            ?: $assessment->atasanAuth?->name
            ?: '-';
    }

    private function labelStatus(string $status): string
    {
        return [
            'draft' => 'Draf',
            'submitted' => 'Dikirim',
            'returned' => 'Dikembalikan',
            'final' => 'Final',
        ][$status] ?? ucfirst($status);
    }

    private function namaFileKaryawan(KpiAssessment $assessment): string
    {
        $employee = $assessment->karyawan;
        $nip = $employee?->nip ?: ($employee?->pin ?: 'tanpa-nip');

        return 'KPI_'.$this->bagianNamaFile($assessment->period?->nama ?: 'periode')
            .'_'.$this->bagianNamaFile($nip)
            .'_'.$this->bagianNamaFile($employee?->nama ?: 'karyawan')
            .'.xlsx';
    }

    private function bagianNamaFile(string $value): string
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', Str::ascii($value)) ?? '';
        $safe = trim($safe, '._-');

        return $safe !== '' ? $safe : 'tanpa-data';
    }

    private function setTextCell(Worksheet $sheet, string $cell, string $value): void
    {
        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
    }

    private function setNumericCell(Worksheet $sheet, string $cell, float $value): void
    {
        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_NUMERIC);
    }

    private function logTemplateError(string $message, KpiAssessment $assessment, array $context = []): void
    {
        Log::error($message, [
            'assessment_id' => $assessment->getKey(),
            'template_id' => $assessment->template_id,
            ...$context,
        ]);
    }

    private function download(
        Spreadsheet $spreadsheet,
        string $filename,
        bool $preCalculateFormulas = true
    ): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'kpi-export-');
        if ($path === false) {
            throw new KpiExportException('File sementara untuk ekspor KPI tidak dapat dibuat.');
        }

        try {
            $writer = new Xlsx($spreadsheet);
            if (! $preCalculateFormulas) {
                $writer->setPreCalculateFormulas(false);
            }
            $writer->save($path);
        } catch (\Throwable $exception) {
            if (is_file($path)) {
                unlink($path);
            }
            throw $exception;
        }

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    private function relasiExport(): array
    {
        return [
            'karyawan',
            'period',
            'template.blocks.groups.indicators',
            'template.blocks.indicators',
            'template.indicators',
            'scores',
            'atasanUser',
            'atasanAuth.karyawan',
        ];
    }
}
