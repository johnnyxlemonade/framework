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
    'payload_missing' => 'Il payload del file caricato è mancante.',
    'file_empty' => 'Il file caricato è vuoto.',
    'file_too_large' => 'Il file caricato supera la dimensione massima consentita.',
    'mime_not_detected' => 'Impossibile rilevare il tipo MIME del file caricato.',
    'mime_not_allowed' => 'Il tipo MIME "{mime}" non è consentito.',
    'extension_not_allowed' => 'L’estensione del file "{extension}" non è consentita.',
    'tmp_not_valid' => 'Il file temporaneo caricato non è valido.',
    'error_too_large' => 'Il file caricato è troppo grande.',
    'error_partial' => 'Il file è stato caricato solo parzialmente.',
    'error_no_file' => 'Nessun file è stato caricato.',
    'error_no_tmp_dir' => 'La directory temporanea di upload è mancante.',
    'error_cant_write' => 'Non è stato possibile scrivere il file su disco.',
    'error_stopped_by_extension' => 'Il caricamento del file è stato interrotto da un’estensione PHP.',
    'error_unknown' => 'Errore di caricamento sconosciuto.',
    'target_directory_missing' => 'La directory di destinazione per l’upload non è configurata.',
    'create_target_directory_failed' => 'Impossibile creare la directory di destinazione: {directory}',
    'move_failed' => 'Impossibile spostare il file caricato.',
    'file_size_not_detected' => 'Impossibile rilevare la dimensione del file salvato.',
    'filename_generation_failed' => 'Impossibile generare il nome del file salvato.',
    'image_not_valid' => 'Il file caricato non è un’immagine valida.',
    'image_dimensions_exceeded' => 'L’immagine supera i limiti consentiti: larghezza massima di {width} px, altezza di {height} px e {pixels} pixel in totale. Riduca l’immagine e la carichi di nuovo.',
    'image_decode_memory_exceeded' => 'La memoria disponibile non è sufficiente per elaborare l’immagine. Riduca l’immagine e la carichi di nuovo.',
    'image_min_width' => 'La larghezza dell’immagine deve essere almeno {width} px.',
    'image_max_width' => 'La larghezza dell’immagine deve essere al massimo {width} px.',
    'image_min_height' => 'L’altezza dell’immagine deve essere almeno {height} px.',
    'image_max_height' => 'L’altezza dell’immagine deve essere al massimo {height} px.',
    'image_mime_not_supported' => 'Il tipo MIME dell’immagine "{mime}" non è supportato.',
    'gd_not_available' => 'L’immagine non può essere elaborata in sicurezza perché l’estensione GD non è disponibile.',
    'stored_image_not_readable' => 'Il file salvato non è un’immagine leggibile.',
    'image_decode_failed' => 'Non è stato possibile decodificare l’immagine caricata.',
    'image_reencode_failed' => 'Non è stato possibile salvare l’immagine ricodificata.',
    'file_profile_not_configured' => 'Il profilo di upload file "{profile}" non è configurato.',
    'file_profile_missing_target_directory' => 'Il profilo di upload file "{profile}" non ha target_directory configurato.',
    'image_profile_not_configured' => 'Il profilo di upload immagini "{profile}" non è configurato.',
    'image_profile_missing_target_directory' => 'Il profilo di upload immagini "{profile}" non ha target_directory configurato.',
];
