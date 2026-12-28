<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('role_unit_home_pages',function(Blueprint $table){
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('page_key',100);
            $table->timestamp('updated_at')->nullable();
            $table->primary(['role_id','unit_id']);
        });
    }
    public function down(): void
    {
        if(\Illuminate\Support\Facades\DB::table('role_unit_home_pages')->exists())throw new RuntimeException('Existem telas iniciais configuradas.');
        Schema::dropIfExists('role_unit_home_pages');
    }
};
