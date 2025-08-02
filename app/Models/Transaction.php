<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Transaction extends Model
{
    use HasFactory;
    protected $fillable = [
        'tanggal', 'categories_id','events_id', 'jumlah_pesanan', 'harga_satuan', 'harga_total',
    ];

    public function category()
    {
        return $this->belongsTo(TransactionCategory::class, 'categories_id');
    }
    public function transactionItems()
    {
        return $this->hasMany(TransactionItem::class);
    }
    public function event()
    {
        return $this->belongsTo(Event::class, 'events_id');
    }
    
}
