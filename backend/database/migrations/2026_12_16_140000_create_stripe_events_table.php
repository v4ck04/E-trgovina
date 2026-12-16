<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Stripe isti događaj može da pošalje više puta. Ovde pamtimo koje smo već obradili.
        Schema::create('stripe_events', function (Blueprint $table) {
            $table->id();
            // ID događaja kod Stripe-a (evt_...). Unique je ono što sprečava duplu obradu.
            $table->string('stripe_event_id')->unique();
            $table->string('type'); // npr. checkout.session.completed
            $table->timestamp('processed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_events');
    }
};
