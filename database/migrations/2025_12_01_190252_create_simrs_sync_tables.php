<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | SIMRS HOSPITALS
        |--------------------------------------------------------------------------
        */
        Schema::create('simrs_hospitals', function (Blueprint $table) {
            $table->id();
            $table->integer('external_id')->unique();
            $table->string('name');
            $table->string('code')->nullable();
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            // $table->enum('is_active', ['true', 'false'])->default(true);
            $table->json('metadata')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | SIMRS DOCTORS
        |--------------------------------------------------------------------------
        */
        Schema::create('simrs_doctors', function (Blueprint $table) {
            $table->id();
            $table->integer('external_id');
            $table->string('name');
            $table->string('foto_profile')->nullable();
            $table->string('sex')->nullable();
            $table->string('pid_rs')->nullable();

            // Old structure (still kept for compatibility)
            $table->string('hospital')->nullable();
            $table->string('polyclinic')->nullable();
            $table->string('specialization')->nullable();

            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('polyclinic_id')->nullable();
            $table->unsignedBigInteger('specialization_id')->nullable();

            // $table->foreignId('hospital_id')
            //     ->constrained('simrs_hospitals')
            //     ->onDelete('cascade');

            // $table->foreignId('polyclinic_id')
            //     ->nullable()
            //     ->constrained('simrs_polyclinics')
            //     ->nullOnDelete();

            // $table->foreignId('specialization_id')
            //     ->nullable()
            //     ->constrained('simrs_specialists')
            //     ->nullOnDelete();

            $table->boolean('is_active')->default(true);
            // $table->enum('is_active', ['true', 'false'])->default(true);
            $table->json('metadata')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['external_id', 'hospital_id']);
            $table->index(['hospital_id', 'specialization_id', 'polyclinic_id']);
        });

        /*
        |--------------------------------------------------------------------------
        | SIMRS SCHEDULES
        |--------------------------------------------------------------------------
        */
        Schema::create('simrs_schedules', function (Blueprint $table) {
            $table->id();
            $table->integer('external_id')->unique();
            $table->foreignId('doctor_id')->constrained('simrs_doctors');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->integer('quota');
            $table->integer('booked')->default(0);
            $table->boolean('is_available')->default(true);
            // $table->enum('is_available', ['true', 'false'])->default(true);
            $table->json('metadata')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->index(['doctor_id', 'date']);
        });

        /*
        |--------------------------------------------------------------------------
        | SIMRS POLYCLINICS
        |--------------------------------------------------------------------------
        */
        Schema::create('simrs_polyclinics', function (Blueprint $table) {
            $table->id();
            $table->integer('external_id')->unique();
            $table->string('name');
            $table->string('code')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_vip')->default(false);
            // $table->enum('is_vip', ['true', 'false'])->default(true);
            $table->boolean('is_active')->default(true);
            // $table->enum('is_active', ['true', 'false'])->default(true);
            $table->json('metadata')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | SIMRS SPECIALISTS
        |--------------------------------------------------------------------------
        */
        Schema::create('simrs_specialists', function (Blueprint $table) {
            $table->id();
            $table->integer('external_id')->unique();
            $table->string('name');
            $table->string('code')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            // $table->enum('is_active', ['true', 'false'])->default(true);
            $table->json('metadata')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | UPDATE SIMRS_DOCTORS: Add polyclinic_id & specialization_id
        |--------------------------------------------------------------------------
        */
    }

    public function down(): void
    {
        // Remove foreign keys from doctors
        Schema::table('simrs_doctors', function (Blueprint $table) {
            if (Schema::hasColumn('simrs_doctors', 'polyclinic_id')) {
                $table->dropForeign(['polyclinic_id']);
                $table->dropColumn('polyclinic_id');
            }

            if (Schema::hasColumn('simrs_doctors', 'specialization_id')) {
                $table->dropForeign(['specialization_id']);
                $table->dropColumn('specialization_id');
            }
        });

        Schema::dropIfExists('simrs_specialists');
        Schema::dropIfExists('simrs_polyclinics');
        Schema::dropIfExists('simrs_schedules');
        Schema::dropIfExists('simrs_doctors');
        Schema::dropIfExists('simrs_hospitals');
    }
};
