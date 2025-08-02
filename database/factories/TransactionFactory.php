<?php
namespace Database\Factories;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;
    public function definition()
    {
        return [
            'tanggal' => $this->faker->date(),
            'categories_id' => TransactionCategory::factory(),
            'events_id' => Event::factory(),
            'jumlah_pesanan' => $this->faker->numberBetween(1, 10),
            'harga_satuan' => $this->faker->numberBetween(50000, 500000),
            'harga_total' => function (array $attributes) {
                return $attributes['jumlah_pesanan'] * $attributes['harga_satuan'];
            },
        ];
    }
}
