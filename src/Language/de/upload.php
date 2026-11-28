<?php

declare(strict_types=1);

/*
 * This file is part of the Lemonade Framework.
 *
 * (c) Jan Mudrak <honzamudrak@gmail.com>
 *
 * This source file is licensed under the Apache License, Version 2.0.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

return [
    'payload_missing' => 'Die Nutzdaten der hochgeladenen Datei fehlen.',
    'file_empty' => 'Die hochgeladene Datei ist leer.',
    'file_too_large' => 'Die hochgeladene Datei überschreitet die maximal erlaubte Größe.',
    'mime_not_detected' => 'Der MIME-Typ der hochgeladenen Datei konnte nicht erkannt werden.',
    'mime_not_allowed' => 'Der MIME-Typ "{mime}" ist nicht erlaubt.',
    'extension_not_allowed' => 'Die Dateierweiterung "{extension}" ist nicht erlaubt.',
    'tmp_not_valid' => 'Die temporär hochgeladene Datei ist nicht gültig.',
    'error_too_large' => 'Die hochgeladene Datei ist zu groß.',
    'error_partial' => 'Die Datei wurde nur teilweise hochgeladen.',
    'error_no_file' => 'Es wurde keine Datei hochgeladen.',
    'error_no_tmp_dir' => 'Das temporäre Upload-Verzeichnis fehlt.',
    'error_cant_write' => 'Die Datei konnte nicht auf die Festplatte geschrieben werden.',
    'error_stopped_by_extension' => 'Der Datei-Upload wurde durch eine PHP-Erweiterung gestoppt.',
    'error_unknown' => 'Unbekannter Upload-Fehler.',
    'target_directory_missing' => 'Das Zielverzeichnis für Uploads ist nicht konfiguriert.',
    'create_target_directory_failed' => 'Das Zielverzeichnis konnte nicht erstellt werden: {directory}',
    'move_failed' => 'Die hochgeladene Datei konnte nicht verschoben werden.',
    'file_size_not_detected' => 'Die Größe der gespeicherten Datei konnte nicht ermittelt werden.',
    'filename_generation_failed' => 'Der Name der gespeicherten Datei konnte nicht erzeugt werden.',
    'image_not_valid' => 'Die hochgeladene Datei ist kein gültiges Bild.',
    'image_dimensions_exceeded' => 'Das Bild überschreitet die zulässigen Grenzen: maximale Breite {width} px, Höhe {height} px und insgesamt {pixels} Pixel. Verkleinern Sie es und laden Sie es erneut hoch.',
    'image_decode_memory_exceeded' => 'Es ist nicht genügend Speicher verfügbar, um das Bild zu verarbeiten. Verkleinern Sie es und laden Sie es erneut hoch.',
    'image_min_width' => 'Die Bildbreite muss mindestens {width} px betragen.',
    'image_max_width' => 'Die Bildbreite darf höchstens {width} px betragen.',
    'image_min_height' => 'Die Bildhöhe muss mindestens {height} px betragen.',
    'image_max_height' => 'Die Bildhöhe darf höchstens {height} px betragen.',
    'image_mime_not_supported' => 'Der Bild-MIME-Typ "{mime}" wird nicht unterstützt.',
    'gd_not_available' => 'Das Bild kann nicht sicher verarbeitet werden, da die GD-Erweiterung nicht verfügbar ist.',
    'stored_image_not_readable' => 'Die gespeicherte Datei ist kein lesbares Bild.',
    'image_decode_failed' => 'Das hochgeladene Bild konnte nicht dekodiert werden.',
    'image_reencode_failed' => 'Das neu kodierte Bild konnte nicht gespeichert werden.',
    'file_profile_not_configured' => 'Das Datei-Upload-Profil "{profile}" ist nicht konfiguriert.',
    'file_profile_missing_target_directory' => 'Im Datei-Upload-Profil "{profile}" ist target_directory nicht konfiguriert.',
    'image_profile_not_configured' => 'Das Bild-Upload-Profil "{profile}" ist nicht konfiguriert.',
    'image_profile_missing_target_directory' => 'Im Bild-Upload-Profil "{profile}" ist target_directory nicht konfiguriert.',
];
