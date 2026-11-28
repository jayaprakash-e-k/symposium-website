<?php

namespace Tests\Feature\Admin;

use App\Actions\ImportParticipants;
use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Exports\Concerns\SanitisesCells;
use App\Exports\EventRegistrationsExport;
use App\Exports\ExportFormat;
use App\Exports\ParticipantsExport;
use App\Exports\ParticipantsImportTemplate;
use App\Exports\PaymentsExport;
use App\Exports\Reports\ReportExport;
use App\Exports\SpreadsheetExport;
use App\Filament\Resources\Participants\Pages\ListParticipants;
use App\Models\EventRegistration;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\User;
use App\Services\Reports\OverviewReport;
use App\Services\Reports\ReportExporter;
use App\Services\Reports\ReportScope;
use App\Settings\RegionalSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->superAdmin()->create());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function formulaCells(): array
    {
        return [
            'equals' => ['=HYPERLINK("http://evil")', "'=HYPERLINK(\"http://evil\")"],
            'plus' => ['+91 99999', "'+91 99999"],
            'minus' => ['-2+3', "'-2+3"],
            'at' => ['@SUM(A1)', "'@SUM(A1)"],
            'tab' => ["\t=1", "'\t=1"],
            'carriage return' => ["\r=1", "'\r=1"],
            'plain' => ['Alice', 'Alice'],
        ];
    }

    #[DataProvider('formulaCells')]
    public function test_csv_cells_that_start_a_formula_are_neutralised(string $input, string $expected): void
    {
        $sanitiser = new class
        {
            use SanitisesCells;
        };

        $this->assertSame($expected, $sanitiser::neutralise($input));
    }

    private function load(string $binary, string $extension = 'xlsx'): Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'export').'.'.$extension;
        file_put_contents($path, $binary);

        try {
            return IOFactory::load($path);
        } finally {
            @unlink($path);
        }
    }

    public function test_xlsx_participants_export_writes_formulas_as_text_with_styled_header_and_real_dates(): void
    {
        $participant = Participant::factory()->create([
            'user_id' => User::factory()->create(['name' => '=HYPERLINK("http://evil","x")', 'phone' => '0987654321']),
            'college_roll_no' => '007',
        ]);

        $sheet = $this->load(Excel::raw(new ParticipantsExport(Participant::query()), ExcelWriter::XLSX))->getActiveSheet();

        $this->assertSame(['ID', 'Name', 'Email'], [$sheet->getCell('A1')->getValue(), $sheet->getCell('B1')->getValue(), $sheet->getCell('C1')->getValue()]);
        $this->assertTrue($sheet->getStyle('A1')->getFont()->getBold());
        $this->assertSame('A2', $sheet->getFreezePane());

        $name = $sheet->getCell('B2');
        $this->assertSame(DataType::TYPE_STRING, $name->getDataType());
        $this->assertSame('=HYPERLINK("http://evil","x")', $name->getValue());
        $this->assertFalse($name->isFormula());
        $this->assertSame('0987654321', $sheet->getCell('D2')->getValue());
        $this->assertSame('007', $sheet->getCell('I2')->getValue());
        $this->assertSame('No', $sheet->getCell('J2')->getValue());

        $registered = $sheet->getCell('K2');
        $this->assertIsNumeric($registered->getValue());
        $this->assertTrue(ExcelDate::isDateTime($registered));
        $this->assertSame($participant->created_at->format('Y-m-d H:i'), ExcelDate::excelToDateTimeObject($registered->getValue())->format('Y-m-d H:i'));
    }

    public function test_csv_export_has_a_bom_and_neutralised_formulas(): void
    {
        Participant::factory()->create(['user_id' => User::factory()->create(['name' => '=cmd|calc'])]);

        $csv = Excel::raw((new ParticipantsExport(Participant::query()))->as(ExportFormat::Csv), ExcelWriter::CSV);

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=cmd|calc", $csv);
        $this->assertStringNotContainsString(',"=cmd', $csv);
    }

    public function test_payment_amounts_are_numbers_in_the_configured_currency(): void
    {
        $participant = Participant::factory()->create();
        $payment = new Payment(['participant_id' => $participant->id, 'purpose' => PaymentPurpose::RegistrationFee, 'amount' => 25050, 'currency' => 'INR', 'method' => PaymentMethod::Onspot]);
        $payment->payable()->associate($participant);
        $payment->forceFill(['status' => PaymentStatus::Paid, 'paid_at' => now()])->save();

        $sheet = $this->load(Excel::raw(new PaymentsExport(Payment::query()), ExcelWriter::XLSX))->getActiveSheet();

        $this->assertSame('Amount (INR)', $sheet->getCell('E1')->getValue());
        $this->assertEqualsWithDelta(250.5, $sheet->getCell('E2')->getValue(), 0.001);
        $this->assertStringContainsString('₹', $sheet->getStyle('E2')->getNumberFormat()->getFormatCode());
        $this->assertSame('Paid', $sheet->getCell('G2')->getValue());

        $payment->forceFill(['amount' => 0, 'method' => PaymentMethod::Waived])->save();
        $sheet = $this->load(Excel::raw(new PaymentsExport(Payment::query()), ExcelWriter::XLSX))->getActiveSheet();
        $this->assertSame(0, (int) $sheet->getCell('E2')->getValue());
        $this->assertNotNull($sheet->getCell('E2')->getValue(), 'Zero amounts are written, not left blank.');
    }

    public function test_registrations_export_one_row_per_team_member(): void
    {
        $registration = EventRegistration::factory()->create();
        $registration->members()->create(['participant_id' => Participant::factory()->create()->id, 'event_id' => $registration->event_id]);

        $sheet = $this->load(Excel::raw(new EventRegistrationsExport(EventRegistration::query()), ExcelWriter::XLSX))->getActiveSheet();

        $this->assertSame(3, $sheet->getHighestDataRow());
        $this->assertEqualsCanonicalizing(['Yes', 'No'], [$sheet->getCell('I2')->getValue(), $sheet->getCell('I3')->getValue()]);
    }

    public function test_report_workbook_has_a_summary_and_one_sheet_per_table(): void
    {
        EventRegistration::factory()->count(2)->create();
        $scope = new ReportScope(User::factory()->admin()->create()->refresh());
        $report = app(OverviewReport::class);
        $data = $report->build($scope);

        $book = $this->load(Excel::raw(app(ReportExporter::class)->workbook($report, $scope, $data), ExcelWriter::XLSX));

        $titles = $book->getSheetNames();
        $this->assertSame('Summary', $titles[0]);
        $this->assertCount(1 + count($data['tables']), $titles);
        foreach ($titles as $title) {
            $this->assertLessThanOrEqual(31, mb_strlen($title));
        }
        $this->assertSame('Scope', $book->getSheet(0)->getCell('A3')->getValue());
    }

    public function test_sheet_titles_are_valid_and_unique(): void
    {
        $this->assertSame('Revenue per event 2026 a b', ReportExport::sheetTitle('Revenue per event [2026/a:b]'));
        $this->assertSame(31, mb_strlen(ReportExport::sheetTitle(str_repeat('Long title ', 6))));
        $this->assertSame('Summary (2)', ReportExport::sheetTitle('Summary', ['summary']));
        $this->assertSame('Sheet', ReportExport::sheetTitle('***'));
    }

    public function test_import_template_lists_the_expected_headings(): void
    {
        $sheet = $this->load(Excel::raw(new ParticipantsImportTemplate, ExcelWriter::XLSX))->getActiveSheet();

        $this->assertSame(ImportParticipants::HEADERS, $sheet->rangeToArray('A1:H1')[0]);
        $this->assertSame('asha@example.com', $sheet->getCell('B2')->getValue());

        Livewire::test(ListParticipants::class)->callAction('downloadImportTemplate')->assertFileDownloaded('participant-import-template-'.now()->format('Y-m-d').'.xlsx');
    }

    public function test_xlsx_import_keeps_text_cells_and_reports_row_numbers(): void
    {
        Notification::fake();
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->fromArray([
            ['Name', 'Email', 'Phone', 'College', 'Department', 'Degree', 'Year of study', 'College roll no'],
            ['Asha K', 'Asha@Example.com', 9876543210, 'Sunrise', 'CSE', 'be', 'iii', null],
            [null, null, null, null, null, null, null, null],
            ['Bad Row', 'not-an-email', '123', 'Sunrise', 'CSE', 'PHD', 'IX', null],
        ]);
        $sheet->setCellValueExplicit('H2', '0042', DataType::TYPE_STRING);
        $path = tempnam(sys_get_temp_dir(), 'import').'.xlsx';
        (new Xlsx($book))->save($path);

        $result = app(ImportParticipants::class)->handle($path, sendInvites: false);
        @unlink($path);

        $this->assertSame(1, $result['imported']);
        $this->assertCount(1, $result['errors']);
        $this->assertStringStartsWith('Row 4:', $result['errors'][0]);

        $asha = User::query()->where('email', 'asha@example.com')->firstOrFail();
        $this->assertSame('9876543210', $asha->phone);
        $this->assertSame('0042', $asha->participant->college_roll_no);
        $this->assertSame('BE', $asha->participant->degree);
        $this->assertSame('III', $asha->participant->year_of_study);
    }

    public function test_import_rejects_missing_columns_and_unsupported_files(): void
    {
        $csv = tempnam(sys_get_temp_dir(), 'import').'.csv';
        file_put_contents($csv, "name,email\nAsha,asha@example.com\n");
        $this->assertStringStartsWith('Missing columns', app(ImportParticipants::class)->handle($csv)['errors'][0]);
        @unlink($csv);

        $pdf = tempnam(sys_get_temp_dir(), 'import').'.pdf';
        file_put_contents($pdf, '%PDF-1.4');
        $this->assertSame(['Unsupported file type. Upload an .xlsx or .csv file.'], app(ImportParticipants::class)->handle($pdf)['errors']);
        @unlink($pdf);

        Livewire::test(ListParticipants::class)
            ->callAction('import', data: ['file' => UploadedFile::fake()->create('participants.pdf', 10, 'application/pdf')])
            ->assertHasActionErrors(['file']);
    }

    public function test_money_columns_use_lakh_grouping_for_indian_locales(): void
    {
        $format = SpreadsheetExport::moneyFormat();

        $this->assertSame('₹1,23,456.00', NumberFormat::toFormattedString(123456, $format));
        $this->assertSame('₹1,23,45,678.90', NumberFormat::toFormattedString(12345678.9, $format));
        $this->assertSame('₹12,345.50', NumberFormat::toFormattedString(12345.5, $format));

        $this->settings(RegionalSettings::class, ['currency' => 'USD', 'locale' => 'en_US']);

        $this->assertSame('$12,345,678.90', NumberFormat::toFormattedString(12345678.9, SpreadsheetExport::moneyFormat()));
    }
}
