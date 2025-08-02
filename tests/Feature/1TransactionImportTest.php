<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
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
        
        // Setup initial data
        $this->setupInitialData();
    }

    protected function setupInitialData()
    {
        // Create sample categories
        TransactionCategory::create(['jenis_pesanan' => 'Catering']);
        TransactionCategory::create(['jenis_pesanan' => 'Snack Box']);
        
        // Create sample events
        Event::create(['jenis_acara' => 'Wedding']);
        Event::create(['jenis_acara' => 'Meeting']);
        Event::create(['jenis_acara' => 'Umum']);
        
        // Create sample items
        Item::create(['nama_item' => 'Nasi Box']);
        Item::create(['nama_item' => 'Snack']);
    }

    /** @test */
    public function it_can_import_excel_file_successfully()
    {
        // Create Excel file for testing
        $excelFile = $this->createTestExcelFile([
            ['tanggal', 'jenispesanan', 'jenisacara', 'detailpesanan', 'jumlah', 'hargasatuan', 'hargatotal'],
            ['2024-01-15', 'Catering', 'Wedding', 'Nasi Box, Snack', 10, 50000, 500000],
            ['2024-01-16', 'Snack Box', 'Meeting', 'Snack', 20, 25000, 500000]
        ]);

        $response = $this->postJson(route('transactions.import'), [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(200)
                ->assertJson([
                    'count' => 2
                ])
                ->assertJsonStructure([
                    'message',
                    'count'
                ]);

        // Assert data exists in database
        $this->assertDatabaseCount('transactions', 2);
        $this->assertDatabaseHas('transactions', [
            'tanggal' => '2024-01-15',
            'jumlah_pesanan' => 10,
            'harga_satuan' => 50000,
            'harga_total' => 500000
        ]);
    }

    /** @test */
    public function it_handles_duplicate_data_correctly()
    {
        // First, create existing transaction
        $category = TransactionCategory::where('jenis_pesanan', 'Catering')->first();
        $event = Event::where('jenis_acara', 'Wedding')->first();
        
        Transaction::create([
            'tanggal' => '2024-01-15',
            'categories_id' => $category->id,
            'events_id' => $event->id,
            'jumlah_pesanan' => 5,
            'harga_satuan' => 30000,
            'harga_total' => 150000
        ]);

        // Create Excel file with duplicate and new data
        $excelFile = $this->createTestExcelFile([
            ['tanggal', 'jenispesanan', 'jenisacara', 'detailpesanan', 'jumlah', 'hargasatuan', 'hargatotal'],
            ['2024-01-15', 'Catering', 'Wedding', 'Nasi Box', 10, 50000, 500000], // Duplicate
            ['2024-01-16', 'Snack Box', 'Meeting', 'Snack', 20, 25000, 500000]     // New data
        ]);

        $response = $this->postJson(route('transactions.import'), [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(200)
                ->assertJson([
                    'count' => 1 // Only 1 new record should be imported
                ])
                ->assertJsonStructure([
                    'message',
                    'count',
                    'warnings',
                    'warning_count'
                ]);

        // Assert total transactions count (1 existing + 1 new = 2)
        $this->assertDatabaseCount('transactions', 2);
        
        // Assert the original transaction still exists with original data
        $this->assertDatabaseHas('transactions', [
            'tanggal' => '2024-01-15',
            'jumlah_pesanan' => 5,
            'harga_satuan' => 30000,
            'harga_total' => 150000
        ]);
        
        // Assert new transaction was created
        $this->assertDatabaseHas('transactions', [
            'tanggal' => '2024-01-16',
            'jumlah_pesanan' => 20,
            'harga_satuan' => 25000,
            'harga_total' => 500000
        ]);
    }

    /** @test */
    public function it_handles_multiple_duplicates_correctly()
    {
        // Create existing transactions
        $category1 = TransactionCategory::where('jenis_pesanan', 'Catering')->first();
        $category2 = TransactionCategory::where('jenis_pesanan', 'Snack Box')->first();
        $event = Event::where('jenis_acara', 'Wedding')->first();
        
        Transaction::create([
            'tanggal' => '2024-01-15',
            'categories_id' => $category1->id,
            'events_id' => $event->id,
            'jumlah_pesanan' => 5,
            'harga_satuan' => 30000,
            'harga_total' => 150000
        ]);

        Transaction::create([
            'tanggal' => '2024-01-16',
            'categories_id' => $category2->id,
            'events_id' => $event->id,
            'jumlah_pesanan' => 10,
            'harga_satuan' => 20000,
            'harga_total' => 200000
        ]);

        // Create Excel file with all duplicate data
        $excelFile = $this->createTestExcelFile([
            ['tanggal', 'jenispesanan', 'jenisacara', 'detailpesanan', 'jumlah', 'hargasatuan', 'hargatotal'],
            ['2024-01-15', 'Catering', 'Wedding', 'Nasi Box', 15, 60000, 900000],   // Duplicate
            ['2024-01-16', 'Snack Box', 'Wedding', 'Snack', 25, 30000, 750000],     // Duplicate
            ['2024-01-17', 'Catering', 'Meeting', 'Nasi Box', 8, 40000, 320000]     // New data
        ]);

        $response = $this->postJson(route('transactions.import'), [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(200)
                ->assertJson([
                    'count' => 1 // Only 1 new record should be imported
                ])
                ->assertJsonFragment([
                    'warning_count' => 2 // 2 duplicates should generate warnings
                ]);

        // Assert total transactions count (2 existing + 1 new = 3)
        $this->assertDatabaseCount('transactions', 3);
        
        // Assert original transactions still exist with original data
        $this->assertDatabaseHas('transactions', [
            'tanggal' => '2024-01-15',
            'jumlah_pesanan' => 5,
            'harga_satuan' => 30000,
            'harga_total' => 150000
        ]);
        
        $this->assertDatabaseHas('transactions', [
            'tanggal' => '2024-01-16',
            'jumlah_pesanan' => 10,
            'harga_satuan' => 20000,
            'harga_total' => 200000
        ]);
        
        // Assert new transaction was created
        $this->assertDatabaseHas('transactions', [
            'tanggal' => '2024-01-17',
            'jumlah_pesanan' => 8,
            'harga_satuan' => 40000,
            'harga_total' => 320000
        ]);
    }

    /** @test */
    public function it_handles_file_with_only_duplicates()
    {
        // Create existing transaction
        $category = TransactionCategory::where('jenis_pesanan', 'Catering')->first();
        $event = Event::where('jenis_acara', 'Wedding')->first();
        
        Transaction::create([
            'tanggal' => '2024-01-15',
            'categories_id' => $category->id,
            'events_id' => $event->id,
            'jumlah_pesanan' => 5,
            'harga_satuan' => 30000,
            'harga_total' => 150000
        ]);

        // Create Excel file with only duplicate data
        $excelFile = $this->createTestExcelFile([
            ['tanggal', 'jenispesanan', 'jenisacara', 'detailpesanan', 'jumlah', 'hargasatuan', 'hargatotal'],
            ['2024-01-15', 'Catering', 'Wedding', 'Nasi Box', 10, 50000, 500000] // Duplicate
        ]);

        $response = $this->postJson(route('transactions.import'), [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(422) // Should return error when no data imported
                ->assertJson([
                    'message' => 'Tidak ada data yang diimpor. Periksa format file dan isi data.',
                    'count' => 0
                ]);

        // Assert no new transactions were created
        $this->assertDatabaseCount('transactions', 1);
    }

    /** @test */
    public function it_creates_new_categories_and_events_when_importing()
    {
        // Create Excel file with new category and event
        $excelFile = $this->createTestExcelFile([
            ['tanggal', 'jenispesanan', 'jenisacara', 'detailpesanan', 'jumlah', 'hargasatuan', 'hargatotal'],
            ['2024-01-15', 'New Category', 'New Event', 'New Item', 5, 100000, 500000]
        ]);

        $response = $this->postJson(route('transactions.import'), [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(200)
                ->assertJson([
                    'count' => 1
                ]);

        // Assert new category and event were created
        $this->assertDatabaseHas('transaction_categories', [
            'jenis_pesanan' => 'New Category'
        ]);
        
        $this->assertDatabaseHas('events', [
            'jenis_acara' => 'New Event'
        ]);
        
        $this->assertDatabaseHas('items', [
            'nama_item' => 'New Item'
        ]);
    }

    /** @test */
    public function it_validates_required_file()
    {
        $response = $this->postJson(route('transactions.import'), []);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['data_file']);
    }

    /** @test */
    public function it_validates_file_format()
    {
        // Create non-Excel file
        $file = UploadedFile::fake()->create('test.txt', 100);

        $response = $this->postJson(route('transactions.import'), [
            'data_file' => $file
        ]);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['data_file']);
    }

    /** @test */
    public function it_handles_empty_excel_file()
    {
        // Create empty Excel file
        $excelFile = $this->createTestExcelFile([
            ['tanggal', 'jenispesanan', 'jenisacara', 'detailpesanan', 'jumlah', 'hargasatuan', 'hargatotal']
            // No data rows
        ]);

        $response = $this->postJson(route('transactions.import'), [
            'data_file' => $excelFile
        ]);

        $response->assertStatus(422)
                ->assertJson([
                    'message' => 'Tidak ada data yang diimpor. Periksa format file dan isi data.',
                    'count' => 0
                ]);
    }

    /**
     * Create test Excel file
     */
    private function createTestExcelFile(array $data)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Fill data
        $row = 1;
        foreach ($data as $rowData) {
            $col = 1;
            foreach ($rowData as $cellData) {
                $sheet->setCellValueByColumnAndRow($col, $row, $cellData);
                $col++;
            }
            $row++;
        }

        // Save to temporary file
        $tempPath = tempnam(sys_get_temp_dir(), 'test_import_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return new UploadedFile($tempPath, 'test_import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    protected function tearDown(): void
    {
        // Clean up any temporary files
        $tempFiles = glob(sys_get_temp_dir() . '/test_import_*');
        foreach ($tempFiles as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }
        
        parent::tearDown();
    }
}