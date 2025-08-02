<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionCategory extends Model
{
    use HasFactory;

    protected $fillable = ['jenis_pesanan'];
    
    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'categories_id');
    }
}
