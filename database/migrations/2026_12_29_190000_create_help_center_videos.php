<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('help_lessons', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 96);
            $t->unsignedInteger('version');
            $t->string('title', 150);
            $t->string('description', 400);
            $t->string('category', 80);
            $t->string('scope', 10);
            $t->text('permissions');
            $t->string('mime', 20);
            $t->unsignedBigInteger('byte_length');
            $t->unsignedInteger('duration_ms');
            $t->unsignedInteger('chunk_count');
            $t->string('sha256', 64);
            $t->integer('sort_order')->default(1000);
            $t->boolean('approved')->default(false);
            $t->boolean('published')->default(false);
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
            $t->unique(['slug', 'version']);
            $t->index(['published', 'approved']);
        });
        Schema::create('help_video_chunks', function (Blueprint $t) {
            $t->foreignId('lesson_id')->constrained('help_lessons')->cascadeOnDelete();
            $t->unsignedInteger('chunk_index');
            $t->binary('payload');
            $t->primary(['lesson_id','chunk_index']);
        });
    }

    public function down(): void
    {
        // Nunca apagar o acervo por um rollback acidental.
        if (\Illuminate\Support\Facades\DB::table('help_lessons')->exists()) {
            throw new \RuntimeException('Há videoaulas no banco. Exportação e backup são obrigatórios antes de remover a Central.');
        }
        Schema::dropIfExists('help_video_chunks');
        Schema::dropIfExists('help_lessons');
    }
};
