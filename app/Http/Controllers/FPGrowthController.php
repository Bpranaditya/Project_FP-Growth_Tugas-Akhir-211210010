<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\Item;
use App\Models\TransactionItem; 
use App\Models\TransactionCategory;
use App\Models\Event; 
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\View;
class FPGrowthController extends Controller
{   private $minSupport;
    private $minConfidence;
    private $totalTransactions;
    public function __construct()
    {  $this->minSupport = max(1, min(100, 10)); // Default 10%
        $this->minConfidence = max(1, min(100, 20)); // Default 20%
    }
    public function showView(){
        $categories = TransactionCategory::orderBy('jenis_pesanan')->get();
        $events = Event::orderBy('jenis_acara')->get();
        $items = Item::orderBy('nama_item')->get();    
        return view('fpgrowth.index', compact('categories', 'events', 'items'));
    }/** * Get categories untuk dropdown*/
    public function getCategories() {
        $categories = TransactionCategory::orderBy('jenis_pesanan')->get();
        return response()->json($categories);
    }/*** Get events untuk dropdown*/
    public function getEvents(){
        $events = Event::orderBy('jenis_acara')->get();
        return response()->json($events);
    }/*** Get items untuk dropdown */
    public function getItems() {
        $items = Item::orderBy('nama_item')->get();
        return response()->json($items);
    }
    /*** Preview data transaksi sebelum analisis*/
    public function previewData(Request $request){
      Log::info('Preview Data Request:', $request->all());
        $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            'category_ids' => 'nullable|array',
            'event_ids' => 'nullable|array',
            'item_name' => 'nullable|string',
            'select_all_categories' => 'nullable|boolean',
            'select_all_events' => 'nullable|boolean',
            'operator' => 'nullable|in:and,or'
        ]);

    $minSupport = $request->get('min_support', 10) / 100; // Konversi % ke desimal
    $minConfidence = $request->get('min_confidence', 20) / 100; // Konversi % ke desimal
    
    $this->minSupport = $minSupport;
    $this->minConfidence = $minConfidence;
    // Konversi boolean dari string jika perlu
    $selectAllCategories = filter_var($request->get('select_all_categories'), FILTER_VALIDATE_BOOLEAN);
    $selectAllEvents = filter_var($request->get('select_all_events'), FILTER_VALIDATE_BOOLEAN);
    $dateFrom = Carbon::parse($request->get('date_from'))->format('Y-m-d');
    $dateTo = Carbon::parse($request->get('date_to'))->format('Y-m-d');
    $categoryIds = $request->get('category_ids', []);
    $eventIds = $request->get('event_ids', []);
    $itemName = $request->get('item_name');
    $operator = $request->get('operator', 'and');
     // Validasi item jika dipilih
        if ($itemName) {
            $item = Item::whereRaw('LOWER(nama_item) = ?', [strtolower($itemName)])->first();
            if (!$item) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Item '{$itemName}' tidak ditemukan dalam database"
                ], 404);
            }
            $itemName = $item->nama_item; // Gunakan nama yang benar dari DB
        }// Handle select all
        if ($selectAllCategories || $selectAllEvents) {
            $availableIds = $this->getAvailableIdsInDateRange($dateFrom, $dateTo);           
            if ($selectAllCategories) {
                $categoryIds = $availableIds['category_ids'];}
            if ($selectAllEvents) {
                $eventIds = $availableIds['event_ids'];}
        }// Build query
        $query = Transaction::with(['transactionItems.item', 'category', 'event']);
        $query->whereDate('tanggal', '>=', $dateFrom);
        $query->whereDate('tanggal', '<=', $dateTo); 
        // Apply segment filters
        $this->applySegmentFilters($query, $categoryIds, $eventIds, $operator, $selectAllCategories, $selectAllEvents);
        $transactions = $query->orderBy('tanggal', 'desc')->get();
        // Transform untuk preview
        $previewData = [];
        foreach ($transactions as $transaction) {
            $items = [];
            if ($transaction->transactionItems) {
                foreach ($transaction->transactionItems as $transactionItem) {
                    if ($transactionItem->item && $transactionItem->item->nama_item) {
                        $items[] = $transactionItem->item->nama_item;
                    }}
            }// Filter berdasarkan item jika dipilih
            if ($itemName && !in_array($itemName, $items)) {
                continue;}   
            if (!empty($items)) {
                $previewData[] = [
                    'id' => $transaction->id,
                    'tanggal' => $transaction->tanggal ? Carbon::parse($transaction->tanggal)->format('d/m/Y') : '-',
                    'kategori' => $transaction->category ? $transaction->category->jenis_pesanan : 'Tidak Ada Kategori',
                    'event' => $transaction->event ? $transaction->event->jenis_acara : 'Tidak Ada Acara',
                    'items' => $items,
                    'items_string' => implode(', ', $items),
                    'jumlah_items' => count($items),
                    'harga_total' => $transaction->harga_total
                ];
            }
        }    return response()->json([
                'status' => 'success',
                'data' => $previewData,
                'total_transactions' => count($previewData),
                'filters_applied' => $this->getAppliedFilters($categoryIds, $eventIds, $dateFrom, $dateTo, $operator, $selectAllCategories, $selectAllEvents)
            ]);
        }
        public function index(Request $request){
            $minSupport = $request->get('min_support', 10) / 100;
            $minConfidence = $request->get('min_confidence', 20) / 100;
            $dateFrom = $request->get('date_from');
            $dateTo = $request->get('date_to');
            $this->minSupport = $minSupport;
            $this->minConfidence = $minConfidence;
            // Analisis data
            $analysis = $this->performFpGrowthAnalysis($dateFrom, $dateTo);   
            return response()->json([
                'status' => 'success',
                'data' => $analysis,
                'parameters' => [
                    'min_support' => $minSupport,
                    'min_confidence' => $minConfidence,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'total_transactions' => $this->totalTransactions
                ]]);
        }
        /*** Ambil data transaksi dengan item-itemnya*/
        private function getTransactionData($dateFrom = null, $dateTo = null){
            $query = Transaction::select(['id', 'tanggal', 'categories_id', 'events_id'])
                ->with([
                    'transactionItems:id,transaction_id,item_id,jumlah_item',
                    'transactionItems.item:id,nama_item',
                    'category:id,jenis_pesanan',
                    'event:id,jenis_acara'
                ]);
            if ($dateFrom) {
                $dateFrom = Carbon::parse($dateFrom)->format('Y-m-d');
                $query->whereDate('tanggal', '>=', $dateFrom);}
            if ($dateTo) {
                $dateTo = Carbon::parse($dateTo)->format('Y-m-d');
                $query->whereDate('tanggal', '<=', $dateTo);}// Gunakan chunk untuk dataset besar
            $transactionData = [];
            $query->chunk(100, function ($transactions) use (&$transactionData) {
                foreach ($transactions as $transaction) {
                    $items = [];
                    if ($transaction->transactionItems && $transaction->transactionItems->count() > 0) {
                        foreach ($transaction->transactionItems as $transactionItem) {
                            if ($transactionItem->item && 
                                !empty($transactionItem->item->nama_item) && 
                                !in_array($transactionItem->item->nama_item, $items)) {
                                $items[] = $transactionItem->item->nama_item;
                            }}
                    }
                    if (!empty($items)) {
                        $transactionData[] = [
                            'transaction_id' => $transaction->id,
                            'items' => $items,
                            'date' => $transaction->tanggal ? Carbon::parse($transaction->tanggal)->format('Y-m-d') : null,
                            'category' => $transaction->category ? $transaction->category->jenis_pesanan : null,
                            'event' => $transaction->event ? $transaction->event->jenis_acara : null
                        ];}
                }
            });
            return $transactionData;
        }/*** Melakukan analisis FP-Growth*/
        private function performFpGrowthAnalysis($dateFrom = null, $dateTo = null)
        {   
            try {// 1. Ambil data transaksi
                $transactions = $this->getTransactionData($dateFrom, $dateTo);
                $this->totalTransactions = count($transactions);
                if ($this->totalTransactions == 0) {
                    return [
                        'frequent_itemsets' => [],
                        'association_rules' => [],
                        'message' => 'Tidak ada data transaksi untuk dianalisis'
                    ];}
                Log::info("FP-Growth: Processing {$this->totalTransactions} transactions");
                // 2. Hitung item frequency
                $itemFrequency = $this->calculateItemFrequency($transactions);       
                // 3. Filter item yang memenuhi minimum support
                $frequentItems = $this->filterFrequentItems($itemFrequency);
                if (empty($frequentItems)) {
                    return [
                        'frequent_itemsets' => [],
                        'association_rules' => [],
                        'message' => 'Tidak ada item yang memenuhi minimum support'
                    ];}// 4. Sort item berdasarkan frequency (descending)
                arsort($frequentItems);
                // 5. Build FP-Tree 
                $frequentItemsets = $this->buildFpTreeAndMine($transactions, $frequentItems);
                // 6. Generate association rules
                $associationRules = $this->generateAssociationRules($frequentItemsets);
                Log::info("FP-Growth: Generated " . count($frequentItemsets) . " frequent itemsets and " . count($associationRules) . " association rules");
                return [
                    'frequent_itemsets' => $frequentItemsets,
                    'association_rules' => $associationRules,
                    'item_frequency' => $itemFrequency,
                    'frequent_items' => $frequentItems
                ];
            }catch (\Exception $e) {
                Log::error('FP-Growth Analysis Error: ' . $e->getMessage());
                throw $e;}
    }
    /* Hitung frequency setiap item*/
    private function calculateItemFrequency($transactions){
        $itemFrequency = [];
        foreach ($transactions as $transaction) {
            foreach ($transaction['items'] as $item) {
                if (!isset($itemFrequency[$item])) {
                    $itemFrequency[$item] = 0;}
                $itemFrequency[$item]++;
            }}   
        return $itemFrequency;
    }/*Filter item yang memenuhi minimum support*/
    private function filterFrequentItems($itemFrequency){
        $minSupportCount = $this->minSupport * $this->totalTransactions; 
        $frequentItems = [];  
        foreach ($itemFrequency as $item => $frequency) {
            if ($frequency >= $minSupportCount) {
                $frequentItems[$item] = $frequency;
            }   
        } 
        return $frequentItems;
    }/*Build FP-Tree dan mining frequent itemsets*/
    private function buildFpTreeAndMine($transactions, $frequentItems){   
        $frequentItemsets = [];      
        // 1-itemsets (sudah ada di $frequentItems)
        foreach ($frequentItems as $item => $frequency) {
            $support = $frequency / $this->totalTransactions;
            $frequentItemsets[] = [
                'itemset' => [$item],
                'support_count' => $frequency,
                'support' => round($support, 4),
                'size' => 1
            ];}
        // Build FP-Tree
        $fpTree = $this->buildOptimizedFpTree($transactions, $frequentItems);
        // Mine frequent itemsets 
        $minedItemsets = $this->mineFrequentItemsetsOptimized($fpTree, $frequentItems);
        // Gabungkan dengan 1-itemsets
        $frequentItemsets = array_merge($frequentItemsets, $minedItemsets);
        // Sort berdasarkan support descending
        usort($frequentItemsets, function($a, $b) {
            return $b['support'] <=> $a['support'];}); 
        return $frequentItemsets;
    }
    private function buildOptimizedFpTree($transactions, $frequentItems){
        // Inisialisasi dengan struktur yang lebih efisien
        $fpTree = [
            'children' => [],
            'count' => 0,
            'item' => null,
            'parent' => null
        ];
        $headerTable = [];
        // Pre-sort frequent items untuk konsistensi
        $sortedFrequentItems = $frequentItems;
        arsort($sortedFrequentItems);
        foreach ($transactions as $transaction) {
            if (!isset($transaction['items']) || !is_array($transaction['items'])) {
                continue;
            }// Filter dan sort items berdasarkan frequency order
            $filteredItems = [];
            foreach ($transaction['items'] as $item) {
                if (isset($frequentItems[$item])) {
                    $filteredItems[$item] = $frequentItems[$item];
                }
            }// Sort berdasarkan pre-sorted order
            $sortedItems = [];
            foreach ($sortedFrequentItems as $item => $freq) {
                if (isset($filteredItems[$item])) {
                    $sortedItems[] = $item;
                }
            }
            if (!empty($sortedItems)) {
                $this->insertItemsIntoTree($fpTree, $sortedItems, $headerTable);}
        }
        return [
            'tree' => $fpTree,
            'header_table' => $headerTable
        ];
    }/*** Insert items ke dalam FP-Tree*/
    private function insertItemsIntoTree(&$currentNode, $items, &$headerTable){
        if (empty($items)) {
            return;}
        $firstItem = array_shift($items);
        // Cari apakah item sudah ada di children
        $found = false;
        if (isset($currentNode['children']) && is_array($currentNode['children'])) {
            foreach ($currentNode['children'] as $key => &$child) {
                if (isset($child['item']) && $child['item'] === $firstItem) {
                    $child['count']++;
                    $found = true;
                    $this->insertItemsIntoTree($child, $items, $headerTable);
                    break;}
            }unset($child); // Break reference
        }
        if (!$found) {// Buat node baru
            $newNode = [
                'item' => $firstItem,
                'count' => 1,
                'children' => [],
                'parent' => &$currentNode];
        if (!isset($currentNode['children'])) {
            $currentNode['children'] = [];}
            $currentNode['children'][] = $newNode;
            $nodeIndex = count($currentNode['children']) - 1;
            // Update header table
            if (!isset($headerTable[$firstItem])) {
                $headerTable[$firstItem] = [];}
            $headerTable[$firstItem][] = &$currentNode['children'][$nodeIndex];
        // Lanjutkan dengan item berikutnya
            $this->insertItemsIntoTree($currentNode['children'][$nodeIndex], $items, $headerTable);
        }
    }
