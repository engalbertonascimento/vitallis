<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('patient_document_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_document_id')->constrained('patient_documents')->restrictOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_role_id')->nullable()->constrained('roles')->restrictOnDelete();
            $table->foreignId('network_id')->constrained('networks')->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->restrictOnDelete();
            $table->enum('action', ['uploaded', 'viewed', 'downloaded', 'printed', 'inactivated']);
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['patient_document_id', 'created_at'], 'pde_document_time_idx');
            $table->index(['actor_user_id', 'created_at'], 'pde_actor_time_idx');
            $table->index(['network_id', 'created_at'], 'pde_network_time_idx');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('patient_document_events');
    }
};
