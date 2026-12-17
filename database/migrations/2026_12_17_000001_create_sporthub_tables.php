<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('phone', 20)->nullable();
            $t->enum('role', ['admin', 'customer'])->default('customer');
        });
        Schema::create('sport_categories', function (Blueprint $t) {
            $t->id(); $t->string('name', 100)->unique(); $t->text('description')->nullable();
            $t->string('image')->nullable(); $t->timestamps();
        });
        Schema::create('facilities', function (Blueprint $t) {
            $t->id(); $t->string('name', 100)->unique(); $t->text('description')->nullable();
            $t->string('icon', 100)->nullable(); $t->timestamps();
        });
        Schema::create('courts', function (Blueprint $t) {
            $t->id(); $t->foreignId('sport_category_id')->constrained()->restrictOnDelete();
            $t->string('name', 100); $t->text('description')->nullable();
            $t->enum('type', ['indoor', 'outdoor']); $t->string('image')->nullable();
            $t->unsignedBigInteger('price_per_hour'); $t->time('opening_time'); $t->time('closing_time');
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('court_facility', function (Blueprint $t) {
            $t->foreignId('court_id')->constrained()->cascadeOnDelete();
            $t->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $t->primary(['court_id', 'facility_id']);
        });
        Schema::create('equipment', function (Blueprint $t) {
            $t->id(); $t->foreignId('sport_category_id')->constrained()->restrictOnDelete();
            $t->string('name', 100); $t->text('description')->nullable(); $t->string('image')->nullable();
            $t->unsignedInteger('stock')->default(0); $t->unsignedBigInteger('price_per_hour');
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('bookings', function (Blueprint $t) {
            $t->id(); $t->string('booking_code', 50)->unique();
            $t->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('court_id')->constrained()->restrictOnDelete();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->string('customer_name'); $t->string('customer_phone', 20);
            $t->date('booking_date'); $t->time('start_time'); $t->time('end_time');
            $t->unsignedInteger('duration'); $t->unsignedBigInteger('court_price');
            $t->unsignedBigInteger('court_subtotal'); $t->unsignedBigInteger('equipment_subtotal')->default(0);
            $t->unsignedBigInteger('total_price'); $t->enum('source', ['online', 'offline'])->default('online');
            $t->enum('status', ['pending','confirmed','completed','cancelled','expired'])->default('pending');
            $t->timestamp('expires_at')->nullable(); $t->text('notes')->nullable(); $t->timestamps();
            $t->index(['court_id','booking_date','status']); $t->index(['status','expires_at']);
        });
        Schema::create('booking_equipment', function (Blueprint $t) {
            $t->id(); $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $t->unsignedInteger('quantity'); $t->unsignedBigInteger('price_per_hour');
            $t->unsignedBigInteger('subtotal'); $t->timestamps(); $t->unique(['booking_id','equipment_id']);
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id(); $t->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $t->string('order_id', 100)->nullable()->unique(); $t->string('transaction_id', 100)->nullable();
            $t->text('snap_token')->nullable(); $t->enum('payment_type',['midtrans','manual'])->default('midtrans');
            $t->string('payment_method', 50)->nullable(); $t->unsignedBigInteger('amount');
            $t->enum('status',['unpaid','pending','paid','failed','expired','cancelled'])->default('unpaid');
            $t->timestamp('paid_at')->nullable(); $t->foreignId('received_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->unsignedBigInteger('refund_amount')->default(0); $t->timestamp('refunded_at')->nullable();
            $t->text('refund_notes')->nullable(); $t->timestamps();
        });
        Schema::create('blocked_schedules', function (Blueprint $t) {
            $t->id(); $t->foreignId('court_id')->constrained()->cascadeOnDelete(); $t->date('date');
            $t->time('start_time'); $t->time('end_time'); $t->text('reason')->nullable();
            $t->timestamps(); $t->index(['court_id','date']);
        });
    }
    public function down(): void
    {
        foreach (['blocked_schedules','payments','booking_equipment','bookings','equipment','court_facility','courts','facilities','sport_categories'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['phone','role']));
    }
};