/* Generate conditional pattern base untuk item tertentu*/
    private function generateConditionalPatternBase($nodes){   
        $conditionalPatternBase = [];
        foreach ($nodes as $node) {
            $path = [];
            $currentNode = $node['parent'];
            // Trace path ke root
            while (isset($currentNode['parent']) && $currentNode['parent'] !== null && isset($currentNode['parent']['item']) && 
                $currentNode['parent']['item'] !== null) {             
                $path[] = $currentNode['parent']['item'];
                $currentNode = $currentNode['parent']; //Pindah ke node parent untuk iterasi berikutnya           
                // Safety check untuk mencegah loop tak terhingga jika ada circular reference
                if (count($path) > 500) {
                    break;}
            }
            if (!empty($path)) {
                $conditionalPatternBase[] = [
                    'pattern' => array_reverse($path),'count' => $node['count'] //menyimpan pattern
                ];}
        }return $conditionalPatternBase;
    }/* Get frequent items untuk conditional FP-tree*/
    private function getConditionalFrequentItems($conditionalPatternBase, $minSupportCount){
        $itemCounts = []; 
        foreach ($conditionalPatternBase as $pattern) {
            foreach ($pattern['pattern'] as $item) {
                if (!isset($itemCounts[$item])) {
                    $itemCounts[$item] = 0;}
                $itemCounts[$item] += $pattern['count'];}
        }// Filter berdasarkan minimum support
        $frequentItems = [];
        foreach ($itemCounts as $item => $count) {
            if ($count >= $minSupportCount) {
                $frequentItems[$item] = $count;
            }}return $frequentItems;
    }/*** Build conditional FP-tree*/
    private function buildConditionalFpTree($conditionalPatternBase, $frequentItems){
        $fpTree = [
            'children' => [],
            'count' => 0,
            'item' => null,
            'parent' => null
        ];       
        $headerTable = [];       
        foreach ($conditionalPatternBase as $pattern) {
            // Filter dan sort items
            $filteredItems = [];
            foreach ($pattern['pattern'] as $item) {
                if (isset($frequentItems[$item])) {
                    $filteredItems[$item] = $frequentItems[$item];}
            }  
            arsort($filteredItems);
            $sortedItems = array_keys($filteredItems);         
            if (!empty($sortedItems)) {
                $this->insertItemsIntoTreeWithCount($fpTree, $sortedItems, $headerTable, $pattern['count']);
                }
        } return [
            'tree' => $fpTree,
            'header_table' => $headerTable  ];
    }
    private function insertItemsIntoTreeWithCount(&$currentNode, $items, &$headerTable, $count){
        if (empty($items)) {
            return; } 
        $firstItem = array_shift($items);   

        $found = false;
        if (isset($currentNode['children']) && is_array($currentNode['children'])) {
            foreach ($currentNode['children'] as $key => &$child) {
                if (isset($child['item']) && $child['item'] === $firstItem) {
                    $child['count'] += $count;
                    $found = true;
                    $this->insertItemsIntoTreeWithCount($child, $items, $headerTable, $count);
                    break;
                }
            }   unset($child);
        }        
        if (!$found) {
            // Buat node baru dengan count yang sesuai
            $newNode = [
                'item' => $firstItem,
                'count' => $count, // Set count dari pattern
                'children' => [],
                'parent' => &$currentNode
            ];
            if (!isset($currentNode['children'])) {
            $currentNode['children'] = [];}  
            $currentNode['children'][] = &$newNode;
            $nodeIndex = count($currentNode['children']) - 1;
            // Update header table
            if (!isset($headerTable[$firstItem])) {
                $headerTable[$firstItem] = [];}
            $headerTable[$firstItem][] = &$currentNode['children'][$nodeIndex];
        // Lanjutkan dengan item berikutnya
            $this->insertItemsIntoTreeWithCount($currentNode['children'][$nodeIndex], $items, $headerTable, $count);
        }
    }
    private function mineFrequentItemsetsOptimized($fpTree, $frequentItems, $suffix = [], $depth = 0){       
        $frequentItemsets = [];
        $headerTable = $fpTree['header_table'];
        $minSupportCount = $this->minSupport * $this->totalTransactions;     
        $sortedItems = $frequentItems;
        asort($sortedItems);
        $itemsToProcess = array_keys($sortedItems);
        foreach ($itemsToProcess as $item) {
            if (!isset($headerTable[$item])) {
                continue;}              
            $newItemset = array_merge([$item], $suffix);           
            $totalSupport = 0;          
            foreach ($headerTable[$item] as $node) {
                $totalSupport += $node['count'];}                   
                $support = $totalSupport / $this->totalTransactions;
                $frequentItemsets[] = [
                    'itemset' => $newItemset,
                    'support_count' => $totalSupport,
                    'support' => round($support, 4),
                    'size' => count($newItemset)
                ];
                    $conditionalPatternBase = $this->generateConditionalPatternBase($headerTable[$item]);                     
                    if (!empty($conditionalPatternBase)){ 
                        $conditionalFrequentItems = $this->getConditionalFrequentItems($conditionalPatternBase, $minSupportCount);                       
                        if (!empty($conditionalFrequentItems)) {
                            $conditionalFpTree = $this->buildConditionalFpTree($conditionalPatternBase, $conditionalFrequentItems);
                            if (!empty($conditionalFpTree['header_table'])) {
                                $subItemsets = $this->mineFrequentItemsetsOptimized($conditionalFpTree, $conditionalFrequentItems, $newItemset, $depth + 1);
                                $frequentItemsets = array_merge($frequentItemsets, $subItemsets);
                            }
                        }
                    }
        }
        return $frequentItemsets;
    }
    /* Generate rules dari satu itemset*/
    private function generateRulesFromItemset($itemset, $itemsetSupport, $frequentItemsets){
        $rules = [];
        $itemCount = count($itemset); 
        // Generate semua subset non-empty sebagai antecedent
        for ($i = 1; $i < (1 << $itemCount) - 1; $i++) {
            $antecedent = [];
            $consequent = [];      
            for ($j = 0; $j < $itemCount; $j++) {
                if ($i & (1 << $j)) {
                    $antecedent[] = $itemset[$j];
                } else {
                    $consequent[] = $itemset[$j];}
            }   // Hitung confidence
            $antecedentSupport = $this->findItemsetSupport($antecedent, $frequentItemsets);   
            if ($antecedentSupport > 0) {
                $confidence = $itemsetSupport / $antecedentSupport;
                if ($confidence >= $this->minConfidence) {                 
                    $consequentSupport = $this->findItemsetSupport($consequent, $frequentItemsets);
                    $rules[] = [
                        'antecedent' => $antecedent,
                        'consequent' => $consequent,
                        'support' => round($itemsetSupport, 4),
                        'confidence' => round($confidence, 4),
                        'antecedent_support' => round($antecedentSupport, 4),
                        'consequent_support' => round($consequentSupport, 4)
                    ];}
            }
        }return $rules;
    }
    /* Generate association rules dari frequent itemsets*/
   private function generateAssociationRules($frequentItemsets)
    {   $associationRules = [];
        $multiItemsets = array_filter($frequentItemsets, function($itemset) {
            return $itemset['size'] >= 2; 
        });
        // Sort berdasarkan size dan support untuk prioritas
        usort($multiItemsets, function($a, $b) {
            if ($a['size'] == $b['size']) {
                return $b['support'] <=> $a['support'];}
            return $a['size'] <=> $b['size'];
        });
        // Limit jumlah itemsets yang diproses untuk performa
        foreach ($multiItemsets as $itemsetData) {
            $itemset = $itemsetData['itemset'];
            $itemsetSupport = $itemsetData['support'];   
            // Generate semua kemungkinan antecedent dan consequent
            $rules = $this->generateRulesFromItemset($itemset, $itemsetSupport, $frequentItemsets);
            $associationRules = array_merge($associationRules, $rules);
        }
        usort($associationRules, function($a, $b) {
            return $b['confidence'] <=> $a['confidence'];
        });
        return $associationRules;
    }   /*** Cari support dari itemset dalam frequent itemsets*/
    private function findItemsetSupport($itemset, $frequentItemsets){
        foreach ($frequentItemsets as $frequentItemset) {
            if (count($frequentItemset['itemset']) == count($itemset)) {
                $match = true;
                foreach ($itemset as $item) {
                    if (!in_array($item, $frequentItemset['itemset'])) {
                        $match = false;
                        break;}}
                if ($match) {
                    return $frequentItemset['support'];
                }
            }
        }return 0;
    } /***   untuk mendapatkan item recommendations berdasarkan item tertentu*/
    public function getRecommendations(Request $request){
        $itemName = $request->get('item');
        $minConfidence = $request->get('min_confidence');
        $limit = $request->get('limit', 5);       
        // Tambahkan parameter filtering sederhana
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');       
        if (!$itemName) {
            return response()->json([
                'status' => 'error',
                'message' => 'Parameter item diperlukan'
            ], 400);}
        // Cek apakah item exists
        $item = Item::where('nama_item', $itemName)->first();
        if (!$item) {
            return response()->json([
                'status' => 'error',
                'message' => 'Item tidak ditemukan'
            ], 404);}
        $this->minConfidence = $minConfidence;
        // Lakukan analisis dengan filtering tanggal
        $analysis = $this->performFpGrowthAnalysis($dateFrom, $dateTo);
        // Filter rules yang memiliki item sebagai antecedent
        $recommendations = [];
        foreach ($analysis['association_rules'] as $rule) {
            if (in_array($itemName, $rule['antecedent'])) {
                $recommendations[] = [
                    'recommended_items' => $rule['consequent'],
                    'confidence' => $rule['confidence'],
                    'support' => $rule['support']
                ];}
        }
        // Sort by confidence dan limit
        usort($recommendations, function($a, $b) {
            return $b['confidence'] <=> $a['confidence'];
        });
        $recommendations = array_slice($recommendations, 0, $limit);
        return response()->json([
            'status' => 'success',
            'item' => $itemName,
            'recommendations' => $recommendations,
            'total_recommendations' => count($recommendations),
            'filters_applied' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo
            ]
        ]);
    }
    /***   untuk mendapatkan statistik frequent items*/
    public function getFrequentItemsStats(Request $request){
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $minSupport = $request->get('min_support', 10) / 100;
        $this->minSupport = $minSupport; 
        $transactions = $this->getTransactionData($dateFrom, $dateTo);
        $this->totalTransactions = count($transactions);     
        if ($this->totalTransactions == 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ada data transaksi'
            ]);
        }
        $itemFrequency = $this->calculateItemFrequency($transactions);
        $frequentItems = $this->filterFrequentItems($itemFrequency);
        // Format untuk response
        $stats = [];
        foreach ($frequentItems as $item => $frequency) {
            $support = $frequency / $this->totalTransactions;
            $stats[] = [
                'item' => $item,
                'frequency' => $frequency,
                'support' => round($support, 4),
                'percentage' => round($support * 100, 2) . '%'
            ];}
        // Sort by frequency descending
        usort($stats, function($a, $b) {
            return $b['frequency'] <=> $a['frequency'];
        }); 
        return response()->json([
            'status' => 'success',
            'total_transactions' => $this->totalTransactions,
            'min_support' => $minSupport,
            'frequent_items' => $stats,
            'total_frequent_items' => count($stats)
        ]);
    }
    /***   untuk analisis berdasarkan kategori atau event*/
    public function analyzeByCategory(Request $request){
        // Validasi input
        $request->validate([
            'category_id' => 'nullable|integer|exists:transaction_categories,id', 
            'event_id' => 'nullable|integer|exists:events,id', 
            'event_ids' => 'nullable|array',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'operator' => 'nullable|in:and,or',
            'min_support' => 'nullable|numeric|min:1|max:100', // Ubah validasi ke 1-100
            'min_confidence' => 'nullable|numeric|min:1|max:100', // Ubah validasi ke 1-100
            'category_ids' => 'nullable|array', 
            'select_all_categories' => 'nullable|boolean', // Tambahan untuk select all categories
            'select_all_events' => 'nullable|boolean',     // Tambahan untuk select all events
        ]);
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $categoryId = $request->get('category_id');
        $eventId = $request->get('event_id');
        $categoryIds = $request->get('category_ids', []);
        $eventIds = $request->get('event_ids', []);
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $operator = $request->get('operator', 'and');
        $minSupport = $request->get('min_support', 10) / 100;
        $minConfidence = $request->get('min_confidence', 20) / 100;
        $selectAllCategories = $request->get('select_all_categories', false);
        $selectAllEvents = $request->get('select_all_events', false);
        $this->minSupport = $minSupport;
        $this->minConfidence = $minConfidence;
        // Handle single selections
        if ($categoryId) {
            $categoryIds[] = $categoryId;}
        if ($eventId) {
            $eventIds[] = $eventId;}
        // Jika select all categories atau events, dapatkan semua ID yang tersedia dalam rentang tanggal
        if ($selectAllCategories || $selectAllEvents) {
            $availableIds = $this->getAvailableIdsInDateRange($dateFrom, $dateTo); 
            if ($selectAllCategories) {
                $categoryIds = $availableIds['category_ids'];}
            if ($selectAllEvents) {
                $eventIds = $availableIds['event_ids'];} 
            }// Build query dengan berbagai kombinasi filter
        $query = Transaction::with(['transactionItems.item', 'category', 'event']);
        // Filter berdasarkan tanggal (prioritas tertinggi)
        if ($dateFrom) {$query->whereDate('tanggal', '>=', $dateFrom);}
        if ($dateTo) {$query->whereDate('tanggal', '<=', $dateTo);}
        // Aplikasikan filter kategori dan event
        $this->applySegmentFilters($query, $categoryIds, $eventIds, $operator, $selectAllCategories, $selectAllEvents);
        $transactions = $query->get();
        // Transform data dengan penanganan null yang lebih baik
        $transactionData = [];
        foreach ($transactions as $transaction) {$items = [];
            if ($transaction->transactionItems) {
                foreach ($transaction->transactionItems as $transactionItem) { 
                    if ($transactionItem->item && $transactionItem->item->nama_item) {
                        if (!in_array($transactionItem->item->nama_item, $items)) {
                            $items[] = $transactionItem->item->nama_item;
                        }}
                }}
            if (!empty($items)) {
                $transactionData[] = [
                    'transaction_id' => $transaction->id,
                    'items' => $items,
                    'date' => $transaction->tanggal ? Carbon::parse($transaction->tanggal)->format('Y-m-d') : null,
                    'category' => $transaction->category ? $transaction->category->jenis_pesanan : 'Tidak Ada Kategori',
                    'event' => $transaction->event ? $transaction->event->jenis_acara : 'Tidak Ada Event'
                ];}
        }$this->totalTransactions = count($transactionData);
        if ($this->totalTransactions == 0) {
            return response()->json([
                'status' => 'success','message' => 'Tidak ada data transaksi untuk filter yang diberikan',
                'filters_applied' => $this->getAppliedFilters($categoryIds, $eventIds, $dateFrom, $dateTo, $operator, $selectAllCategories, $selectAllEvents),
                'data' => [
                    'frequent_itemsets' => [],'association_rules' => []
                ]
            ]);
        }// Lakukan analisis FP-Growth
        $itemFrequency = $this->calculateItemFrequency($transactionData);
        $frequentItems = $this->filterFrequentItems($itemFrequency);
        if (empty($frequentItems)) {
            return response()->json([
                'status' => 'success',
                'message' => 'Tidak ada item yang memenuhi minimum support',
                'filters_applied' => $this->getAppliedFilters($categoryIds, $eventIds, $dateFrom, $dateTo, $operator, $selectAllCategories, $selectAllEvents),
                'data' => [
                    'frequent_itemsets' => [],
                    'association_rules' => []
                ]
            ]);}
        arsort($frequentItems);
        $frequentItemsets = $this->buildFpTreeAndMine($transactionData, $frequentItems);
        $associationRules = $this->generateAssociationRules($frequentItemsets);
        return response()->json([
            'status' => 'success',
            'filters_applied' => $this->getAppliedFilters($categoryIds, $eventIds, $dateFrom, $dateTo, $operator, $selectAllCategories, $selectAllEvents),
            'parameters' => [
                'min_support' => $minSupport,
                'min_confidence' => $minConfidence,
                'total_transactions' => $this->totalTransactions
            ],
            'data' => [
                'frequent_itemsets' => $frequentItemsets,
                'association_rules' => $associationRules,
                'item_frequency' => $itemFrequency
            ]
        ]);
    }
    private function applySegmentFilters($query, $categoryIds, $eventIds, $operator, $selectAllCategories = false, $selectAllEvents = false)
    {
        $hasCategories = !empty($categoryIds);
        $hasEvents = !empty($eventIds);
        // Jika select all categories atau events, tidak perlu filter apapun untuk yang dipilih "all"
        if ($selectAllCategories && $selectAllEvents) {
            // Tidak ada filter tambahan ambil semua data dalam rentang tanggal tertentu
            return;
        }if ($selectAllCategories && $hasEvents) {
            // Pilih semua kategori, tapi filter event tertentu
            $query->where(function($q) use ($eventIds) {
                $q->whereIn('events_id', $eventIds)->orWhereNull('events_id');
            });
        } elseif ($selectAllEvents && $hasCategories) {
            // Pilih semua event, tapi filter kategori tertentu
            $query->where(function($q) use ($categoryIds) {
                $q->whereIn('categories_id', $categoryIds)->orWhereNull('categories_id');
            });
        } elseif ($hasCategories && $hasEvents) {
            if ($operator === 'or') {
                $query->where(function($q) use ($categoryIds, $eventIds) {
                    $q->where(function($subQ) use ($categoryIds) {
                        $subQ->whereIn('categories_id', $categoryIds)->orWhereNull('categories_id');
                    })->orWhere(function($subQ) use ($eventIds) {
                        $subQ->whereIn('events_id', $eventIds)->orWhereNull('events_id');
                    });
                });
            } else {
                $query->where(function($q) use ($categoryIds) {
                    $q->whereIn('categories_id', $categoryIds)->orWhereNull('categories_id');
                })->where(function($q) use ($eventIds) {
                    $q->whereIn('events_id', $eventIds)->orWhereNull('events_id');
                });
            }
        } elseif ($hasCategories) {
            // Hanya filter kategori spesifik
            $query->where(function($q) use ($categoryIds) {
                $q->whereIn('categories_id', $categoryIds)->orWhereNull('categories_id');
            });
        } elseif ($hasEvents) {
            // Hanya filter event spesifik
            $query->where(function($q) use ($eventIds) {
                $q->whereIn('events_id', $eventIds)->orWhereNull('events_id');
            });
        }
    }
    private function getAppliedFilters($categoryIds, $eventIds, $dateFrom, $dateTo, $operator, $selectAllCategories = false, $selectAllEvents = false){
        return [
            'date_range' => [
                'from' => $dateFrom,
                'to' => $dateTo
            ],
            'categories' => [
                'ids' => $selectAllCategories ? 'ALL' : $categoryIds,
                'select_all' => $selectAllCategories,
                'operator' => !$selectAllCategories && !$selectAllEvents && !empty($categoryIds) && !empty($eventIds) ? $operator : null
            ],
            'events' => [
                'ids' => $selectAllEvents ? 'ALL' : $eventIds,
                'select_all' => $selectAllEvents,
                'operator' => !$selectAllCategories && !$selectAllEvents && !empty($categoryIds) && !empty($eventIds) ? $operator : null
            ],
            'filter_description' => $this->generateFilterDescription($categoryIds, $eventIds, $dateFrom, $dateTo, $operator, $selectAllCategories, $selectAllEvents)
        ];
    }/*** Generate deskripsi filter yang user-friendly*/
    private function generateFilterDescription($categoryIds, $eventIds, $dateFrom, $dateTo, $operator, $selectAllCategories = false, $selectAllEvents = false)
    {$descriptions = [];
        // Deskripsi tanggal
        if ($dateFrom && $dateTo) {
            $descriptions[] = "Periode: {$dateFrom} s/d {$dateTo}";
        } elseif ($dateFrom) {
            $descriptions[] = "Mulai dari: {$dateFrom}";
        } elseif ($dateTo) {
            $descriptions[] = "Sampai: {$dateTo}";
        }
        // Deskripsi kategori dan event
        $categoryDesc = $selectAllCategories ? "Semua Kategori" : "Kategori: " . implode(',', $categoryIds);
        $eventDesc = $selectAllEvents ? "Semua Acara" : "Acara: " . implode(',', $eventIds);
        if ($selectAllCategories && $selectAllEvents) {
            $descriptions[] = "Semua Kategori dan Semua Acara";
        } elseif ($selectAllCategories && !empty($eventIds)) {
            $descriptions[] = $categoryDesc . " dengan " . $eventDesc;
        } elseif ($selectAllEvents && !empty($categoryIds)) {
            $descriptions[] = $eventDesc . " dengan " . $categoryDesc;
        } elseif (!empty($categoryIds) && !empty($eventIds)) {
            if ($operator === 'or') {
                $descriptions[] = $categoryDesc . " ATAU " . $eventDesc;
            } else {
                $descriptions[] = $categoryDesc . " DAN " . $eventDesc;
            }
        } elseif (!empty($categoryIds)) {
            $descriptions[] = $categoryDesc;} 
            elseif (!empty($eventIds)) {
            $descriptions[] = $eventDesc;} 
            else {
            $descriptions[] = "Semua kategori dan event";}
            return implode(', ', $descriptions);
    }
    private function getAvailableIdsInDateRange($dateFrom = null, $dateTo = null){
        $query = Transaction::query();
        if ($dateFrom) {
            $query->whereDate('tanggal', '>=', $dateFrom);}
        if ($dateTo) {
            $query->whereDate('tanggal', '<=', $dateTo);}
        // Dapatkan semua category_ids dan event_ids yang unik (termasuk null)
        $categoryIds = $query->clone()->distinct()
            ->whereNotNull('categories_id')
            ->pluck('categories_id')
            ->toArray();
        $eventIds = $query->clone()->distinct()
            ->whereNotNull('events_id')
            ->pluck('events_id')
            ->toArray();
        // Check jika ada null values
        $hasNullCategories = $query->clone()->whereNull('categories_id')->exists();
        $hasNullEvents = $query->clone()->whereNull('events_id')->exists();
        return [
            'category_ids' => $categoryIds,
            'event_ids' => $eventIds,
            'has_null_categories' => $hasNullCategories,
            'has_null_events' => $hasNullEvents
        ];
    }
    public function analyzeByItem(Request $request){
        // Validasi input (sama dengan analyzeByCategory)
        $request->validate([
            'item_name' => 'nullable|string',
            'analysis_type' => 'nullable|in:item_focused,general',
            'category_id' => 'nullable|integer|exists:transaction_categories,id', 
            'event_id' => 'nullable|integer|exists:events,id', 
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'operator' => 'nullable|in:and,or',
            'min_support' => 'nullable|numeric|min:1|max:100', // Ubah validasi ke 1-100
            'min_confidence' => 'nullable|numeric|min:1|max:100', // Ubah validasi ke 1-100
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'integer|exists:transaction_categories,id',
            'event_ids' => 'nullable|array',
            'event_ids.*' => 'integer|exists:events,id',
            'select_all_categories' => 'nullable|boolean',
            'select_all_events' => 'nullable|boolean',
        ]);
        $itemName = trim($request->get('item_name'));
        $analysisType = $request->get('analysis_type', 'general');
        // Validasi item jika dipilih
        $item = Item::whereRaw('LOWER(nama_item) = ?', [strtolower($itemName)])->first();
        if (!$item) {
            return response()->json([
                'status' => 'error',
                'message' => "Item '{$itemName}' tidak ditemukan dalam database"
            ], 404);
        }
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $itemName = $item->nama_item;
        $categoryId = $request->get('category_id');
        $eventId = $request->get('event_id');
        $categoryIds = $request->get('category_ids', []);
        $eventIds = $request->get('event_ids', []);
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $operator = $request->get('operator', 'and');
        $minSupport = $request->get('min_support', 10) / 100;
        $minConfidence = $request->get('min_confidence', 20) / 100;
        $selectAllCategories = $request->get('select_all_categories', false);
        $selectAllEvents = $request->get('select_all_events', false);
        $this->minSupport = $minSupport;
        $this->minConfidence = $minConfidence;
        // Handle single selections
        if ($categoryId) {
            $categoryIds[] = $categoryId;}
        if ($eventId) {
            $eventIds[] = $eventId;}
        // Jika select all categories atau events
        if ($selectAllCategories || $selectAllEvents) {
            $availableIds = $this->getAvailableIdsInDateRange($dateFrom, $dateTo); 
            if ($selectAllCategories) {
                $categoryIds = $availableIds['category_ids'];}
            if ($selectAllEvents) {
                $eventIds = $availableIds['event_ids'];}
        }
        // Build query
        $query = Transaction::with(['transactionItems.item', 'category', 'event']);
        // Filter berdasarkan tanggal
        if ($dateFrom) {
            $query->whereDate('tanggal', '>=', $dateFrom);}
        if ($dateTo) {
            $query->whereDate('tanggal', '<=', $dateTo);}
        // Aplikasikan filter kategori dan event
        $this->applySegmentFilters($query, $categoryIds, $eventIds, $operator, $selectAllCategories, $selectAllEvents);
        $transactions = $query->get();
        // Transform data (sama dengan analyzeByCategory)
        $transactionData = [];
        foreach ($transactions as $transaction) {
            $items = [];
            if ($transaction->transactionItems) {
                foreach ($transaction->transactionItems as $transactionItem) { 
                    if ($transactionItem->item && $transactionItem->item->nama_item) {
                        if (!in_array($transactionItem->item->nama_item, $items)) {
                            $items[] = $transactionItem->item->nama_item;}
                    }
                }}
            if (!empty($items)) {
                $transactionData[] = [
                    'transaction_id' => $transaction->id,
                    'items' => $items,
                    'date' => $transaction->tanggal ? Carbon::parse($transaction->tanggal)->format('Y-m-d') : null,
                    'category' => $transaction->category ? $transaction->category->jenis_pesanan : 'Tidak Ada Kategori',
                    'event' => $transaction->event ? $transaction->event->jenis_acara : 'Tidak Ada Event'
                ];}
        }
        // === TAMBAHAN: Filter berdasarkan item === //
        if ($itemName && $analysisType === 'item_focused') {
            $originalCount = count($transactionData);
            $transactionData = array_filter($transactionData, function($transaction) use ($itemName) {
                return in_array($itemName, $transaction['items']);
            });
            $transactionData = array_values($transactionData); // Re-index array
            if (empty($transactionData)) {
                return response()->json([
                    'status' => 'success',
                    'message' => "Tidak ada transaksi yang mengandung item '{$itemName}' dalam filter yang diberikan",
                    'original_transactions' => $originalCount,
                    'filtered_transactions' => 0,
                    'data' => [
                        'frequent_itemsets' => [],
                        'association_rules' => []
                    ]
                ]);
            }}
        $this->totalTransactions = count($transactionData);
        if ($this->totalTransactions == 0) {
            return response()->json([
                'status' => 'success',
                'message' => 'Tidak ada data transaksi untuk filter yang diberikan',
                'data' => [
                    'frequent_itemsets' => [],
                    'association_rules' => []
                ]]);
        }
        // Lakukan analisis FP-Growth (sama dengan analyzeByCategory)
        $itemFrequency = $this->calculateItemFrequency($transactionData);
        $frequentItems = $this->filterFrequentItems($itemFrequency);
        if (empty($frequentItems)) {
            return response()->json([
                'status' => 'success',
                'message' => 'Tidak ada item yang memenuhi minimum support',
                'data' => [
                    'frequent_itemsets' => [],
                    'association_rules' => []
                ]]);
        }
        arsort($frequentItems);
        $frequentItemsets = $this->buildFpTreeAndMine($transactionData, $frequentItems);
        $associationRules = $this->generateAssociationRules($frequentItemsets);
        $itemRecommendations = [];
        if ($itemName) {
            foreach ($associationRules as $rule) {
                if (in_array($itemName, $rule['antecedent'])) {
                    $itemRecommendations[] = [
                        'recommended_items' => $rule['consequent'],
                        'confidence' => $rule['confidence'],
                        'support' => $rule['support']];
                }}// Sort by confidence
            usort($itemRecommendations, function($a, $b) {
                return $b['confidence'] <=> $a['confidence'];
            });
        }return response()->json([
            'status' => 'success','selected_item' => $itemName,'analysis_type' => $analysisType,
            'filters_applied' => $this->getAppliedFilters($categoryIds, $eventIds, $dateFrom, $dateTo, $operator, $selectAllCategories, $selectAllEvents),
            'parameters' => [
                'min_support' => $minSupport,'min_confidence' => $minConfidence,'total_transactions' => $this->totalTransactions
            ],'data' => [
                'frequent_itemsets' => $frequentItemsets,'association_rules' => $associationRules,'item_recommendations' => $itemRecommendations,'item_frequency' => $itemFrequency
            ]]);
    }
    public function exportPDF(Request $request)
    {
        // Validasi input yang sama dengan analyzeByCategory/analyzeByItem
        $request->validate([
            'category_ids' => 'nullable|array',
            'event_ids' => 'nullable|array',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'operator' => 'nullable|in:and,or',
            'min_support' => 'nullable|numeric|min:0.01|max:1',
            'min_confidence' => 'nullable|numeric|min:0.01|max:1',
            'select_all_categories' => 'nullable|boolean',
            'select_all_events' => 'nullable|boolean',
            'item_name' => 'nullable|string',
            'analysis_type' => 'nullable|in:item_focused,general',
        ]);
        // Ambil parameter dari request
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $categoryIds = $request->get('category_ids', []);
        $eventIds = $request->get('event_ids', []);
        $operator = $request->get('operator', 'and');
        $minSupport = $request->get('min_support', 0.1);
        $minConfidence = $request->get('min_confidence', 0.2);
        $selectAllCategories = $request->get('select_all_categories', false);
        $selectAllEvents = $request->get('select_all_events', false);
        $itemName = $request->get('item_name');
        $analysisType = $request->get('analysis_type', 'general');

        $this->minSupport = $minSupport;
        $this->minConfidence = $minConfidence;

        // Validasi item jika dipilih
        $selectedItem = null;
        if ($itemName) {
            $selectedItem = Item::whereRaw('LOWER(nama_item) = ?', [strtolower($itemName)])->first();
            if (!$selectedItem) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Item '{$itemName}' tidak ditemukan dalam database"
                ], 404);
            }
            $itemName = $selectedItem->nama_item;
        }
        // Handle select all categories/events
        if ($selectAllCategories || $selectAllEvents) {
            $availableIds = $this->getAvailableIdsInDateRange($dateFrom, $dateTo);
            if ($selectAllCategories) {
                $categoryIds = $availableIds['category_ids'];
            }
            if ($selectAllEvents) {
                $eventIds = $availableIds['event_ids'];
            }
        }
        // Build query untuk mendapatkan data
        $query = Transaction::with(['transactionItems.item', 'category', 'event']);
        
        if ($dateFrom) {
            $query->whereDate('tanggal', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('tanggal', '<=', $dateTo);
        }
        $this->applySegmentFilters($query, $categoryIds, $eventIds, $operator, $selectAllCategories, $selectAllEvents);
        $transactions = $query->get();
        // Transform data
        $transactionData = [];
        foreach ($transactions as $transaction) {
            $items = [];
            if ($transaction->transactionItems) {
                foreach ($transaction->transactionItems as $transactionItem) {
                    if ($transactionItem->item && $transactionItem->item->nama_item) {
                        if (!in_array($transactionItem->item->nama_item, $items)) {
                            $items[] = $transactionItem->item->nama_item;
                        }
                    }
                }
            }
            if (!empty($items)) {
                $transactionData[] = [
                    'transaction_id' => $transaction->id,
                    'items' => $items,
                    'date' => $transaction->tanggal ? Carbon::parse($transaction->tanggal)->format('Y-m-d') : null,
                    'category' => $transaction->category ? $transaction->category->jenis_pesanan : 'Tidak Ada Kategori',
                    'event' => $transaction->event ? $transaction->event->jenis_acara : 'Tidak Ada Event'
                ];
            }
        }
        // Filter berdasarkan item jika diperlukan
        if ($itemName && $analysisType === 'item_focused') {
            $transactionData = array_filter($transactionData, function($transaction) use ($itemName) {
                return in_array($itemName, $transaction['items']);
            });
            $transactionData = array_values($transactionData);
        }
        $this->totalTransactions = count($transactionData);

        if ($this->totalTransactions == 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ada data untuk di-export'
            ], 400);
        }
        //  analisis FP-Growth
        $itemFrequency = $this->calculateItemFrequency($transactionData);
        $frequentItems = $this->filterFrequentItems($itemFrequency);

        if (empty($frequentItems)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ada item yang memenuhi minimum support untuk di-export'
            ], 400);
        }
        arsort($frequentItems);
        $frequentItemsets = $this->buildFpTreeAndMine($transactionData, $frequentItems);
        $associationRules = $this->generateAssociationRules($frequentItemsets);
        // Ambil data kategori dan event yang dipilih untuk ditampilkan di PDF
        $selectedCategories = [];
        $selectedEvents = [];
        if (!empty($categoryIds)) {
            $selectedCategories = TransactionCategory::whereIn('id', $categoryIds)->pluck('jenis_pesanan')->toArray();
        }
        if (!empty($eventIds)) {
            $selectedEvents = Event::whereIn('id', $eventIds)->pluck('jenis_acara')->toArray();
        }
        // Siapkan data untuk PDF
        $pdfData = [
            'date_from' => $dateFrom ? Carbon::parse($dateFrom)->format('d/m/Y') : '-',
            'date_to' => $dateTo ? Carbon::parse($dateTo)->format('d/m/Y') : '-',
            'categories' => $selectAllCategories ? 'Semua Kategori' : (!empty($selectedCategories) ? implode(', ', $selectedCategories) : 'Tidak Ada Filter'),
            'events' => $selectAllEvents ? 'Semua Acara' : (!empty($selectedEvents) ? implode(', ', $selectedEvents) : 'Tidak Ada Filter'),
            'selected_item' => $itemName ?: 'Tidak Ada Item Spesifik',
            'operator' => $operator === 'and' ? 'DAN (AND)' : 'ATAU (OR)',
            'min_support' => $minSupport,
            'min_confidence' => $minConfidence,
            'total_transactions' => $this->totalTransactions,
            'association_rules' => $associationRules,
            'item_frequency' => $itemFrequency,
            'generated_at' => Carbon::now()->format('d/m/Y H:i:s')
        ];
        // Generate PDF
        try {
            $pdf = Pdf::loadView('fpgrowth.exportpdf', $pdfData);
            $pdf->setPaper('A4', 'portrait');
            
            $filename = 'FP-Growth_Analysis_' . 
                        ($dateFrom ? Carbon::parse($dateFrom)->format('Y-m-d') : 'All') . 
                        '_to_' . 
                        ($dateTo ? Carbon::parse($dateTo)->format('Y-m-d') : 'All') . 
                        '.pdf'; 
            return $pdf->download($filename);
        } catch (\Exception $e) {
            Log::error('PDF Export Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menggenerate PDF: ' . $e->getMessage()
            ], 500);
        }
    }
    private function optimizeMemoryUsage(){
        ini_set('memory_limit', '256M');     
        set_time_limit(300);     
        gc_collect_cycles(); 
        Log::info('Memory optimization applied - Memory limit: 512M, Time limit: 300s');
    }
}