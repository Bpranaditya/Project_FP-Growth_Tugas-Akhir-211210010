<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTransactionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->unsignedBigInteger('categories_id');
            $table->unsignedBigInteger('events_id');
            $table->integer('jumlah_pesanan')->default(1);
            $table->decimal('harga_satuan', 16, 2);  
            $table->decimal('harga_total', 16, 2);  
            $table->foreign('categories_id')->references('id')->on('transaction_categories')->onDelete('cascade');
            $table->foreign('events_id')->references('id')->on('events')->onDelete('cascade');
            $table->timestamps();
            $table->index('tanggal'); 
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('transactions');
    }
}
