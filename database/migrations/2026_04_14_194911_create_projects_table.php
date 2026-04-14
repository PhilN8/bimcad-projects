<?php

use App\Enums\BillingType;
use App\Enums\ProjectStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('billing_type', array_column(BillingType::cases(), 'value'))->default(BillingType::Hourly->value);
            $table->decimal('fixed_budget', 10, 2)->nullable();
            $table->decimal('hourly_rate', 8, 2)->nullable();
            $table->enum('status', array_column(ProjectStatus::cases(), 'value'))->default(ProjectStatus::Draft->value);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
