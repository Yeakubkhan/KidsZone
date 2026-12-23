<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'meta_title')) {
                $table->string('meta_title')->nullable();
            }
            if (! Schema::hasColumn('products', 'meta_description')) {
                $table->text('meta_description')->nullable();
            }
            if (! Schema::hasColumn('products', 'meta_keywords')) {
                $table->string('meta_keywords')->nullable();
            }
            if (! Schema::hasColumn('products', 'tags')) {
                $table->json('tags')->nullable();
            }
            if (! Schema::hasColumn('products', 'gallery')) {
                $table->json('gallery')->nullable();
            }
        });
    }
    public function down(): void {
        Schema::table('products', function (Blueprint $table) {
            foreach (['meta_title', 'meta_description', 'meta_keywords', 'tags', 'gallery'] as $column) {
                if (Schema::hasColumn('products', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
