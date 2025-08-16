<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('regulation_updates', function (Blueprint $table) {
            $table->string('regulation_type')->nullable()->after('status');
            $table->string('product_category')->nullable()->after('regulation_type');
            $table->text('additives')->nullable()->after('product_category');
            $table->index('regulation_type','ru_regtype_index');
            $table->index('product_category','ru_product_index');
        });
    }

    public function down(): void
    {
        Schema::table('regulation_updates', function (Blueprint $table) {
            $table->dropIndex('ru_regtype_index');
            $table->dropIndex('ru_product_index');
            $table->dropColumn(['regulation_type','product_category','additives']);
        });
    }
};
