<?php
namespace Database\Factories;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Transaction;
use App\Models\Item;
use App\Models\TransactionItem;
class TransactionItemFactory extends Factory
{
    protected $model = TransactionItem::class;
    public function definition()
    {
        return [
            'transaction_id' => Transaction::factory(),
            'item_id' => Item::factory(),
            'jumlah_item' => $this->faker->numberBetween(1, 5),
        ];
    }
}
