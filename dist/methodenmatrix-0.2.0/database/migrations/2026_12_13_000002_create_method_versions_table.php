<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-03/F-04 Methodenstaende (M03). Ein Stand je Zeile: genau ein aktiver
 * Entwurf (`status=draft`), genau ein veroeffentlichter Stand
 * (`status=published`) und beliebig viele historische Staende
 * (`status=historical`, 60 Tage ab Ablösung erreichbar, siehe
 * `retire_at`/docs/DECISIONS.md). "Mindestens je Zustand" wird nicht per
 * DB-Constraint erzwungen (MySQL/MariaDB kennt keine partiellen Unique
 * Indizes) sondern anwendungsseitig in MethodLifecycleService per
 * Transaktion/Zeilensperre (siehe docs/OPEN_QUESTIONS.md O09/O10).
 *
 * Sechs fachliche Pflichtfelder (PROJECT_SPEC.md Abschnitt 4) sind hier
 * bewusst NICHT NOT NULL, da Entwuerfe unvollstaendig sein duerfen; die
 * Vollstaendigkeitspruefung erfolgt ausschliesslich bei der
 * Veroeffentlichung (MethodLifecycleService::publish()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('method_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('method_id')->constrained('methods')->cascadeOnDelete();
            $table->string('status')->index(); // draft | published | historical

            // Fachliche Pflichtfelder (nur bei Veroeffentlichung erzwungen):
            $table->string('title')->nullable();
            $table->text('material_html')->nullable();
            $table->boolean('material_not_required')->default(false);
            $table->text('durchfuehrung_html')->nullable();
            $table->unsignedInteger('duration_min_minutes')->nullable();
            $table->unsignedInteger('duration_max_minutes')->nullable();
            $table->unsignedInteger('group_size_min')->nullable();
            $table->unsignedInteger('group_size_max')->nullable();
            $table->boolean('group_size_no_max')->default(false);
            // Phasen duerfen nur geloescht werden, wenn kein Stand mehr
            // darauf verweist (PROJECT_SPEC.md Abschnitt 6) – daher
            // restrictOnDelete statt cascade/nullOnDelete.
            $table->foreignId('phase_id')->nullable()->constrained('phases')->restrictOnDelete();

            // Eigentuemerschaft/Protokoll (PROJECT_SPEC.md Abschnitt 5,
            // "Umsetzungsvorschlag M03 Sperre/Eigentuemerschaft").
            $table->string('created_by');
            $table->string('updated_by')->nullable();
            $table->timestamp('published_at')->nullable();
            // Ablaufzeitpunkt eines historischen Standes (60 Tage ab
            // Abloesung); null fuer draft/published (verfallen nicht).
            $table->timestamp('retire_at')->nullable()->index();

            // Bearbeitungssperre mit Timeout (nur fuer status=draft
            // relevant); lock_token fuer optimistische Konflikterkennung
            // auch nach Ablauf der Sperre (PROJECT_SPEC.md Abschnitt 5).
            $table->string('locked_by')->nullable();
            $table->string('lock_token')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->timestamp('lock_expires_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('method_versions');
    }
};
