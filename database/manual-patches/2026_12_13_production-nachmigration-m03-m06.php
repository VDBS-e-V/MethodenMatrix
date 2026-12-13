<?php

/**
 * Produktiv-Nachtragsskript fuer die fehlenden Migrationen M03-M06
 * (siehe docs/DECISIONS.md "M04 (Produktivfehler, Migration)" und
 * "Ablage von Hand-SQL-Patches"). Als .php statt .sql abgelegt, da
 * .gitignore *.sql verbindlich ausschliesst (Abschnitt "Secrets /
 * Backups") - dieses Skript enthaelt zwar keine Geheimnisse oder
 * personenbezogenen Daten, soll aber dieselbe Regel ausnahmslos
 * respektieren statt eine Ausnahme einzufuehren. Diese Datei ist die
 * einzige Quelle der Wahrheit: tests/Feature/ProductionCatchupSqlTest.php
 * liest sie direkt, und die an den Projektverantwortlichen gelieferte
 * production-nachmigration-m03-m06.sql ist eine reine, byte-identische
 * Wiedergabe ihres Rueckgabewerts (siehe Hinweis am Dateiende).
 */
return <<<'SQL'
-- MethodenMatrix: Nachtrag fehlender Migrationen M03-M06 (Produktivdatenbank)
-- =============================================================================
--
-- Hintergrund: Der M01-Installer fuehrt Migrationen nur einmalig bei der
-- Erstinstallation aus und sperrt sich danach dauerhaft (storage/app/
-- installed.lock). Ein Update-Mechanismus fuer bereits installierte
-- Instanzen ist laut docs/INSTALLATION.md ausdruecklich erst ab M08
-- vorgesehen. Auf der Produktivinstanz methodenmatrix.de wurden daher nur
-- die M01-Tabellen (sessions, phases, social_forms) sowie evtl. M02
-- angelegt; alle Migrationen ab 2026_12_13_000001 (M03-M06) fehlen - das
-- hat den gemeldeten Fehler "Base table or view not found:
-- homepage_preferences" auf /dashboard ausgeloest.
--
-- Dieses Skript holt alle 12 fehlenden Migrationen in einem Rutsch nach.
-- Es entspricht Zeile fuer Zeile den echten Laravel-Migrationen unter
-- database/migrations/2026_12_13_000001 bis 000012 (inkl. der in PR #30
-- korrigierten, verkuerzten Indexbezeichnung fuer
-- workshop_series_qualifications - siehe docs/DECISIONS.md "M04
-- (Produktivfehler, Migration)"). Charset/Collation/Engine entsprechen
-- config/database.php (utf8mb4 / utf8mb4_unicode_ci / InnoDB).
--
-- WICHTIG VOR DER AUSFUEHRUNG:
--   1. Datenbank-Backup erstellen (phpMyAdmin: Exportieren -> Schnell ->
--      SQL, oder Adminer: Exportieren). WICHTIG: MySQL fuehrt
--      CREATE/ALTER TABLE nicht transaktional aus (jede DDL-Anweisung
--      committet implizit sofort) - ein Fehler mittendrin hinterlaesst
--      also einen Teilzustand (einige Tabellen angelegt, andere nicht),
--      der sich nicht automatisch zurueckrollt. Ein frisches Backup
--      direkt vorher ist deshalb Pflicht, nicht nur Empfehlung.
--   2. Dieses Skript geht davon aus, dass GENAU die M01/M02-Tabellen
--      bereits existieren (u.a. `phases`, `social_forms`, `migrations`)
--      und KEINE der hier angelegten Tabellen (methods,
--      method_versions, ...). Falls eine der unten angelegten Tabellen
--      schon existiert, bitte vor der Ausfuehrung Ruecksprache halten
--      statt das Skript laufen zu lassen.
--   3. In phpMyAdmin: Tab "SQL" oeffnen, den gesamten Inhalt dieser Datei
--      einfuegen und ausfuehren (phpMyAdmin fuehrt mehrere
--      Semikolon-getrennte Anweisungen in einem Lauf aus). In Adminer:
--      "SQL-Befehl" -> Datei hochladen bzw. Inhalt einfuegen.
--   4. Nach der Ausfuehrung /dashboard auf methodenmatrix.de erneut
--      aufrufen, um den Fehler als behoben zu bestaetigen.
--   5. Bei einem Fehler mittendrin: NICHT erneut ausfuehren (einzelne
--      CREATE TABLE wuerden mit "table already exists" fehlschlagen).
--      Stattdessen das Backup aus Schritt 1 einspielen und erst dann
--      Ruecksprache halten.
--
-- =============================================================================


-- -----------------------------------------------------------------------------
-- 2026_12_13_000001_create_methods_table.php
-- -----------------------------------------------------------------------------
CREATE TABLE `methods` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `created_by` VARCHAR(255) NOT NULL,
  `archived_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `methods_archived_at_index` (`archived_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2026_12_13_000002_create_method_versions_table.php
-- (enthaelt bereits die Spalte `search_text` aus Migration 000008, siehe
-- Hinweis dort unten)
-- -----------------------------------------------------------------------------
CREATE TABLE `method_versions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `method_id` BIGINT UNSIGNED NOT NULL,
  `status` VARCHAR(255) NOT NULL,
  `title` VARCHAR(255) NULL DEFAULT NULL,
  `material_html` TEXT NULL,
  `material_not_required` TINYINT(1) NOT NULL DEFAULT 0,
  `durchfuehrung_html` TEXT NULL,
  `search_text` TEXT NULL,
  `duration_min_minutes` INT UNSIGNED NULL DEFAULT NULL,
  `duration_max_minutes` INT UNSIGNED NULL DEFAULT NULL,
  `group_size_min` INT UNSIGNED NULL DEFAULT NULL,
  `group_size_max` INT UNSIGNED NULL DEFAULT NULL,
  `group_size_no_max` TINYINT(1) NOT NULL DEFAULT 0,
  `phase_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `created_by` VARCHAR(255) NOT NULL,
  `updated_by` VARCHAR(255) NULL DEFAULT NULL,
  `published_at` TIMESTAMP NULL DEFAULT NULL,
  `retire_at` TIMESTAMP NULL DEFAULT NULL,
  `locked_by` VARCHAR(255) NULL DEFAULT NULL,
  `lock_token` VARCHAR(255) NULL DEFAULT NULL,
  `locked_at` TIMESTAMP NULL DEFAULT NULL,
  `lock_expires_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `method_versions_method_id_foreign` (`method_id`),
  KEY `method_versions_status_index` (`status`),
  KEY `method_versions_phase_id_foreign` (`phase_id`),
  KEY `method_versions_retire_at_index` (`retire_at`),
  CONSTRAINT `method_versions_method_id_foreign` FOREIGN KEY (`method_id`) REFERENCES `methods` (`id`) ON DELETE CASCADE,
  CONSTRAINT `method_versions_phase_id_foreign` FOREIGN KEY (`phase_id`) REFERENCES `phases` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2026_12_13_000003_create_method_version_social_form_table.php
-- -----------------------------------------------------------------------------
CREATE TABLE `method_version_social_form` (
  `method_version_id` BIGINT UNSIGNED NOT NULL,
  `social_form_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`method_version_id`, `social_form_id`),
  KEY `method_version_social_form_social_form_id_foreign` (`social_form_id`),
  CONSTRAINT `method_version_social_form_method_version_id_foreign` FOREIGN KEY (`method_version_id`) REFERENCES `method_versions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `method_version_social_form_social_form_id_foreign` FOREIGN KEY (`social_form_id`) REFERENCES `social_forms` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2026_12_13_000004_create_phase_preferences_table.php
-- -----------------------------------------------------------------------------
CREATE TABLE `phase_preferences` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `portal_sub` VARCHAR(255) NOT NULL,
  `phase_order` JSON NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `phase_preferences_portal_sub_unique` (`portal_sub`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2026_12_13_000005_create_workshop_series_table.php
-- -----------------------------------------------------------------------------
CREATE TABLE `workshop_series` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `workshop_series_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2026_12_13_000006_create_method_workshop_series_table.php
-- -----------------------------------------------------------------------------
CREATE TABLE `method_workshop_series` (
  `method_id` BIGINT UNSIGNED NOT NULL,
  `workshop_series_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`method_id`, `workshop_series_id`),
  KEY `method_workshop_series_workshop_series_id_foreign` (`workshop_series_id`),
  CONSTRAINT `method_workshop_series_method_id_foreign` FOREIGN KEY (`method_id`) REFERENCES `methods` (`id`) ON DELETE CASCADE,
  CONSTRAINT `method_workshop_series_workshop_series_id_foreign` FOREIGN KEY (`workshop_series_id`) REFERENCES `workshop_series` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2026_12_13_000007_create_workshop_series_qualifications_table.php
-- Indexname wie in PR #30 korrigiert (kuerzer als 64 Zeichen, siehe
-- docs/DECISIONS.md "M04 (Produktivfehler, Migration)").
-- -----------------------------------------------------------------------------
CREATE TABLE `workshop_series_qualifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `workshop_series_id` BIGINT UNSIGNED NOT NULL,
  `qualification_id` VARCHAR(255) NOT NULL,
  `qualification_label` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `workshop_series_qualifications_series_qualification_unique` (`workshop_series_id`, `qualification_id`),
  CONSTRAINT `workshop_series_qualifications_workshop_series_id_foreign` FOREIGN KEY (`workshop_series_id`) REFERENCES `workshop_series` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2026_12_13_000008_add_search_text_to_method_versions_table.php
-- Spalte `search_text` ist oben bereits direkt in CREATE TABLE
-- `method_versions` enthalten (Neuanlage statt ALTER, da die Tabelle hier
-- frisch erzeugt wird) - kein zusaetzliches ALTER TABLE noetig.
-- -----------------------------------------------------------------------------

-- -----------------------------------------------------------------------------
-- 2026_12_13_000009_create_search_preferences_table.php
-- -----------------------------------------------------------------------------
CREATE TABLE `search_preferences` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `portal_sub` VARCHAR(255) NOT NULL,
  `view` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `search_preferences_portal_sub_unique` (`portal_sub`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2026_12_13_000010_create_homepage_preferences_table.php
-- (das ist die Tabelle aus der Fehlermeldung)
-- -----------------------------------------------------------------------------
CREATE TABLE `homepage_preferences` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `portal_sub` VARCHAR(255) NOT NULL,
  `visible_phase_ids` JSON NULL,
  `visible_workshop_series_ids` JSON NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `homepage_preferences_portal_sub_unique` (`portal_sub`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2026_12_13_000011_create_method_version_attachments_table.php
-- -----------------------------------------------------------------------------
CREATE TABLE `method_version_attachments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `method_version_id` BIGINT UNSIGNED NOT NULL,
  `display_name` VARCHAR(255) NOT NULL,
  `original_filename` VARCHAR(255) NOT NULL,
  `stored_path` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(255) NOT NULL,
  `extension` VARCHAR(10) NOT NULL,
  `size_bytes` BIGINT UNSIGNED NOT NULL,
  `position` INT UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `method_version_attachments_method_version_id_foreign` (`method_version_id`),
  CONSTRAINT `method_version_attachments_method_version_id_foreign` FOREIGN KEY (`method_version_id`) REFERENCES `method_versions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2026_12_13_000012_create_attachment_settings_table.php
-- (inkl. der Standarddaten-Zeile aus der Migration: 10 MiB)
-- -----------------------------------------------------------------------------
CREATE TABLE `attachment_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `max_size_bytes` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `attachment_settings` (`id`, `max_size_bytes`, `created_at`, `updated_at`)
VALUES (1, 10485760, NOW(), NOW());

-- -----------------------------------------------------------------------------
-- Laravel ueber die nachgetragenen Migrationen informieren: Eintraege in
-- der `migrations`-Tabelle anlegen, damit `php artisan migrate` (bzw. der
-- kuenftige browserbasierte Update-Assistent aus M08) diese Migrationen
-- nicht erneut ausfuehrt und mit "table already exists" fehlschlaegt.
-- Batch-Nummer wird dynamisch als naechsthoehere Nummer ermittelt, damit
-- hier keine Annahme ueber bereits vorhandene Batches noetig ist.
-- -----------------------------------------------------------------------------
SET @next_batch = (SELECT IFNULL(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`) VALUES
  ('2026_12_13_000001_create_methods_table', @next_batch),
  ('2026_12_13_000002_create_method_versions_table', @next_batch),
  ('2026_12_13_000003_create_method_version_social_form_table', @next_batch),
  ('2026_12_13_000004_create_phase_preferences_table', @next_batch),
  ('2026_12_13_000005_create_workshop_series_table', @next_batch),
  ('2026_12_13_000006_create_method_workshop_series_table', @next_batch),
  ('2026_12_13_000007_create_workshop_series_qualifications_table', @next_batch),
  ('2026_12_13_000008_add_search_text_to_method_versions_table', @next_batch),
  ('2026_12_13_000009_create_search_preferences_table', @next_batch),
  ('2026_12_13_000010_create_homepage_preferences_table', @next_batch),
  ('2026_12_13_000011_create_method_version_attachments_table', @next_batch),
  ('2026_12_13_000012_create_attachment_settings_table', @next_batch);

-- Ende. Nach erfolgreichem Lauf bitte /dashboard auf methodenmatrix.de
-- erneut aufrufen, um zu bestaetigen, dass der Fehler behoben ist.

SQL;
