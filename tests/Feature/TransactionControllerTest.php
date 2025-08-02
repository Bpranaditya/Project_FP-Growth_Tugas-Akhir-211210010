<?php

namespace Tests\Feature;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\Event;
use App\Models\Item;
use App\Models\TransactionItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class TransactionControllerTest extends TestCase
{
    /**
     * A basic feature test example.
     *
     * @return void
     */
    use RefreshDatabase, WithFaker;

    protected $category;
    protected $event;
    protected $item1;
    protected $item2;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test data
        $this->category = TransactionCategory::factory()->create();
        $this->event = Event::factory()->create();
        $this->item1 = Item::factory()->create();
        $this->item2 = Item::factory()->create();
    }

    /** @test */
    public function test_can_display_transactions_index_page()
    {
        // Create some transactions with items
        $transaction1 = Transaction::factory()->create([
            'categories_id' => $this->category->id,
            'events_id' => $this->event->id,
        ]);
        
        $transaction2 = Transaction::factory()->create([
            'categories_id' => $this->category->id,
            'events_id' => $this->event->id,
        ]);

        // Add items to transactions
        TransactionItem::factory()->create([
            'transaction_id' => $transaction1->id,
            'item_id' => $this->item1->id,
        ]);

        TransactionItem::factory()->create([
            'transaction_id' => $transaction2->id,
            'item_id' => $this->item2->id,
        ]);

        $response = $this->get('/transactions');

        $response->assertStatus(200);
        $response->assertViewIs('transactions.index');
        $response->assertViewHas('transactions');
        $response->assertViewHas('categories');
        $response->assertViewHas('events');
        $response->assertViewHas('items');
        
        // Check if transactions are displayed
        $this->assertCount(2, $response->viewData('transactions'));
    }

    /** @test */
    public function test_can_store_a_new_transaction()
    {
        $transactionData = [
            'tanggal' => '2024-01-15',
            'categories_id' => $this->category->id,
            'events_id' => $this->event->id,
            'jumlah_pesanan' => 5,
            'harga_satuan' => 100000,
            'harga_total' => 500000,
            'items' => [
                [
                    'item_id' => $this->item1->id,
                    'jumlah' => 3
                ],
                [
                    'item_id' => $this->item2->id,
                    'jumlah' => 2
                ]
            ]
        ];

        $response = $this->postJson('/transactions', $transactionData);

        $response->assertStatus(200);
        $response->assertJson(['message' => 'Data transaksi berhasil ditambahkan!']);

        // Check if transaction exists in database
        $this->assertDatabaseHas('transactions', [
            'tanggal' => '2024-01-15',
            'categories_id' => $this->category->id,
            'events_id' => $this->event->id,
            'jumlah_pesanan' => 5,
            'harga_satuan' => 100000,
            'harga_total' => 500000,
        ]);

        // Check if transaction items exist
        $transaction = Transaction::where('tanggal', '2024-01-15')->first();
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transaction->id,
            'item_id' => $this->item1->id,
            'jumlah_item' => 3
        ]);

        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transaction->id,
            'item_id' => $this->item2->id,
            'jumlah_item' => 2
        ]);
    }

    /** @test */
    public function test_can_show_transaction_for_edit()
    {
        $transaction = Transaction::factory()->create([
            'categories_id' => $this->category->id,
            'events_id' => $this->event->id,
        ]);

        TransactionItem::factory()->create([
            'transaction_id' => $transaction->id,
            'item_id' => $this->item1->id,
        ]);

        $response = $this->getJson("/transactions/{$transaction->id}/edit");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'id',
            'tanggal',
            'categories_id',
            'events_id',
            'jumlah_pesanan',
            'harga_satuan',
            'harga_total',
            'category',
            'transaction_items'
        ]);
    }

    /** @test */
    public function test_can_update_existing_transaction()
    {
        $transaction = Transaction::factory()->create([
            'categories_id' => $this->category->id,
            'events_id' => $this->event->id,
        ]);

        TransactionItem::factory()->create([
            'transaction_id' => $transaction->id,
            'item_id' => $this->item1->id,
        ]);

        $updateData = [
            'tanggal' => '2024-02-20',
            'categories_id' => $this->category->id,
            'events_id' => $this->event->id,
            'jumlah_pesanan' => 10,
            'harga_satuan' => 150000,
            'harga_total' => 1500000,
            'items' => [
                [
                    'item_id' => $this->item2->id,
                    'jumlah' => 5
                ]
            ]
        ];

        $response = $this->putJson("/transactions/{$transaction->id}", $updateData);

        $response->assertStatus(200);
        $response->assertJson(['message' => 'Data transaksi berhasil diupdate!']);

        // Check if transaction was updated
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'tanggal' => '2024-02-20',
            'jumlah_pesanan' => 10,
            'harga_satuan' => 150000,
            'harga_total' => 1500000,
        ]);

        // Check if old items were replaced
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transaction->id,
            'item_id' => $this->item2->id,
            'jumlah_item' => 5
        ]);

        // Check old item was removed
        $this->assertDatabaseMissing('transaction_items', [
            'transaction_id' => $transaction->id,
            'item_id' => $this->item1->id,
        ]);
    }

    /** @test */
    public function test_can_delete_transaction()
    {
        $transaction = Transaction::factory()->create([
            'categories_id' => $this->category->id,
            'events_id' => $this->event->id,
        ]);

        TransactionItem::factory()->create([
            'transaction_id' => $transaction->id,
            'item_id' => $this->item1->id,
        ]);

        $response = $this->deleteJson("/transactions/{$transaction->id}");

        $response->assertStatus(200);
        $response->assertJson(['message' => 'Data transaksi berhasil dihapus!']);

        // Check if transaction was deleted
        $this->assertDatabaseMissing('transactions', [
            'id' => $transaction->id
        ]);

        // Check if transaction items were also deleted (cascade)
        $this->assertDatabaseMissing('transaction_items', [
            'transaction_id' => $transaction->id
        ]);
    }

    /** @test */
    public function test_validates_required_fields_when_storing()
    {
        $response = $this->postJson('/transactions', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'tanggal',
            'categories_id',
            'events_id',
            'jumlah_pesanan',
            'harga_satuan',
            'harga_total',
            'items'
        ]);
    }

    /** @test */
    public function test_validates_minimum_values()
    {
        $invalidData = [
            'tanggal' => '2024-01-15',
            'categories_id' => $this->category->id,
            'events_id' => $this->event->id,
            'jumlah_pesanan' => 0, // Should be minimum 1
            'harga_satuan' => -100, // Should be minimum 0
            'harga_total' => -500, // Should be minimum 0
            'items' => [
                [
                    'item_id' => $this->item1->id,
                    'jumlah' => 0 // Should be minimum 1
                ]
            ]
        ];

        $response = $this->postJson('/transactions', $invalidData);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'jumlah_pesanan',
            'harga_satuan',
            'harga_total',
            'items.0.jumlah'
        ]);
    }

    /** @test */
    public function test_validates_existing_foreign_keys()
    {
        $invalidData = [
            'tanggal' => '2024-01-15',
            'categories_id' => 999, // Non-existent category
            'events_id' => 999, // Non-existent event
            'jumlah_pesanan' => 1,
            'harga_satuan' => 100000,
            'harga_total' => 100000,
            'items' => [
                [
                    'item_id' => 999, // Non-existent item
                    'jumlah' => 1
                ]
            ]
        ];

        $response = $this->postJson('/transactions', $invalidData);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'categories_id',
            'events_id',
            'items.0.item_id'
        ]);
    }

    /** @test */
    public function test_returns_404_for_non_existent_transaction_edit()
    {
        $response = $this->getJson('/transactions/999/edit');

        $response->assertStatus(404);
    }

     /** @test */
    public function test_returns_404_for_non_existent_transaction_update()
    {
        $updateData = [
            'tanggal' => '2024-01-15',
            'categories_id' => $this->category->id,
            'events_id' => $this->event->id,
            'jumlah_pesanan' => 1,
            'harga_satuan' => 100000,
            'harga_total' => 100000,
            'items' => [
                [
                    'item_id' => $this->item1->id,
                    'jumlah' => 1
                ]
            ]
        ];

        $response = $this->putJson('/transactions/999', $updateData);

        $response->assertStatus(404);
    }

     /** @test */
    public function test_returns_404_for_non_existent_transaction_delete()
    {
        $response = $this->deleteJson('/transactions/999');

        $response->assertStatus(404);
    }


    /** @test */
    public function test_validates_file_upload()
    {
        $response = $this->postJson('/transactions/import', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['data_file']);
    }

    /** @test */
    public function test_validates_file_types_for_import()
    {
        Storage::fake('local');

        // Test with invalid file type
        $file = UploadedFile::fake()->create('test.txt', 100);

        $response = $this->postJson('/transactions/import', [
            'data_file' => $file
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['data_file']);
    }


    /** @test */
    public function test_maintains_database_integrity_on_store_error()
    {
        // Gunakan cara yang lebih sederhana untuk Laravel 6
        $transactionData = [
            'tanggal' => '2024-01-15',
            'categories_id' => 999999, // ID yang tidak ada untuk memicu error
            'events_id' => $this->event->id,
            'jumlah_pesanan' => 1,
            'harga_satuan' => 100000,
            'harga_total' => 100000,
            'items' => [
                [
                    'item_id' => $this->item1->id,
                    'jumlah' => 1
                ]
            ]
        ];

        $initialTransactionCount = Transaction::count();
        $initialTransactionItemCount = TransactionItem::count();

        $response = $this->postJson('/transactions', $transactionData);
        
        // Akan return error karena foreign key constraint
        $response->assertStatus(422);

        // Verify counts haven't changed (rollback worked)
        $this->assertEquals($initialTransactionCount, Transaction::count());
        $this->assertEquals($initialTransactionItemCount, TransactionItem::count());
    }
    /** @test */
    
    

    /** @test */
    public function test_handles_file_size_validation()
    {
        Storage::fake('local');

        // Create a file that exceeds the size limit (simulate large file)
        $file = UploadedFile::fake()->create('large_file.xlsx', 15000); // 15MB

        $response = $this->postJson('/transactions/import', [
            'data_file' => $file
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['data_file']);
    }

}
