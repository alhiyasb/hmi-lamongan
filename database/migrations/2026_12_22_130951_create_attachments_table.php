<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->morphs('attachable');
            $table->string('disk', 32)->default('local');
            $table->string('path', 255)->unique();
            $table->string('original_name');
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('size_bytes');
            $table->char('checksum_sha256', 64)->nullable();
            $table->string('category', 32)->default('document')->index();
            $table->string('visibility', 16)->default('private')->index();
            $table->timestamps();

            $table->index(['unit_id', 'visibility']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
