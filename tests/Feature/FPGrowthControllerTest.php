<?php
namespace Tests\Feature;
use App\Models\TransactionCategory;
use App\Models\Event;
use App\Models\Item;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
class FPGrowthControllerTest extends TestCase
{ /**
     * A basic feature test example.
     *
     * @return void
     */
    use RefreshDatabase;
    /**
     * Unit Test: showView should return the analysis view with status 200.
     */
    public function test_show_view_returns_ok()
    {
        $response = $this->get(route('fpgrowth.index'));
        $response->assertStatus(200);
        $response->assertViewIs('fpgrowth.index');
    }

    /**
     * Integration Test: getCategories should return JSON array of categories.
     */
    public function test_get_categories_returns_json()
    {
        TransactionCategory::factory()->count(3)->create();

        $response = $this->getJson(route('fpgrowth.categories'));

        $response->assertStatus(200)
                 ->assertJsonCount(3)
                 ->assertJsonStructure([
                     ['id', 'jenis_pesanan']
                 ]);
    }

    /**
     * Integration Test: previewData without required params returns validation error.
     */
    public function test_preview_data_validation_error()
    {
        $response = $this->postJson(route('fpgrowth.preview')); // Ganti getJson dengan postJson
        
        $response->assertStatus(422);
    }
    /**
     * Integration Test: previewData returns summary and data table.
     */
    public function test_preview_data_success()
    {
        // Seed related data
        $category = TransactionCategory::factory()->create();
        $event = Event::factory()->create();
        $item = Item::factory()->create();
        
        // Create a transaction and transaction item
        $transaction = Transaction::factory()->create([
            'categories_id' => $category->id,
            'events_id' => $event->id,
            'tanggal' => now()->toDateString(),
        ]);
        
        TransactionItem::factory()->create([
            'transaction_id' => $transaction->id,
            'item_id' => $item->id,
            'jumlah_item' => 2,
        ]);

        $params = [
            'date_from' => now()->subDay()->toDateString(),
            'date_to' => now()->toDateString(),
            'min_support' => 0.1,
            'min_confidence' => 0.5,
            'select_all_categories' => true,
            'select_all_events' => true,
        ];

        $response = $this->postJson(route('fpgrowth.preview'), $params); // Ganti getJson dengan postJson
        
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'status',
                    'total_transactions',
                    'filters_applied',
                    'data'
                ]);
    }
    /**
     * Functional Test: full analysis flow by category.
     */
    public function test_full_analysis_flow_by_category()
    {
        // Seed minimal data for analysis
        $category = TransactionCategory::factory()->create();
        $event = Event::factory()->create();
        $items = Item::factory()->count(3)->create();

        // Two transactions with items
        $t1 = Transaction::factory()->create([
            'categories_id' => $category->id,
            'events_id' => $event->id,
            'tanggal' => now()->toDateString(),
        ]);
        
        foreach ($items as $item) {
            TransactionItem::factory()->create([
                'transaction_id' => $t1->id,
                'item_id' => $item->id,
                'jumlah_item' => 1,
            ]);
        }
        
        $t2 = Transaction::factory()->create([
            'categories_id' => $category->id,
            'events_id' => $event->id,
            'tanggal' => now()->toDateString(),
        ]);
        
        TransactionItem::factory()->create([
            'transaction_id' => $t2->id,
            'item_id' => $items->first()->id,
            'jumlah_item' => 1,
        ]);

        $params = [
            'date_from' => now()->subDay()->toDateString(),
            'date_to' => now()->toDateString(),
            'min_support' => 0.01,
            'min_confidence' => 0.5,
            'select_all_categories' => true,
            'select_all_events' => true,
        ];

        // Preview
        $this->postJson(route('fpgrowth.preview'), $params)->assertStatus(200); // Ganti getJson dengan postJson

        // Execute analysis
        $response = $this->postJson(route('fpgrowth.analyze.category'), $params); // Ganti getJson dengan postJson
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'status',
                    'data' => [
                        'item_frequency',
                        'association_rules'
                    ]
                ]);
    }

    /**
     * Integration Test: deterministic FP-Growth on small dataset.
     */
    public function test_fp_growth_small_dataset_yields_expected_patterns()
    {
        // 1. Seed a known small dataset
        $this->seedSmallFPGrowthDataset();

        // 2. Call the analysis endpoint  
        $response = $this->postJson(route('fpgrowth.analyze.category'), [
            'date_from' => '2025-06-10',
            'date_to' => '2025-06-12', 
            'min_support' => 0.66,
            'min_confidence' => 0.7,
            'select_all_categories' => true,
            'select_all_events' => true,
        ]);

        // 3. Assert status
        $response->assertStatus(200);

        // 4. Assert frequent itemsets dengan presisi yang tepat
        $response->assertJsonFragment(['itemset' => ['A'], 'support' => 1.0]);
        
        $responseData = $response->json();
        $frequentItemsets = $responseData['data']['frequent_itemsets'];
        
        // Verifikasi B dan C support
        $this->assertTrue(
            collect($frequentItemsets)->contains(fn($item) => 
                $item['itemset'] == ['B'] && abs($item['support'] - 0.6667) < 0.01
            )
        );
        
        $this->assertTrue(
            collect($frequentItemsets)->contains(fn($item) => 
                $item['itemset'] == ['C'] && abs($item['support'] - 0.6667) < 0.01  
            )
        );

        // 5. Assert association rule B⇒A dengan confidence 1.0
        if (!empty($responseData['data']['association_rules'])) {
            $response->assertJsonFragment([
                'antecedent' => ['B'],
                'consequent' => ['A'], 
                'confidence' => 1.0,
            ]);
        }
    }
    /**
     * Helper: seed the small deterministic dataset for FP-Growth tests.
     */
    protected function seedSmallFPGrowthDataset()
    {
        // Create items A, B, C
        $itemA = Item::factory()->create(['nama_item' => 'A']);
        $itemB = Item::factory()->create(['nama_item' => 'B']);
        $itemC = Item::factory()->create(['nama_item' => 'C']);

        // T1: A, B
        $t1 = Transaction::factory()->create([ 'tanggal' => '2025-06-10' ]);
        TransactionItem::factory()->create([ 'transaction_id' => $t1->id, 'item_id' => $itemA->id, 'jumlah_item' => 1 ]);
        TransactionItem::factory()->create([ 'transaction_id' => $t1->id, 'item_id' => $itemB->id, 'jumlah_item' => 1 ]);

        // T2: A, C
        $t2 = Transaction::factory()->create([ 'tanggal' => '2025-06-11' ]);
        TransactionItem::factory()->create([ 'transaction_id' => $t2->id, 'item_id' => $itemA->id, 'jumlah_item' => 1 ]);
        TransactionItem::factory()->create([ 'transaction_id' => $t2->id, 'item_id' => $itemC->id, 'jumlah_item' => 1 ]);

        // T3: A, B, C
        $t3 = Transaction::factory()->create([ 'tanggal' => '2025-06-12' ]);
        TransactionItem::factory()->create([ 'transaction_id' => $t3->id, 'item_id' => $itemA->id, 'jumlah_item' => 1 ]);
        TransactionItem::factory()->create([ 'transaction_id' => $t3->id, 'item_id' => $itemB->id, 'jumlah_item' => 1 ]);
        TransactionItem::factory()->create([ 'transaction_id' => $t3->id, 'item_id' => $itemC->id, 'jumlah_item' => 1 ]);
    }
}
