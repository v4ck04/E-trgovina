<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            // Bez cascade brisanja: porudžbina je finansijski zapis i ne sme da nestane
            // zajedno sa korisnikom. Korisnik koji ima porudžbine ne može da se obriše.
            $table->foreignId('user_id')->constrained();
            // Vrednosti su konstante Order::STATUS_* (pending, paid, shipped, cancelled, refunded).
            $table->string('status')->default('pending');
            // Ukupan iznos u centima (1999 = 19,99 EUR), isto kao cene proizvoda i Stripe unit_amount.
            $table->unsignedInteger('total');
            $table->string('currency', 3);
            // ID Stripe Checkout sesije (cs_test_...). Unique, jer jedna sesija pripada jednoj porudžbini.
            $table->string('stripe_session_id')->nullable()->unique();
            // ID uplate (pi_...), treba za refund u Delu 3.
            $table->string('stripe_payment_intent_id')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            // "Moje porudžbine" (po kupcu, najnovije prve) i admin filter po statusu.
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
