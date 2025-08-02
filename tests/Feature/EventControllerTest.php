<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Event;
use App\Models\Transaction;
class EventControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function index_returns_view()
    {
        $response = $this->get(route('events.index'));
        $response->assertStatus(200);
        $response->assertViewIs('events.index');
    }

    /** @test */
    public function list_returns_events_list()
    {
        Event::factory()->create(['jenis_acara' => 'Event A']);
        Event::factory()->create(['jenis_acara' => 'Event B']);
        $response = $this->json('GET', route('events.list'));
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => ['id', 'jenis_acara', 'transaction_count'],
                     ],
                 ])
                 ->assertJsonCount(2, 'data');
    }

    /** @test */
    public function store_requires_jenis_acara()
    {
        $response = $this->json('POST', route('events.store'), []);
       $response->assertStatus(422)
                 ->assertJsonValidationErrors(['jenis_acara']);
    }

    /** @test */
    public function store_creates_a_new_event()
    {
        $payload = ['jenis_acara' => 'Event Baru'];
        $response = $this->json('POST', route('events.store'), $payload);
        $response->assertStatus(200)
                 ->assertJson(['message' => 'Event berhasil ditambahkan!']);
        $this->assertDatabaseHas('events', [
            'jenis_acara' => 'Event Baru',
        ]);
    }

    /** @test */
    public function store_prevents_duplicate_jenis_acara()
    {
        Event::factory()->create(['jenis_acara' => 'Event Existing']);
        $payload = ['jenis_acara' => 'Event Existing'];
        $response = $this->json('POST', route('events.store'), $payload);
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['jenis_acara']);
    }

    /** @test */
    public function update_returns_404_for_nonexistent_event()
    {
        $response = $this->json('PUT', route('events.update', ['id' => 999]), [
            'jenis_acara' => 'Ubah'
        ]);     
        $response->assertStatus(404)
                 ->assertJson(['error' => 'Event tidak ditemukan.']);
    }

    /** @test */
    public function update_changes_the_event()
    {
        $event = Event::factory()->create(['jenis_acara' => 'Lama']);
        $response = $this->json('PUT', route('events.update', ['id' => $event->id]), [
         'jenis_acara' => 'Baru'
        ]);
        $response->assertStatus(200)
                 ->assertJson(['message' => 'Event berhasil diupdate!']);

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'jenis_acara' => 'Baru',
        ]);
    }
    /** @test */
    public function update_prevents_duplicate_jenis_acara()
    {
        $event1 = Event::factory()->create(['jenis_acara' => 'Event A']);
        $event2 = Event::factory()->create(['jenis_acara' => 'Event B']);
        $response = $this->json('PUT', route('events.update', ['id' => $event2->id]), [
            'jenis_acara' => 'Event A'
        ]);
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['jenis_acara']);
    }

    /** @test */
    public function destroy_returns_404_for_nonexistent_event()
    {
        $response = $this->json('DELETE', route('events.destroy', ['id' => 999]));    
        $response->assertStatus(404)
                 ->assertJson(['error' => 'Event tidak ditemukan.']);
    }

    /** @test */
    public function destroy_deletes_an_event()
    {
        $event = Event::factory()->create();
        $response = $this->json('DELETE', route('events.destroy', ['id' => $event->id]));
        $response->assertStatus(200)
                 ->assertJson(['message' => 'Event berhasil dihapus!']);

        $this->assertDatabaseMissing('events', [
            'id' => $event->id,
        ]);
    }
    /** @test */
    public function destroy_prevents_deleting_event_with_transactions()
    {
        $event = Event::factory()->create();
        
        // Buat transaction yang terkait dengan event
        Transaction::factory()->create([
            'events_id' => $event->id,
            'tanggal' => now(),
            'jumlah_pesanan' => 1,
            'harga_satuan' => 10000,
            'harga_total' => 10000,
        ]);

        $response = $this->json('DELETE', route('events.destroy', ['id' => $event->id]));

        $response->assertStatus(422)
                 ->assertJson([
                     'error' => 'Event ini masih digunakan dalam transaksi dan tidak dapat dihapus.'
                 ]);

        // Pastikan event masih ada di database
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
        ]);
    }
}