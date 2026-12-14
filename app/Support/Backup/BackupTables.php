<?php

namespace App\Support\Backup;

/**
 * Explizite, nach Fremdschlüssel-Abhängigkeiten geordnete Liste aller
 * fachlichen Tabellen, die eine manuelle Datensicherung (M08, ROADMAP.md:
 * "Manuelle Backups einschließlich aller noch vorhandenen historischen
 * Stände") umfasst. Bewusst eine feste Liste statt einer zur Laufzeit
 * ermittelten (Schema::getTables() o. ä.): das Schema ändert sich nur
 * über eigene, dokumentierte Migrationen, eine feste Liste macht
 * ausdrücklich sichtbar, was gesichert wird, und verhindert, dass eine
 * künftige rein technische Tabelle (Cache, Warteschlangen) versehentlich
 * mitgesichert wird.
 *
 * Absichtlich NICHT enthalten: `migrations` (Laravel-interne
 * Buchführung, wird durch die Zielinstallation selbst vorgegeben) und
 * `sessions` (reine Laufzeitdaten einzelner Anmeldungen, enthält keine
 * fachlichen Inhalte - ein Restore soll niemandes aktive Sitzung
 * verändern).
 */
final class BackupTables
{
    /**
     * Reihenfolge: Elterntabellen vor den Tabellen, die per
     * Fremdschlüssel auf sie verweisen (siehe database/migrations für
     * die genauen Fremdschlüssel). Beim Wiederherstellen wird in
     * dieser Reihenfolge befüllt und in umgekehrter Reihenfolge zuvor
     * geleert.
     *
     * @var list<string>
     */
    public const ORDERED = [
        'phases',
        'social_forms',
        'methods',
        'method_versions',
        'method_version_social_form',
        'workshop_series',
        'method_workshop_series',
        'workshop_series_qualifications',
        'method_version_attachments',
        'phase_preferences',
        'search_preferences',
        'homepage_preferences',
        'attachment_settings',
        'system_log_entries',
    ];
}
