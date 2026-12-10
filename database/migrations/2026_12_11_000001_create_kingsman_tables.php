<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('address');
            $table->string('maps_url')->nullable();
            $table->string('phone')->nullable();
            $table->time('weekday_open')->default('10:00');
            $table->time('weekday_close')->default('22:00');
            $table->time('weekend_open')->default('10:00');
            $table->time('weekend_close')->default('23:00');
            $table->boolean('queue_enabled')->default(true);
            $table->boolean('booking_enabled')->default(false);
            $table->unsignedInteger('dp_amount')->default(20000);
            $table->unsignedSmallInteger('slot_minutes')->default(45);
            $table->unsignedSmallInteger('late_tolerance_minutes')->default(15);
            $table->unsignedSmallInteger('reschedule_min_hours')->default(2);
            $table->unsignedSmallInteger('notify_when_ahead')->default(2);
            $table->unsignedSmallInteger('booking_days_ahead')->default(7);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('barbers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->unsignedInteger('price');
            $table->boolean('price_is_from')->default(false);
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->uuid('code')->unique();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->foreignId('barber_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('served_by_id')->nullable()->constrained('barbers')->nullOnDelete();
            // online = antre sekarang via web, walkin = ditambah kasir, booking = pilih jam (wajib DP)
            $table->string('type', 10);
            $table->date('queue_date');
            $table->unsignedInteger('number');
            $table->string('label', 12);
            $table->string('customer_name');
            $table->string('customer_phone', 20)->nullable();
            $table->boolean('wa_opt_in')->default(true);
            // pending_payment, waiting, called, serving, done, skipped, cancelled, no_show, expired
            $table->string('status', 20)->index();
            $table->dateTime('scheduled_at')->nullable();
            // urutan antrean: waktu daftar (antre) atau jam booking
            $table->dateTime('sort_at');
            $table->dateTime('checked_in_at')->nullable();
            $table->dateTime('called_at')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->unsignedInteger('price');
            $table->unsignedInteger('final_price')->nullable();
            // dp | full (booking only)
            $table->string('payment_option', 10)->nullable();
            $table->unsignedInteger('amount_due')->default(0);
            $table->unsignedInteger('amount_paid')->default(0);
            // none, pending, review, paid, expired, failed
            $table->string('payment_status', 12)->default('none');
            $table->string('payment_method', 30)->nullable();
            $table->string('payment_ref')->nullable();
            $table->string('payment_redirect_url')->nullable();
            $table->string('payment_proof_path')->nullable();
            $table->dateTime('payment_expires_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->unsignedTinyInteger('reschedule_count')->default(0);
            $table->dateTime('notified_near_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->unique(['branch_id', 'queue_date', 'type', 'number']);
            $table->index(['branch_id', 'queue_date', 'status', 'sort_at']);
            $table->index(['barber_id', 'scheduled_at']);
        });

        Schema::create('whatsapp_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 20);
            $table->string('event', 30);
            $table->text('message');
            $table->boolean('success')->default(false);
            $table->text('response')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            // owner = semua cabang + pengaturan, kasir = satu cabang
            $table->string('role', 10)->default('kasir')->after('password');
            $table->foreignId('branch_id')->nullable()->after('role')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
            $table->dropColumn('role');
        });
        Schema::dropIfExists('whatsapp_logs');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('services');
        Schema::dropIfExists('barbers');
        Schema::dropIfExists('branches');
    }
};
