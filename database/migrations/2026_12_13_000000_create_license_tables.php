<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('tax_id', 50)->nullable();
            $table->string('contact_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            // Clave que escribe el cliente en su consola para activar en linea.
            $table->string('license_key', 40)->unique();
            $table->string('product', 50)->default('centinela');
            $table->string('plan', 50)->default('estandar');
            // Maximo de equipos con agente. null = sin limite.
            $table->unsignedInteger('max_agents')->nullable();
            $table->json('features')->nullable();
            // Vencimiento. null = perpetua.
            $table->timestamp('expires_at')->nullable();
            // Dias que el programa funciona sin poder revalidar con este servidor.
            $table->unsignedSmallInteger('lease_days')->default(14);
            // En cuantos servidores distintos se puede activar a la vez.
            $table->unsignedSmallInteger('max_activations')->default(1);
            // active | suspended | revoked
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('activations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            $table->string('fingerprint', 64);
            $table->string('hostname')->nullable();
            $table->string('version', 30)->nullable();
            // Equipos con agente que reporto el servidor la ultima vez.
            $table->unsignedInteger('agents')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('activated_at');
            $table->timestamp('last_seen_at')->nullable();
            // Con fecha: la activacion fue liberada y ya no ocupa lugar.
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
            $table->unique(['license_id', 'fingerprint']);
        });

        Schema::create('license_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->string('message', 500);
            $table->string('fingerprint', 64)->nullable();
            $table->string('hostname')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_events');
        Schema::dropIfExists('activations');
        Schema::dropIfExists('licenses');
        Schema::dropIfExists('customers');
    }
};
