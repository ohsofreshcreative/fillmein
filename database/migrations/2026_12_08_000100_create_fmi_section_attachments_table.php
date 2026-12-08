<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Załączniki sekcji (decyzja właściciela z 2026-12-08): dowolne pliki od klienta lub zespołu (zdjęcia, PDF, dokumenty)
 * przypięte do sekcji podstrony. Nie są polami i nie trafiają do ACF — tylko do paczki eksportu.
 * Usunięcie jest miękkie (`deleted_at`), plik zostaje w magazynie jak przy zdjęciach.
 */
return new class extends Migration
{
	public function up(): void
	{
		if (Schema::hasTable('fmi_section_attachments')) {
			return;
		}

		Schema::create('fmi_section_attachments', function (Blueprint $table) {
			$table->engine = 'InnoDB';
			$table->id();
			$table->uuid('uuid')->unique();
			$table->foreignId('project_id')->constrained('fmi_projects')->cascadeOnDelete();
			$table->foreignId('section_id')->constrained('fmi_sections')->cascadeOnDelete();
			$table->string('disk', 32);
			$table->string('path', 500);
			$table->string('original_name', 255);
			$table->string('mime_type', 150)->nullable();
			$table->string('extension', 16);
			$table->unsignedBigInteger('size');
			$table->char('checksum', 64);
			$table->string('note', 500)->nullable();
			$table->string('uploaded_by_type', 16)->nullable();
			$table->unsignedBigInteger('uploaded_by_user_id')->nullable();
			$table->foreignId('uploaded_by_access_id')->nullable()->constrained('fmi_client_accesses')->nullOnDelete();
			$table->timestamps();
			$table->softDeletes();

			$table->index(['section_id', 'deleted_at'], 'fmi_section_attachments_section_index');
			$table->index('project_id');
		});
	}

	public function down(): void
	{
		Schema::dropIfExists('fmi_section_attachments');
	}
};
