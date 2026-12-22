<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            // Cambios guardados pero sin publicar de una página que ya está en línea (ADR-0014).
            $table->json('draft')->nullable()->after('blocks');
        });

        Schema::create('page_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event');
            $table->json('blocks')->nullable();
            $table->json('meta');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_versions');

        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn('draft');
        });
    }
};
