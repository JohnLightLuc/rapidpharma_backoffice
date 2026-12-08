<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 7)->unique(); // K7P 42Q
            $table->foreignId('pharmacy_id')->constrained();
            $table->enum('channel', ['comptoir', 'notification']);
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('issued_at');
            $table->dateTime('expires_at'); // issued_at + 24 h
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('searches', function (Blueprint $table) {
            $table->id();
            $table->string('ref', 20)->unique(); // RQ-26111-4796
            $table->foreignId('client_id')->constrained();
            $table->foreignId('search_code_id')->constrained();
            $table->enum('mode', ['ordonnance', 'photo', 'liste']);
            $table->json('products')->nullable();
            $table->string('media_path')->nullable();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->decimal('radius_km', 4, 1)->default(3);
            $table->boolean('with_coverage')->default(false);
            $table->foreignId('organisme_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('cost')->default(0);
            $table->enum('status', ['diffusing', 'answered', 'reserved', 'stopped', 'no_answer', 'recredited'])->default('diffusing');
            $table->timestamps();
        });

        Schema::create('search_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('search_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pharmacy_id')->constrained();
            $table->enum('kind', ['all', 'partial', 'none']);
            $table->json('lines'); // [{n, q, unit_price, equivalent}]
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('answer_seconds');
            $table->timestamps();
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('search_id')->constrained();
            $table->foreignId('search_response_id')->constrained();
            $table->foreignId('pharmacy_id')->constrained();
            $table->foreignId('client_id')->constrained();
            $table->string('pickup_code', 7)->unique();
            $table->unsignedInteger('fee'); // frais fixe non remboursable
            $table->unsignedInteger('fee_pharmacy');
            $table->unsignedInteger('fee_platform');
            $table->unsignedInteger('total_counter'); // payé au comptoir
            $table->dateTime('paid_at');
            $table->dateTime('expires_at');
            $table->enum('status', ['to_confirm', 'to_pickup', 'picked', 'expired', 'refused'])->default('to_confirm');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('search_responses');
        Schema::dropIfExists('searches');
        Schema::dropIfExists('search_codes');
    }
};
