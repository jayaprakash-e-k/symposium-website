<?php

namespace App\Services\Reports;

use App\Exports\ExportFormat;
use App\Exports\Reports\ReportExport;
use App\Mail\Support\Theme;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Spreadsheet (XLSX workbook or flat CSV, formula-safe) and branded PDF exports of a report.
 */
class ReportExporter
{
    public function __construct(private Theme $theme) {}

    /**
     * @param  array{stats: list<array<string, mixed>>, charts: list<array<string, mixed>>, tables: list<array<string, mixed>>}  $data
     */
    public function workbook(Report $report, ReportScope $scope, array $data, ExportFormat $format = ExportFormat::Xlsx): ReportExport
    {
        return (new ReportExport($report, $scope, $data))->as($format);
    }

    /**
     * @param  array{stats: list<array<string, mixed>>, charts: list<array<string, mixed>>, tables: list<array<string, mixed>>}  $data
     */
    public function spreadsheet(Report $report, ReportScope $scope, array $data, ExportFormat $format = ExportFormat::Xlsx): BinaryFileResponse
    {
        return $this->workbook($report, $scope, $data, $format)->download();
    }

    /**
     * @param  array{stats: list<array<string, mixed>>, charts: list<array<string, mixed>>, tables: list<array<string, mixed>>}  $data
     */
    public function pdfHtml(Report $report, ReportScope $scope, array $data): string
    {
        return view('pdf.reports.report', $this->pdfViewData($report, $scope, $data))->render();
    }

    /**
     * @param  array{stats: list<array<string, mixed>>, charts: list<array<string, mixed>>, tables: list<array<string, mixed>>}  $data
     */
    public function pdfString(Report $report, ReportScope $scope, array $data): string
    {
        return Pdf::loadView('pdf.reports.report', $this->pdfViewData($report, $scope, $data))
            ->setPaper('a4', $report->landscape() ? 'landscape' : 'portrait')
            ->setOption(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false, 'defaultFont' => 'DejaVu Sans'])
            ->addInfo(['Title' => $report->title()])
            ->output();
    }

    /**
     * @param  array{stats: list<array<string, mixed>>, charts: list<array<string, mixed>>, tables: list<array<string, mixed>>}  $data
     */
    public function pdf(Report $report, ReportScope $scope, array $data): StreamedResponse
    {
        $pdf = $this->pdfString($report, $scope, $data);

        return response()->streamDownload(fn () => print ($pdf), $this->filename($report, 'pdf'), ['Content-Type' => 'application/pdf']);
    }

    /**
     * @param  array{stats: list<array<string, mixed>>, charts: list<array<string, mixed>>, tables: list<array<string, mixed>>}  $data
     * @return array<string, mixed>
     */
    private function pdfViewData(Report $report, ReportScope $scope, array $data): array
    {
        return [
            'report' => $report,
            'scopeLabel' => $scope->describe(),
            'data' => $data,
            'theme' => $this->theme,
            'documentTitle' => $report->title(),
            'logo' => $this->theme->logoDataUri('symposium'),
        ];
    }

    private function filename(Report $report, string $extension): string
    {
        return Str::slug($report->title()).'-'.now()->format('Y-m-d-His').'.'.$extension;
    }
}
