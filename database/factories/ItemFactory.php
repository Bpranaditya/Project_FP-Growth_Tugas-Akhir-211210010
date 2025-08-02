<?php
namespace Database\Factories;
use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;
class ItemFactory extends Factory
{

    protected $model = Item::class;
    public function definition()
    {
      return [
            'nama_item' => $this->faker->unique()->randomElement([
                'Nasi Box Ayam',
                'Kopi Arabica', 
                'Bunga Mawar'
            ]),
        ];
    }
}
