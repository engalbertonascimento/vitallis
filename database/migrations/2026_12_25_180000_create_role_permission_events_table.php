<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};

return new class extends Migration {
    public function up(): void
    {
        Schema::create('role_permission_events',function(Blueprint $table){
            $table->id();
            $table->unsignedBigInteger('actor_id');
            $table->unsignedBigInteger('actor_role_id')->nullable();
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('network_id')->nullable();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->string('operation',30);
            $table->json('changes');
            $table->timestamp('created_at');
            $table->index(['role_id','unit_id','id']);
        });
    }
    public function down(): void
    {
        if(DB::table('role_permission_events')->exists())throw new RuntimeException('Há histórico de permissões. Não exclua o histórico.');
        Schema::dropIfExists('role_permission_events');
    }
};
