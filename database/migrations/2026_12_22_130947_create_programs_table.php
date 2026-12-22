<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->foreignId('period_id')->constrained('periods')->restrictOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('code', 40)->nullable()->unique();
            $table->text('description')->nullable();
            $table->text('target_participants')->nullable();
            $table->string('location')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->date('planned_start_at')->nullable()->index();
            $table->date('planned_end_at')->nullable();
            $table->unsignedBigInteger('budget_amount')->default(0);
            $table->unsignedBigInteger('realized_budget_amount')->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('review_note')->nullable();
            $table->boolean('is_public')->default(false)->index();
            $table->timestamps();

            $table->index(['unit_id', 'period_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programs');
    }
};
