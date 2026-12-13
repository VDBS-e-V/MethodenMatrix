<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-07 Anhänge (M06, PROJECT_SPEC.md Abschnitt 8): optionale Materialien
 * (PDF/Word/Excel/PowerPoint/Bilder) je Methodenstand. Eine Zeile je
 * Anhang, an genau einen `method_versions`-Stand gebunden (nicht an die
 * Methode als Ganzes) - "Anhänge übernehmen Berechtigungen ihres
 * Methodenstands" (Entwurf: nur Ersteller/-in+Verwaltungsrolle/
 * Administration; veröffentlicht/historisch: jede Person mit
 * Inhaltsrecht). `cascadeOnDelete`, da ein gelöschter Stand (verworfener
 * Entwurf, endgültig gelöschte Methode) auch seine eigenen Anhänge nicht
 * mehr braucht; physische Dateien werden zusätzlich in
 * AttachmentService::delete() entfernt (DB-Cascade löscht keine Dateien
 * auf dem `protected`-Disk).
 *
 * Jeder Stand (auch ein neu geöffneter Entwurf oder eine
 * Historien-Wiederherstellung) erhält beim Kopieren eigene,
 * physisch kopierte Anhang-Dateien (siehe
 * App\Modules\Methods\Services\AttachmentService::copyAllTo()) statt
 * eine gemeinsame Datei zwischen mehreren Ständen zu referenzieren -
 * sonst würde das Löschen eines abgelaufenen historischen Standes die
 * Datei eines noch aktiven Standes mitlöschen.
 *
 * `position` erhält die Anzeige-/PDF-Anhangreihenfolge (Upload-
 * Reihenfolge, von der Person nicht änderbar im MVP - nicht in
 * PROJECT_SPEC.md gefordert).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('method_version_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('method_version_id')->constrained('method_versions')->cascadeOnDelete();
            $table->string('display_name');
            $table->string('original_filename');
            $table->string('stored_path');
            $table->string('mime_type');
            $table->string('extension', 10);
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('position')->default(0);
            $table->string('uploaded_by');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('method_version_attachments');
    }
};
