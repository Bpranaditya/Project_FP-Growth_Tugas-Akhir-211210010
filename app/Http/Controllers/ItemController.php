<?php
namespace App\Http\Controllers;
use App\Models\Item;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
class ItemController extends Controller
{
    /**
     * Tampilkan halaman kelola items
     */
    public function index()
    {
        return view('items.index');
    }

    /**
     * Mendapatkan semua items untuk API
     */
    public function getItems()
    {
        $items = Item::withCount('transactionItems')
            ->orderBy('nama_item')
            ->get()
            ->map(function($item) {
                $item->transaction_count = $item->transaction_items_count;
                return $item;
            });
        
        return response()->json($items);
    }

    /**
     * Mendapatkan daftar items untuk dropdown/select
     */
    public function getItemsList()
    {
        try {
            $items = Item::withCount('transactionItems')
                ->orderBy('nama_item')
                ->get()
                ->map(function($item) {
                    return [
                        'id' => $item->id,
                        'nama_item' => $item->nama_item,
                        'transaction_count' => $item->transaction_items_count,
                    ];
                });
            
            return response()->json([
                'data' => $items
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting items list: ' . $e->getMessage());
            return response()->json([
                'data' => [],
                'error' => 'Gagal memuat data items'
            ], 500);
        }
    }

    /**
     * Menyimpan item baru
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_item' => 'required|string|max:255|unique:items',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $item = Item::create([
            'nama_item' => $request->nama_item,
        ]);

        return response()->json([
            'message' => 'Item berhasil ditambahkan!',
            'item' => $item
        ]);
    }

    /**
     * Update item
     */
    public function update(Request $request, $id)
    {
        $item = Item::findOrFail($id);
        
        $validator = Validator::make($request->all(), [
            'nama_item' => 'required|string|max:255|unique:items,nama_item,' . $id,
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $item->update([
            'nama_item' => $request->nama_item,
        ]);

        return response()->json([
            'message' => 'Item berhasil diupdate!',
            'item' => $item
        ]);
    }

    /**
     * Hapus item
     */
    public function destroy($id)
    {
         try {
        $item = Item::findOrFail($id);
        
        // Cek apakah item digunakan dalam transaksi
        if($item->transactionItems()->count() > 0){
            return response()->json([
                'error' => 'Item ini masih digunakan dalam transaksi dan tidak dapat dihapus.'
            ], 422);
        }
        
        $item->delete();
        
        return response()->json([
            'message' => 'Item berhasil dihapus!'
        ]);
        
        } catch(\Exception $e) {
            Log::error('Error deleting item: ' . $e->getMessage());
            return response()->json([
                'error' => 'Terjadi kesalahan saat menghapus item'
            ], 500);
        }
    }
}
