<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\Event;
use App\Models\Item;
use App\Models\TransactionItem;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TransactionImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        
        // Ensure temp directory exists
        $tempDir = storage_path('app/temp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
    }
    protected function tearDown(): void
    {
        // Clean up temp files
        $tempDir = storage_path('app/temp');
        if (file_exists($tempDir)) {
            $files = glob($tempDir . '/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
        
        parent::tearDown();
    }

    /** @test */
    public function it_can_import_valid_excel_file()
    {
        // Create test Excel file
        $excelFile = $this->createTestExcelFile([
            ['Tanggal', 'Jenis Pesanan', 'Jenis Acara', 'Detail Pesanan', 'Jumlah', 'Harga Satuan', 'Harga Total'],
            ['2024-01-15', 'Catering Nasi Box', 'Pernikahan', 'Nasi Box Ayam, Kopi', '5', '50000', '250000'],
            ['2024-01-16', 'Snack & Coffee Break', 'Meeting Corporate', 'Kopi Arabica, Roti', '10', '25000', '250000']
        ]);

        $response = $this->postJson('/transactions/import', [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(200)
                ->assertJsonStructure(['message', 'count'])
                ->assertJson(['count' => 2]);

        // Verify data was imported
        $this->assertDatabaseCount('transactions', 2);
        $this->assertDatabaseCount('transaction_categories', 2);
        $this->assertDatabaseCount('events', 2);
        
        // Verify specific transaction data
        $this->assertDatabaseHas('transactions', [
            'tanggal' => '2024-01-15',
            'jumlah_pesanan' => 5,
            'harga_satuan' => 50000,
            'harga_total' => 250000
        ]);
    }

    /** @test */
    public function it_validates_required_file()
    {
        $response = $this->postJson('/transactions/import', []);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['data_file']);
    }

    /** @test */
    public function it_validates_file_type()
    {
        $invalidFile = UploadedFile::fake()->create('test.txt', 100);

        $response = $this->postJson('/transactions/import', [
            'data_file' => $invalidFile
        ]);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['data_file']);
    }

    /** @test */
    public function it_validates_file_size()
    {
        $largeFile = UploadedFile::fake()->create('large.xlsx', 12000); // 12MB

        $response = $this->postJson('/transactions/import', [
            'data_file' => $largeFile
        ]);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['data_file']);
    }

    /** @test */
    public function it_handles_missing_required_columns()
    {
        // Create Excel file without required columns
        $excelFile = $this->createTestExcelFile([
            ['Date', 'Type', 'Amount'], // Wrong column names
            ['2024-01-15', 'Catering', '50000']
        ]);

        $response = $this->postJson('/transactions/import', [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(500)
            ->assertJsonStructure(['error']);
        
        // Verify the error message contains the expected text
        $responseData = $response->json();
        $this->assertStringContainsString('Kolom wajib tidak ditemukan', $responseData['error']);
    }

    /** @test */
    public function it_skips_empty_rows()
    {
        $excelFile = $this->createTestExcelFile([
            ['Tanggal', 'Jenis Pesanan', 'Jenis Acara', 'Detail Pesanan', 'Jumlah', 'Harga Satuan', 'Harga Total'],
            ['2024-01-15', 'Catering Nasi Box', 'Pernikahan', 'Nasi Box Ayam', '5', '50000', '250000'],
            ['', '', '', '', '', '', ''], // Empty row
            ['2024-01-16', 'Snack & Coffee Break', 'Meeting Corporate', 'Kopi Arabica', '10', '25000', '250000']
        ]);

        $response = $this->postJson('/transactions/import', [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(200)
                ->assertJson(['count' => 2]); // Should import 2 records, skip empty row

        $this->assertDatabaseCount('transactions', 2);
    }

    /** @test */
    public function it_creates_categories_and_events_if_not_exist()
    {
        $excelFile = $this->createTestExcelFile([
            ['Tanggal', 'Jenis Pesanan', 'Jenis Acara', 'Detail Pesanan', 'Jumlah', 'Harga Satuan', 'Harga Total'],
            ['2024-01-15', 'New Category Type', 'New Event Type', 'Test Item', '1', '50000', '50000']
        ]);

        $response = $this->postJson('/transactions/import', [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(200);

        // Verify new category and event were created
        $this->assertDatabaseHas('transaction_categories', [
            'jenis_pesanan' => 'New Category Type'
        ]);

        $this->assertDatabaseHas('events', [
            'jenis_acara' => 'New Event Type'
        ]);
    }

    /** @test */
    public function it_creates_items_from_detail_pesanan()
    {
        $excelFile = $this->createTestExcelFile([
            ['Tanggal', 'Jenis Pesanan', 'Jenis Acara', 'Detail Pesanan', 'Jumlah', 'Harga Satuan', 'Harga Total'],
            ['2024-01-15', 'Catering', 'Pernikahan', 'Nasi Box Ayam, Kopi Arabica, Roti Bakar', '1', '50000', '50000']
        ]);

        $response = $this->postJson('/transactions/import', [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(200);

        // Verify items were created from detail pesanan
        $this->assertDatabaseHas('items', ['nama_item' => 'Nasi Box Ayam']);
        $this->assertDatabaseHas('items', ['nama_item' => 'Kopi Arabica']);
        $this->assertDatabaseHas('items', ['nama_item' => 'Roti Bakar']);

        // Verify transaction items were created
        $this->assertDatabaseCount('transaction_items', 3);
    }

    /** @test */
    public function it_handles_various_date_formats()
    {
        $excelFile = $this->createTestExcelFile([
            ['Tanggal', 'Jenis Pesanan', 'Jenis Acara', 'Detail Pesanan', 'Jumlah', 'Harga Satuan', 'Harga Total'],
            ['15/01/2024', 'Catering', 'Pernikahan', 'Nasi Box', '1', '50000', '50000'],
            ['16-01-2024', 'Snack', 'Meeting', 'Kopi', '1', '25000', '25000'],
            ['2024-01-17', 'Dekorasi', 'Ulang Tahun', 'Bunga', '1', '75000', '75000']
        ]);

        $response = $this->postJson('/transactions/import', [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(200)
                ->assertJson(['count' => 3]);

        // Verify dates were converted correctly
        $this->assertDatabaseHas('transactions', ['tanggal' => '2024-01-15']);
        $this->assertDatabaseHas('transactions', ['tanggal' => '2024-01-16']);
        $this->assertDatabaseHas('transactions', ['tanggal' => '2024-01-17']);
    }

    /** @test */
    public function it_handles_various_price_formats()
    {
        $excelFile = $this->createTestExcelFile([
            ['Tanggal', 'Jenis Pesanan', 'Jenis Acara', 'Detail Pesanan', 'Jumlah', 'Harga Satuan', 'Harga Total'],
            ['2024-01-15', 'Catering', 'Pernikahan', 'Nasi Box', '1', 'Rp. 50.000', 'Rp. 50.000'],
            ['2024-01-16', 'Snack', 'Meeting', 'Kopi', '1', '25,000', '25,000']
        ]);

        $response = $this->postJson('/transactions/import', [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(200)
                ->assertJson(['count' => 2]);

        // Verify prices were converted correctly
        $this->assertDatabaseHas('transactions', [
            'harga_satuan' => 50000,
            'harga_total' => 50000
        ]);
        $this->assertDatabaseHas('transactions', [
            'harga_satuan' => 25000,
            'harga_total' => 25000
        ]);
    }

    /** @test */
    public function it_returns_zero_count_when_no_valid_data()
    {
        $excelFile = $this->createTestExcelFile([
            ['Tanggal', 'Jenis Pesanan', 'Jenis Acara', 'Detail Pesanan', 'Jumlah', 'Harga Satuan', 'Harga Total'],
            ['invalid-date', '', '', '', '', '', ''], // Invalid data
            ['', '', '', '', '', '', ''] // Empty row
        ]);

        $response = $this->postJson('/transactions/import', [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(422)
                ->assertJsonFragment(['count' => 0]);

        $this->assertDatabaseCount('transactions', 0);
    }

    /** @test */
    public function it_uses_default_event_when_event_is_empty()
    {
        $excelFile = $this->createTestExcelFile([
            ['Tanggal', 'Jenis Pesanan', 'Jenis Acara', 'Detail Pesanan', 'Jumlah', 'Harga Satuan', 'Harga Total'],
            ['2024-01-15', 'Catering', '', 'Nasi Box', '1', '50000', '50000']
        ]);

        $response = $this->postJson('/transactions/import', [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(200);

        // Verify default event was created
        $this->assertDatabaseHas('events', ['jenis_acara' => 'Umum']);
    }

    /**
     * Create a test Excel file with given data
     */
    private function createTestExcelFile(array $data): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Add data to sheet
        foreach ($data as $rowIndex => $row) {
            foreach ($row as $colIndex => $cell) {
                $sheet->setCellValueByColumnAndRow($colIndex + 1, $rowIndex + 1, $cell);
            }
        }

        // Create temporary file in storage/app/temp directory (matching controller expectation)
        $tempDir = storage_path('app/temp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        
        $filename = 'test_import_' . time() . '.xlsx';
        $tempFile = $tempDir . '/' . $filename;
        
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempFile);

        // Create UploadedFile instance that points to the actual file
        return new UploadedFile(
            $tempFile,
            $filename,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true // Mark as test file
        );
    }
    private function debugFailedResponse($response)
    {
        if ($response->status() !== 200) {
            dump('Response Status: ' . $response->status());
            dump('Response Content: ' . $response->getContent());
        }
    }

    /**
     * Create test with error debugging
     */
    private function postJsonWithDebug($uri, $data)
    {
        $response = $this->postJson($uri, $data);
        
        if ($response->status() !== 200) {
            $this->debugFailedResponse($response);
        }
        
        return $response;
    }
     /** @test */
    public function test_rolls_back_import_on_error()
    {
        Storage::fake('local');

        $initialTransactionCount = Transaction::count();
        $initialCategoryCount = TransactionCategory::count();

        // Buat file Excel yang akan menyebabkan database error
        // Misalnya dengan foreign key constraint violation
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Tanggal');
        $sheet->setCellValue('B1', 'Jenis Pesanan');
        $sheet->setCellValue('C1', 'Harga Satuan');
        $sheet->setCellValue('D1', 'Harga Total');

        // Data yang valid tapi akan menyebabkan error di database
        $sheet->setCellValue('A2', '2024-01-15');
        $sheet->setCellValue('B2', str_repeat('A', 300)); // String terlalu panjang untuk kolom database
        $sheet->setCellValue('C2', '50000');
        $sheet->setCellValue('D2', '50000');

        $tempPath = storage_path('app/temp/test_rollback.xlsx');
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($tempPath);
        $file = new UploadedFile($tempPath, 'test.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        
        $response = $this->postJson('/transactions/import', [
            'data_file' => $file
        ]);
        
        // Sekarang harusnya mendapat 500 karena database error
        $response->assertStatus(500);
        $response->assertJsonStructure(['error']);
        
        // Should not create any data karena rollback
        $this->assertEquals($initialTransactionCount, Transaction::count());
        $this->assertEquals($initialCategoryCount, TransactionCategory::count());
        
        if (file_exists($tempPath)) {
            unlink($tempPath);
        }
    }
            /** @test */
    public function test_handles_missing_columns_in_import()
    {
        Storage::fake('local');
        
        // Create Excel with missing required columns (missing harga_satuan and harga_total)
        $excelFile = $this->createTestExcelFile([
            ['Tanggal', 'Jenis Pesanan'], // Missing required columns
            ['2024-01-15', 'Catering Premium']
        ]);

        $response = $this->postJson('/transactions/import', [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(500);
        $response->assertJsonStructure(['error']);
        
        // Verify the error message contains the expected text
        $responseData = $response->json();
        $this->assertStringContainsString('Kolom wajib tidak ditemukan', $responseData['error']);
    }
}