<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            // Stavke nemaju smisla bez porudžbine, pa se brišu zajedno sa njom.
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // Ako admin obriše proizvod, stavka ostaje (sa product_id = null),
            // jer naziv i cenu čuvamo kao kopiju ispod.
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            // Kopija naziva i cene u trenutku kupovine: kasnija promena proizvoda
            // ne sme da promeni staru porudžbinu.
            $table->string('product_name');
            $table->unsignedInteger('unit_price'); // centi
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('subtotal'); // centi, unit_price * quantity
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
