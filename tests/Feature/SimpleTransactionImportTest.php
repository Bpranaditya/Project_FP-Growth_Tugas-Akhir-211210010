<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Helpers\ExcelTestHelper;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\Event;
use App\Models\Item;

class SimpleTransactionImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Buat data minimal yang diperlukan
        TransactionCategory::create(['jenis_pesanan' => 'Default']);
        Event::create(['jenis_acara' => 'Umum']);
    }

    /** @test */
    public function it_can_import_excel_file_successfully()
    {
        // Data sample
        $headers = ['Tanggal', 'Jenis Pesanan', 'Harga Satuan', 'Harga Total'];
        $data = [
            ['01/06/2024', 'Catering Test', '15000', '300000']
        ];
        
        $file = ExcelTestHelper::createExcelFile($headers, $data);

        $response = $this->post(route('transactions.import'), [
            'data_file' => $file
        ]);

        $response->assertStatus(200);
        
        // Verifikasi data tersimpan
        $this->assertDatabaseHas('transactions', [
            'tanggal' => '2024-06-01',
            'harga_satuan' => 15000,
            'harga_total' => 300000
        ]);
        
        // Cleanup
        unlink($file->getRealPath());
    }

    /** @test */
    public function it_rejects_invalid_file_format()
    {
        $response = $this->post(route('transactions.import'), [
            'data_file' => \Illuminate\Http\UploadedFile::fake()->create('test.pdf')
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['data_file']);
    }

    /** @test */
    public function it_requires_file_upload()
    {
        $response = $this->post(route('transactions.import'));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['data_file']);
    }

    /** @test */
    public function it_creates_new_category_if_not_exists()
    {
        $headers = ['Tanggal', 'Jenis Pesanan', 'Harga Satuan', 'Harga Total'];
        $data = [
            ['15/07/2024', 'New Category Test', '20000', '400000']
        ];
        
        $file = ExcelTestHelper::createExcelFile($headers, $data);

        $response = $this->post(route('transactions.import'), [
            'data_file' => $file
        ]);

        $response->assertStatus(200);
        
        // Verifikasi kategori baru dibuat
        $this->assertDatabaseHas('transaction_categories', [
            'jenis_pesanan' => 'New Category Test'
        ]);
        
        unlink($file->getRealPath());
    }

    /** @test */
    public function it_handles_multiple_rows()
    {
        $sampleData = ExcelTestHelper::getSampleTransactionData();
        $file = ExcelTestHelper::createExcelFile(
            $sampleData['headers'], 
            $sampleData['data']
        );

        $response = $this->post(route('transactions.import'), [
            'data_file' => $file
        ]);

        $response->assertStatus(200);
        
        // Verifikasi semua data tersimpan
        $this->assertEquals(3, Transaction::count());
        
        unlink($file->getRealPath());
    }
}