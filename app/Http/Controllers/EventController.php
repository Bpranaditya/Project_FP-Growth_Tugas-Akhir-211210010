<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Event;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\ModelNotFoundException;
class EventController extends Controller
{
    /**
     * Tampilkan halaman kelola events
     */
    public function index()
    {
        return view('events.index');
    }

    /**
     * Mendapatkan semua events 
     */
    public function getEvents()
    {
        $events = Event::withCount('transactions')
            ->orderBy('jenis_acara')
            ->get();
        
        return response()->json($events);
    }

    /**
     * Mendapatkan daftar events untuk dropdown/select
     */
    public function getEventsList()
    {
        try {
            $events = Event::withCount('transactions')
                ->orderBy('jenis_acara')
                ->get()
                ->map(function($event) {
                    return [
                        'id' => $event->id,
                        'jenis_acara' => $event->jenis_acara,
                        'transaction_count' => $event->transactions_count,
                    ];
                });
            
            return response()->json([
                'data' => $events
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting events list: ' . $e->getMessage());
            return response()->json([
                'data' => [],
                'error' => 'Gagal memuat data events'
            ], 500);
        }
    }

    /**
     * Menyimpan event baru
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'jenis_acara' => 'required|string|max:255|unique:events',
            ], [
                'jenis_acara.required' => 'Jenis acara wajib diisi.',
                'jenis_acara.unique' => 'Jenis acara sudah ada.',
                'jenis_acara.max' => 'Jenis acara tidak boleh lebih dari 255 karakter.'
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $event = Event::create([
                'jenis_acara' => trim($request->jenis_acara),
            ]);

            return response()->json([
                'message' => 'Event berhasil ditambahkan!',
                'event' => $event
            ]);
        } catch (\Exception $e) {
            Log::error('Error creating event: ' . $e->getMessage());
            return response()->json([
                'error' => 'Terjadi kesalahan saat menyimpan data'
            ], 500);
        }
    }

    /**
     * Update event
     */
    public function update(Request $request, $id)
    {
        try {
            $event = Event::findOrFail($id);
            
            $validator = Validator::make($request->all(), [
                'jenis_acara' => 'required|string|max:255|unique:events,jenis_acara,' . $id,
            ], [
                'jenis_acara.required' => 'Jenis acara wajib diisi.',
                'jenis_acara.unique' => 'Jenis acara sudah ada.',
                'jenis_acara.max' => 'Jenis acara tidak boleh lebih dari 255 karakter.'
            ]);
            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }
            $event->update([
                'jenis_acara' => trim($request->jenis_acara),
            ]);

            return response()->json([
                'message' => 'Event berhasil diupdate!',
                'event' => $event
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'error' => 'Event tidak ditemukan.'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error updating event: ' . $e->getMessage());
            return response()->json([
                'error' => 'Terjadi kesalahan saat mengupdate data'
            ], 500);
        }
    }

    /**
     * Hapus event
     */
    public function destroy($id)
    {
        try {
            $event = Event::findOrFail($id);
            
            // Cek apakah event digunakan dalam transaksi
            if ($event->transactions()->count() > 0) {
                return response()->json([
                    'error' => 'Event ini masih digunakan dalam transaksi dan tidak dapat dihapus.'
                ], 422);
            }
            $event->delete();
            return response()->json([
                'message' => 'Event berhasil dihapus!'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'error' => 'Event tidak ditemukan.'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error deleting event: ' . $e->getMessage());
            return response()->json([
                'error' => 'Terjadi kesalahan saat menghapus data'
            ], 500);
        }
    }
}
