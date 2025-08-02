<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TransactionCategory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class CategoryController extends Controller
{
    
    /**
     * Tampilkan halaman kelola kategori
     */
    public function index()
    {
        return view('categories.index');
    }

    public function getCategories()
    {
        try {
            $categories = TransactionCategory::withCount('transactions')
                ->orderBy('jenis_pesanan')
                ->get();
            
            return response()->json($categories);
        } catch (\Exception $e) {
            Log::error('Error getting categories: ' . $e->getMessage());
            return response()->json([
                'error' => 'Gagal memuat data kategori'
            ], 500);
        }
    }

    public function getCategoriesList()
    {
        try {
            $categories = TransactionCategory::withCount('transactions')
                ->orderBy('jenis_pesanan')
                ->get()
                ->map(function($category) {
                    return [
                        'id' => $category->id,
                        'jenis_pesanan' => $category->jenis_pesanan,
                        'transaction_count' => $category->transactions_count,
                    ];
                });
            
            return response()->json([
                'data' => $categories
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting categories list: ' . $e->getMessage());
            return response()->json([
                'data' => [],
                'error' => 'Gagal memuat data kategori'
            ], 500);
        }
    }
    

    /**
     * Menyimpan kategori baru
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'jenis_pesanan' => 'required|string|max:255|unique:transaction_categories',
            ], [
                'jenis_pesanan.required' => 'Jenis pesanan wajib diisi.',
                'jenis_pesanan.string' => 'Jenis pesanan harus berupa text.',
                'jenis_pesanan.max' => 'Jenis pesanan maksimal 255 karakter.',
                'jenis_pesanan.unique' => 'Jenis pesanan sudah ada.',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $category = TransactionCategory::create([
                'jenis_pesanan' => trim($request->jenis_pesanan),
            ]);

            return response()->json([
                'message' => 'Kategori transaksi berhasil ditambahkan!',
                'category' => $category
            ]);
        } catch (\Exception $e) {
            Log::error('Error storing category: ' . $e->getMessage());
            return response()->json([
                'error' => 'Gagal menyimpan kategori.'
            ], 500);
        }
    }

    /**
     * Update kategori
     */
    public function update(Request $request, $id)
    {
        try {
            $category = TransactionCategory::findOrFail($id);
            
            $validator = Validator::make($request->all(), [
                'jenis_pesanan' => 'required|string|max:255|unique:transaction_categories,jenis_pesanan,' . $id,
            ], [
                'jenis_pesanan.required' => 'Jenis pesanan wajib diisi.',
                'jenis_pesanan.string' => 'Jenis pesanan harus berupa text.',
                'jenis_pesanan.max' => 'Jenis pesanan maksimal 255 karakter.',
                'jenis_pesanan.unique' => 'Jenis pesanan sudah ada.',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $category->update([
                'jenis_pesanan' => trim($request->jenis_pesanan),
            ]);

            return response()->json([
                'message' => 'Kategori transaksi berhasil diupdate!',
                'category' => $category
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'error' => 'Kategori tidak ditemukan.'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error updating category: ' . $e->getMessage());
            return response()->json([
                'error' => 'Gagal mengupdate kategori.'
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $category = TransactionCategory::findOrFail($id);
            
            // Cek apakah kategori digunakan dalam transaksi
            if ($category->transactions()->count() > 0) {
                return response()->json([
                    'error' => 'Kategori ini masih digunakan dalam transaksi dan tidak dapat dihapus.'
                ], 422);
            }
            
            $category->delete();
            
            return response()->json([
                'message' => 'Kategori transaksi berhasil dihapus!'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'error' => 'Kategori tidak ditemukan.'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error deleting category: ' . $e->getMessage());
            return response()->json([
                'error' => 'Gagal menghapus kategori.'
            ], 500);
        }
    }
}
  