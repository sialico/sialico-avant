<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('regulation_updates', function (Blueprint $table) {
            $table->string('category')->nullable()->index();
            $table->string('product_type')->nullable()->index();
            $table->text('additive_tags')->nullable();
            $table->string('hazard')->nullable()->index();
            $table->string('jurisdiction_code')->nullable()->index();
        });
    }

    public function down(): void {
        Schema::table('regulation_updates', function (Blueprint $table) {
            $table->dropColumn(['category','product_type','additive_tags','hazard','jurisdiction_code']);
        });
    }
};
