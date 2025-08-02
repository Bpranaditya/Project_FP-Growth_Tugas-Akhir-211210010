<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Item;
use Illuminate\Foundation\Testing\WithFaker;

class ItemControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function index_displays_items_index_view()
    {
        $response = $this->get(route('items.index'));

        $response->assertStatus(200)
                 ->assertViewIs('items.index');
    }

    /** @test */
    public function get_items_returns_json_list_of_items()
    {
        Item::factory()->create(['nama_item' => 'Test Item 1']);
        Item::factory()->create(['nama_item' => 'Test Item 2']);

        $response = $this->getJson(route('items.data'));

        $response->assertStatus(200)
                 ->assertJsonCount(2)
                 ->assertJsonFragment(['nama_item' => 'Test Item 1'])
                 ->assertJsonFragment(['nama_item' => 'Test Item 2']);
    }

    /** @test */
    public function get_items_list_returns_data_key_with_items()
    {
        Item::factory()->count(3)->create();

        $response = $this->getJson(route('items.list'));

        $response->assertStatus(200)
                 ->assertJsonStructure(['data']);

        $this->assertCount(3, $response->json('data'));
    }

    /** @test */
    public function store_creates_new_item_and_returns_success_message()
    {
        $payload = ['nama_item' => 'New Item'];

        $response = $this->postJson(route('items.store'), $payload);

        $response->assertStatus(200)
                 ->assertJson([
                     'message' => 'Item berhasil ditambahkan!',
                     'item' => ['nama_item' => 'New Item'],
                 ]);

        $this->assertDatabaseHas('items', ['nama_item' => 'New Item']);
    }

    /** @test */
    public function update_modifies_existing_item_and_returns_success_message()
    {
        $item = Item::factory()->create(['nama_item' => 'Old Name']);
        $payload = ['nama_item' => 'Updated Name'];

        $response = $this->putJson(route('items.update', $item->id), $payload);

        $response->assertStatus(200)
                 ->assertJson([
                     'message' => 'Item berhasil diupdate!',
                     'item' => ['nama_item' => 'Updated Name'],
                 ]);

        $this->assertDatabaseHas('items', ['id' => $item->id, 'nama_item' => 'Updated Name']);
    }

    /** @test */
    public function destroy_deletes_item_and_returns_success_message()
    {
        $item = Item::factory()->create();

        $response = $this->deleteJson(route('items.destroy', $item->id));

        $response->assertStatus(200)
                 ->assertJson(['message' => 'Item berhasil dihapus!']);

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
    }
}
