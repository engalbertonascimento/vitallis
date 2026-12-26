<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
    public function up(): void {
        Schema::table('pharmacy_medications',function(Blueprint $t){
            $t->string('revision_status',20)->nullable();
            $t->json('revision_data')->nullable();
            $t->index(['network_id','revision_status'],'pmed_revision_queue');
        });
    }
    public function down(): void {
        if(DB::table('pharmacy_medications')->whereNotNull('revision_status')->exists())
            throw new RuntimeException('Existem revisões abertas. Não é seguro remover a estrutura.');
        Schema::table('pharmacy_medications',function(Blueprint $t){
            $t->dropIndex('pmed_revision_queue');
            $t->dropColumn(['revision_status','revision_data']);
        });
    }
};
