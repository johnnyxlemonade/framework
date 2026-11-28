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
    'payload_missing' => 'Chýba obsah nahraného súboru.',
    'file_empty' => 'Nahraný súbor je prázdny.',
    'file_too_large' => 'Nahraný súbor presahuje maximálnu povolenú veľkosť.',
    'mime_not_detected' => 'Nepodarilo sa zistiť MIME typ nahraného súboru.',
    'mime_not_allowed' => 'MIME typ "{mime}" nie je povolený.',
    'extension_not_allowed' => 'Prípona súboru "{extension}" nie je povolená.',
    'tmp_not_valid' => 'Dočasný nahraný súbor nie je platný.',
    'error_too_large' => 'Nahraný súbor je príliš veľký.',
    'error_partial' => 'Súbor bol nahraný iba čiastočne.',
    'error_no_file' => 'Nebol nahraný žiadny súbor.',
    'error_no_tmp_dir' => 'Chýba dočasný adresár pre nahrávanie.',
    'error_cant_write' => 'Súbor sa nepodarilo zapísať na disk.',
    'error_stopped_by_extension' => 'Nahrávanie súboru bolo zastavené PHP rozšírením.',
    'error_unknown' => 'Neznáma chyba nahrávania.',
    'target_directory_missing' => 'Cieľový adresár pre nahrávanie nie je nakonfigurovaný.',
    'create_target_directory_failed' => 'Nepodarilo sa vytvoriť cieľový adresár: {directory}',
    'move_failed' => 'Nahraný súbor sa nepodarilo presunúť.',
    'file_size_not_detected' => 'Nepodarilo sa zistiť veľkosť uloženého súboru.',
    'filename_generation_failed' => 'Nepodarilo sa vygenerovať názov uloženého súboru.',
    'image_not_valid' => 'Nahraný súbor nie je platný obrázok.',
    'image_dimensions_exceeded' => 'Obrázok prekračuje povolené limity: maximálna šírka {width} px, výška {height} px a celkovo {pixels} pixelov. Zmenšite ho a nahrajte znova.',
    'image_decode_memory_exceeded' => 'Na spracovanie obrázka nie je dostatok pamäte. Zmenšite ho a nahrajte znova.',
    'image_min_width' => 'Šírka obrázka musí byť aspoň {width} px.',
    'image_max_width' => 'Šírka obrázka môže byť najviac {width} px.',
    'image_min_height' => 'Výška obrázka musí byť aspoň {height} px.',
    'image_max_height' => 'Výška obrázka môže byť najviac {height} px.',
    'image_mime_not_supported' => 'MIME typ obrázka "{mime}" nie je podporovaný.',
    'gd_not_available' => 'Obrázok nie je možné bezpečne spracovať, pretože rozšírenie GD nie je dostupné.',
    'stored_image_not_readable' => 'Uložený súbor nie je čitateľný obrázok.',
    'image_decode_failed' => 'Nahraný obrázok sa nepodarilo dekódovať.',
    'image_reencode_failed' => 'Znovu zakódovaný obrázok sa nepodarilo uložiť.',
    'file_profile_not_configured' => 'Profil nahrávania súborov "{profile}" nie je nakonfigurovaný.',
    'file_profile_missing_target_directory' => 'Profil nahrávania súborov "{profile}" nemá nakonfigurovaný target_directory.',
    'image_profile_not_configured' => 'Profil nahrávania obrázkov "{profile}" nie je nakonfigurovaný.',
    'image_profile_missing_target_directory' => 'Profil nahrávania obrázkov "{profile}" nemá nakonfigurovaný target_directory.',
];
