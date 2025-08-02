<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\TransactionCategory;
use App\Models\Transaction;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function index_returns_view()
    {
        $response = $this->get(route('categories.index'));
        $response->assertStatus(200);
        $response->assertViewIs('categories.index');
    }

    /** @test */
    public function list_returns_categories_list()
    {
        TransactionCategory::factory()->create(['jenis_pesanan' => 'Pesanan A']);
        TransactionCategory::factory()->create(['jenis_pesanan' => 'Pesanan B']);

        $response = $this->json('GET', route('categories.list'));

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => ['id', 'jenis_pesanan', 'transaction_count'],
                     ],
                 ])
                 ->assertJsonCount(2, 'data');
    }

    /** @test */
    public function store_requires_jenis_pesanan()
    {
        $response = $this->json('POST', route('categories.store'), []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['jenis_pesanan']);
    }

    /** @test */
    public function store_creates_a_new_category()
    {
        $payload = ['jenis_pesanan' => 'Pesanan Baru'];

        $response = $this->json('POST', route('categories.store'), $payload);

        $response->assertStatus(200)
                 ->assertJson(['message' => 'Kategori transaksi berhasil ditambahkan!']);

        $this->assertDatabaseHas('transaction_categories', [
            'jenis_pesanan' => 'Pesanan Baru',
        ]);
    }

    /** @test */
    public function store_prevents_duplicate_jenis_pesanan()
    {
        TransactionCategory::factory()->create(['jenis_pesanan' => 'Pesanan Existing']);

        $payload = ['jenis_pesanan' => 'Pesanan Existing'];

        $response = $this->json('POST', route('categories.store'), $payload);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['jenis_pesanan']);
    }

    /** @test */
    public function update_returns_404_for_nonexistent_category()
    {
        $response = $this->json('PUT', route('categories.update', ['id' => 999]), [
            'jenis_pesanan' => 'Ubah'
        ]);
        
        $response->assertStatus(404)
                 ->assertJson(['error' => 'Kategori tidak ditemukan.']);
    }

    /** @test */
    public function update_changes_the_category()
    {
        $category = TransactionCategory::factory()->create(['jenis_pesanan' => 'Lama']);

        $response = $this->json('PUT', route('categories.update', ['id' => $category->id]), [
            'jenis_pesanan' => 'Baru'
        ]);

        $response->assertStatus(200)
                 ->assertJson(['message' => 'Kategori transaksi berhasil diupdate!']);

        $this->assertDatabaseHas('transaction_categories', [
            'id' => $category->id,
            'jenis_pesanan' => 'Baru',
        ]);
    }

    /** @test */
    public function update_prevents_duplicate_jenis_pesanan()
    {
        $category1 = TransactionCategory::factory()->create(['jenis_pesanan' => 'Pesanan A']);
        $category2 = TransactionCategory::factory()->create(['jenis_pesanan' => 'Pesanan B']);

        $response = $this->json('PUT', route('categories.update', ['id' => $category2->id]), [
            'jenis_pesanan' => 'Pesanan A'
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['jenis_pesanan']);
    }

    /** @test */
    public function destroy_returns_404_for_nonexistent_category()
    {
        $response = $this->json('DELETE', route('categories.destroy', ['id' => 999]));
        
        $response->assertStatus(404)
                 ->assertJson(['error' => 'Kategori tidak ditemukan.']);
    }

    /** @test */
    public function destroy_deletes_a_category()
    {
        $category = TransactionCategory::factory()->create();

        $response = $this->json('DELETE', route('categories.destroy', ['id' => $category->id]));

        $response->assertStatus(200)
                 ->assertJson(['message' => 'Kategori transaksi berhasil dihapus!']);

        $this->assertDatabaseMissing('transaction_categories', [
            'id' => $category->id,
        ]);
    }

    /** @test */
    public function destroy_prevents_deleting_category_with_transactions()
    {
        $category = TransactionCategory::factory()->create();
        
        // Buat transaction yang terkait dengan category
        Transaction::factory()->create([
            'categories_id' => $category->id,
            'tanggal' => now(),
            'jumlah_pesanan' => 1,
            'harga_satuan' => 10000,
            'harga_total' => 10000,
        ]);

        $response = $this->json('DELETE', route('categories.destroy', ['id' => $category->id]));

        $response->assertStatus(422)
                 ->assertJson([
                     'error' => 'Kategori ini masih digunakan dalam transaksi dan tidak dapat dihapus.'
                 ]);

        // Pastikan category masih ada di database
        $this->assertDatabaseHas('transaction_categories', [
            'id' => $category->id,
        ]);
    }
}

index_returns_view
 Bertujuan  Memastikan bahwa saat halaman utama kategori diakses, view categories.index ditampilkan.
kemudian hasilnya View dikembalikan dengan status HTTP 200 

list_returns_categories_list
 Bertujuan  Menguji bahwa endpoint JSON mengembalikan daftar kategori beserta struktur field (id, jenis_pesanan, transaction_count)
store_requires_jenis_pesanan
Fungsi ini bertujuan untuk memvalidasi bahwa field jenis_pesanan wajib diisi saat menyimpan data, dan hasil pengujian menunjukkan server merespons dengan status 422 Unprocessable Entity ketika input dikirim kosong.

4. store_creates_a_new_category
Fungsi ini bertujuan memastikan bahwa data kategori baru dapat disimpan ke dalam database, dan hasilnya kategori berhasil disimpan dan tercatat di dalam tabel transaction_categories.

5. store_prevents_duplicate_jenis_pesanan
Fungsi ini bertujuan mencegah penyimpanan data kategori dengan jenis_pesanan yang sama, dan hasil pengujian menunjukkan server menolak duplikasi dengan error validasi 422.

6. update_returns_404_for_nonexistent_category
Fungsi ini bertujuan menguji bahwa sistem mengembalikan error 404 saat mencoba memperbarui kategori yang tidak ada, dan hasilnya validasi keberadaan data berfungsi sebagaimana mestinya.

7. update_changes_the_category
Fungsi ini bertujuan memastikan kategori yang ada dapat diubah dan disimpan dengan benar, dan hasil pengujian menunjukkan perubahan berhasil tersimpan ke dalam database.

8. update_prevents_duplicate_jenis_pesanan
Fungsi ini bertujuan untuk mencegah perubahan kategori menjadi jenis_pesanan yang sudah ada pada entri lain, dan hasilnya server menolak permintaan tersebut dengan error validasi.

9. destroy_returns_404_for_nonexistent_category
Fungsi ini bertujuan untuk menguji apakah sistem menangani penghapusan kategori yang tidak ditemukan dengan tepat, dan hasilnya sistem merespons dengan pesan Kategori tidak ditemukan.

10. destroy_deletes_a_category
Fungsi ini bertujuan untuk memastikan bahwa kategori dapat dihapus jika tidak memiliki keterkaitan dengan data lain, dan hasil pengujian menunjukkan bahwa data berhasil dihapus dari database.

11. destroy_prevents_deleting_category_with_transactions
Fungsi ini bertujuan untuk mencegah penghapusan kategori yang masih digunakan dalam transaksi, dan hasilnya sistem menolak penghapusan dan memberikan pesan alasan yang sesuai.