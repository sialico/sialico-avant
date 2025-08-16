<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('regulation_updates')) {
            Schema::create('regulation_updates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('regulatory_source_id')->nullable();
                $table->string('title')->nullable();
                $table->text('summary')->nullable();
                $table->string('url')->nullable();
                $table->string('regulation_type')->nullable();
                $table->string('product_category')->nullable();
                $table->json('additives')->nullable();
                $table->string('status')->nullable();
                $table->unsignedBigInteger('country_id')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('regulation_updates');
    }
};
