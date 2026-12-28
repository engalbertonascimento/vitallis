<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('catalog_reference_entries', function(Blueprint $t) {
            $t->id();
            $t->foreignId('network_id')->constrained()->restrictOnDelete();
            $t->string('kind',40);
            $t->string('name',180);
            $t->string('name_key',180);
            $t->string('code',40)->nullable();
            $t->string('identifier',50)->nullable();
            $t->string('identifier_key',50)->nullable();
            $t->string('email',180)->nullable();
            $t->string('phone',40)->nullable();
            $t->text('description')->nullable();
            $t->enum('status',['pending','active','inactive']);
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->unique(['network_id','kind','name_key'],'cre_name_unique');
            $t->unique(['network_id','kind','identifier_key'],'cre_identifier_unique');
            $t->index(['network_id','kind','status']);
        });
        Schema::create('catalog_reference_events', function(Blueprint $t) {
            $t->id();
            $t->foreignId('entry_id')->constrained('catalog_reference_entries')->restrictOnDelete();
            $t->foreignId('network_id')->constrained()->restrictOnDelete();
            $t->foreignId('unit_id')->constrained()->restrictOnDelete();
            $t->foreignId('role_id')->constrained()->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('action',30);
            $t->text('before')->nullable();
            $t->text('after');
            $t->timestamp('created_at');
            $t->index(['network_id','entry_id','id'],'cre_events_scope');
        });
    }
    public function down(): void {
        Schema::dropIfExists('catalog_reference_events');
        Schema::dropIfExists('catalog_reference_entries');
    }
};
