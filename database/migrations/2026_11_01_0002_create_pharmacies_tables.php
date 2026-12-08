<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique(); // OFF-0102
            $table->string('name');
            $table->string('agrement')->nullable();
            $table->string('ville')->default('Abidjan');
            $table->string('commune');
            $table->string('quartier')->nullable();
            $table->string('address')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('titulaire');
            $table->string('titulaire_ordre')->nullable();
            $table->enum('status', ['pending', 'more', 'active', 'inactive', 'suspended', 'removed', 'rejected'])->default('pending');
            $table->unsignedSmallInteger('unanswered_streak')->default(0);
            $table->boolean('available')->default(true);
            $table->json('hours')->nullable();
            $table->json('services')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pharmacy_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['autorisation', 'carte_ordre', 'facade']);
            $table->string('path');
            $table->enum('check', ['pending', 'ok', 'ko'])->default('pending');
            $table->timestamps();
        });

        Schema::create('pharmacy_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone');
            $table->enum('role', ['titulaire', 'assistant'])->default('assistant');
            $table->json('rights'); // codes, reply, agr, retrait, chat, art, activity, team
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('garde_plannings', function (Blueprint $table) {
            $table->id();
            $table->char('month', 7); // 2026-12
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->json('weeks'); // [[pharmacy_id,...], ...]
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique('month');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('garde_plannings');
        Schema::dropIfExists('pharmacy_users');
        Schema::dropIfExists('pharmacy_documents');
        Schema::dropIfExists('pharmacies');
    }
};
