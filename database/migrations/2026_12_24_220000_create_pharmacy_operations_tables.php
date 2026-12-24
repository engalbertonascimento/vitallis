<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};

return new class extends Migration {
    public function up(): void {
        Schema::create('pharmacy_operational_lock',function(Blueprint $t){$t->id();$t->unsignedBigInteger('revision')->default(0);});
        DB::table('pharmacy_operational_lock')->insert(['id'=>1,'revision'=>0]);
        Schema::create('pharmacy_warehouse_links',function(Blueprint $t){
            $t->id();$t->foreignId('network_id')->constrained()->restrictOnDelete();
            $t->foreignId('medication_id')->unique()->constrained('pharmacy_medications')->restrictOnDelete();
            $t->foreignId('warehouse_item_id')->unique()->constrained('warehouse_items')->restrictOnDelete();
            $t->string('unit_label',30);$t->foreignId('actor_id')->constrained('users')->restrictOnDelete();$t->timestamps();
        });
        Schema::create('pharmacy_lots',function(Blueprint $t){
            $t->id();$t->foreignId('link_id')->constrained('pharmacy_warehouse_links')->restrictOnDelete();
            $t->foreignId('unit_id')->constrained()->restrictOnDelete();
            $t->string('batch',100);$t->date('expires_on');$t->unsignedBigInteger('milli')->default(0);
            $t->unsignedInteger('version')->default(1);$t->timestamps();
            $t->unique(['link_id','unit_id','batch','expires_on'],'pharmacy_lot_identity');
        });
        Schema::create('pharmacy_operations',function(Blueprint $t){
            $t->id();$t->foreignId('network_id')->constrained()->restrictOnDelete();
            $t->foreignId('unit_id')->constrained()->restrictOnDelete();
            $t->foreignId('destination_unit_id')->nullable()->constrained('units')->restrictOnDelete();
            $t->string('kind',30);$t->string('status',25);$t->json('payload');
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('reviewer_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->unsignedInteger('version')->default(1);$t->timestamps();$t->index(['network_id','unit_id','kind','status'],'pharmacy_ops_scope');
        });
        Schema::create('pharmacy_operation_events',function(Blueprint $t){
            $t->id();$t->foreignId('network_id')->constrained()->restrictOnDelete();
            $t->foreignId('unit_id')->constrained()->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $t->foreignId('operation_id')->nullable()->constrained('pharmacy_operations')->restrictOnDelete();
            $t->uuid('request_key')->unique();$t->string('action',40);$t->json('payload');$t->timestamp('created_at');
            $t->index(['network_id','unit_id','id'],'pharmacy_op_events_scope');
        });
        Schema::create('pharmacy_dispensation_items',function(Blueprint $t){
            $t->id();$t->foreignId('operation_id')->constrained('pharmacy_operations')->restrictOnDelete();
            $t->foreignId('medical_prescription_item_id')->constrained('medical_prescription_items','id','ph_disp_rx_fk')->restrictOnDelete();
            $t->foreignId('lot_id')->constrained('pharmacy_lots')->restrictOnDelete();
            $t->unsignedBigInteger('milli');$t->unsignedBigInteger('returned_milli')->default(0);$t->timestamps();
        });
        Schema::table('medical_prescription_items',function(Blueprint $t){
            $t->foreignId('pharmacy_medication_id')->nullable()->constrained('pharmacy_medications')->restrictOnDelete();
            $t->decimal('authorized_quantity',12,3)->nullable();
            $t->string('authorized_unit',30)->nullable();
        });
    }
    public function down(): void {
        if(DB::table('pharmacy_operation_events')->exists()||DB::table('medical_prescription_items')->whereNotNull('pharmacy_medication_id')->exists())
            throw new \RuntimeException('Existem operações farmacêuticas; não reverta esta migration com dados.');
        Schema::table('medical_prescription_items',function(Blueprint $t){$t->dropConstrainedForeignId('pharmacy_medication_id');$t->dropColumn(['authorized_quantity','authorized_unit']);});
        foreach(['pharmacy_dispensation_items','pharmacy_operation_events','pharmacy_operations','pharmacy_lots','pharmacy_warehouse_links','pharmacy_operational_lock'] as $table)Schema::dropIfExists($table);
    }
};