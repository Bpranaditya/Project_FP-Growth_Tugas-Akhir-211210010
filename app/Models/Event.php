<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;
    protected $fillable = [
        'jenis_acara'
    ];
    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'events_id');
    }
}
