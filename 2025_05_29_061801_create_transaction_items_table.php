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
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Item extends Model
{
    use HasFactory;
    protected $fillable = ['nama_item'];
    public function transactionItems()
    {
        return $this->hasMany(TransactionItem::class);
    }
}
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
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransactionItem extends Model
{
    
    use HasFactory;
    protected $table = 'transaction_items';
    protected $fillable = [
        'transaction_id', 'item_id', 'jumlah_item',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}


####################
Schema::create('events',function(Blueprint $table){
$table->id();
$table->string('jenis_acara')->nullable();
$table->timestamps();
});
Schema::create('transaction_categories',function(Blueprint $table){
$table->id();
$table->string('jenis_pesanan')->nullable();
$table->timestamps();
});
Schema::create('items',function(Blueprint $table){
$table->id();
$table->string('nama_item')->unique();
$table->timestamps();
});
Schema::create('transactions',function(Blueprint $table){
$table->id();
$table->date('tanggal');
$table->unsignedBigInteger('categories_id');
$table->unsignedBigInteger('events_id');
$table->integer('jumlah_pesanan')->default(1);
$table->decimal('harga_satuan',16,2);
$table->decimal('harga_total',16,2);
$table->foreign('categories_id')->references('id')->on('transaction_categories')->onDelete('cascade');
$table->foreign('events_id')->references('id')->on('events')->onDelete('cascade');
$table->timestamps();
$table->index('tanggal');
});
Schema::create('events',function(Blueprint $table){
$table->id();
$table->string('jenis_acara')->nullable();
$table->timestamps();
});
Schema::create('transaction_categories',function(Blueprint $table){
$table->id();
$table->string('jenis_pesanan')->nullable();
$table->timestamps();
});
Schema::create('items',function(Blueprint $table){
$table->id();
$table->string('nama_item')->unique();
$table->timestamps();
});
Schema::create('transactions',function(Blueprint $table){
$table->id();
$table->date('tanggal');
$table->unsignedBigInteger('categories_id');
$table->unsignedBigInteger('events_id');
$table->integer('jumlah_pesanan')->default(1);
$table->decimal('harga_satuan',16,2);
$table->decimal('harga_total',16,2);
$table->foreign('categories_id')->references('id')->on('transaction_categories')->onDelete('cascade');
$table->foreign('events_id')->references('id')->on('events')->onDelete('cascade');
$table->timestamps();
$table->index('tanggal');
});
Schema::create('transaction_items',function(Blueprint $table){
$table->id();
$table->unsignedBigInteger('transaction_id');
$table->unsignedBigInteger('item_id');
$table->integer('jumlah_item');
$table->timestamps();
$table->foreign('transaction_id')->references('id')->on('transactions')->onDelete('cascade');
$table->foreign('item_id')->references('id')->on('items')->onDelete('cascade');
});

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    @yield('scripts')

    <!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sistem Pengolahan Transaksi</title>
    
    <!-- CSS dari Bootstrap dan DataTables -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <style>
        /* Loading overlay */
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .overlay.show {
            display: flex;
        }
        
        .spinner-container {
            text-align: center;
            color: white;
        }
        
        /* Toast notification */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        }
        
        .custom-toast {
            min-width: 300px;
            margin-bottom: 10px;
            background-color: white;
            border-radius: 4px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            opacity: 1;
        }
        
        .toast-success {
            border-left: 4px solid #28a745;
        }
        
        .toast-error {
            border-left: 4px solid #dc3545;
        }
        
        .error-text {
            color: #dc3545;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        
        /* Table styles */
        table.dataTable tbody tr:hover {
            background-color: #f5f5f5;
        }
    </style>
</head>
<body>
    @yield('content')  
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    @yield('scripts')
</body>
</html>

