<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('programs')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->date('activity_date')->index();
            $table->string('location')->nullable();
            $table->unsignedInteger('participants_count')->default(0);
            $table->text('summary');
            $table->text('outcomes')->nullable();
            $table->text('obstacles')->nullable();
            $table->unsignedBigInteger('budget_spent')->default(0);
            $table->string('status', 32)->default('draft')->index();
            $table->text('review_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['unit_id', 'status']);
            $table->index(['program_id', 'activity_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_reports');
    }
};
