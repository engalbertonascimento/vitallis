<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('patient_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('network_id')->constrained('networks')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->foreignId('uploaded_by_user_id')->constrained('users')->restrictOnDelete();
            $table->enum('classification', ['administrative', 'clinical']);
            $table->string('category', 80);
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->date('document_date')->nullable();
            $table->enum('source', ['upload', 'scan']);
            $table->string('original_filename', 255);
            $table->string('storage_disk', 40)->default('local');
            $table->string('file_path', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->char('checksum_sha256', 64);
            $table->timestamp('inactivated_at')->nullable();
            $table->foreignId('inactivated_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('inactivation_reason')->nullable();
            $table->timestamps();
            $table->unique(['storage_disk', 'file_path'], 'pdoc_disk_path_unique');
            $table->index(['network_id', 'patient_id', 'classification', 'inactivated_at'], 'pdoc_network_patient_idx');
            $table->index(['unit_id', 'patient_id'], 'pdoc_unit_patient_idx');
            $table->index('checksum_sha256', 'pdoc_checksum_idx');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('patient_documents');
    }
};
