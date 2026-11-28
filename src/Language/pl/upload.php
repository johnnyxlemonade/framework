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
    'payload_missing' => 'Brakuje danych przesłanego pliku.',
    'file_empty' => 'Przesłany plik jest pusty.',
    'file_too_large' => 'Przesłany plik przekracza maksymalny dozwolony rozmiar.',
    'mime_not_detected' => 'Nie udało się wykryć typu MIME przesłanego pliku.',
    'mime_not_allowed' => 'Typ MIME "{mime}" jest niedozwolony.',
    'extension_not_allowed' => 'Rozszerzenie pliku "{extension}" jest niedozwolone.',
    'tmp_not_valid' => 'Tymczasowy przesłany plik jest nieprawidłowy.',
    'error_too_large' => 'Przesłany plik jest zbyt duży.',
    'error_partial' => 'Plik został przesłany tylko częściowo.',
    'error_no_file' => 'Nie przesłano żadnego pliku.',
    'error_no_tmp_dir' => 'Brakuje tymczasowego katalogu przesyłania.',
    'error_cant_write' => 'Nie udało się zapisać pliku na dysku.',
    'error_stopped_by_extension' => 'Przesyłanie pliku zostało zatrzymane przez rozszerzenie PHP.',
    'error_unknown' => 'Nieznany błąd przesyłania.',
    'target_directory_missing' => 'Docelowy katalog przesyłania nie jest skonfigurowany.',
    'create_target_directory_failed' => 'Nie udało się utworzyć katalogu docelowego: {directory}',
    'move_failed' => 'Nie udało się przenieść przesłanego pliku.',
    'file_size_not_detected' => 'Nie udało się wykryć rozmiaru zapisanego pliku.',
    'filename_generation_failed' => 'Nie udało się wygenerować nazwy zapisanego pliku.',
    'image_not_valid' => 'Przesłany plik nie jest prawidłowym obrazem.',
    'image_dimensions_exceeded' => 'Obraz przekracza dozwolone limity: maksymalna szerokość {width} px, wysokość {height} px i łącznie {pixels} pikseli. Zmniejsz go i prześlij ponownie.',
    'image_decode_memory_exceeded' => 'Brak wystarczającej pamięci do przetworzenia obrazu. Zmniejsz go i prześlij ponownie.',
    'image_min_width' => 'Szerokość obrazu musi wynosić co najmniej {width} px.',
    'image_max_width' => 'Szerokość obrazu może wynosić maksymalnie {width} px.',
    'image_min_height' => 'Wysokość obrazu musi wynosić co najmniej {height} px.',
    'image_max_height' => 'Wysokość obrazu może wynosić maksymalnie {height} px.',
    'image_mime_not_supported' => 'Typ MIME obrazu "{mime}" nie jest obsługiwany.',
    'gd_not_available' => 'Obrazu nie można bezpiecznie przetworzyć, ponieważ rozszerzenie GD jest niedostępne.',
    'stored_image_not_readable' => 'Zapisany plik nie jest czytelnym obrazem.',
    'image_decode_failed' => 'Nie udało się zdekodować przesłanego obrazu.',
    'image_reencode_failed' => 'Nie udało się zapisać ponownie zakodowanego obrazu.',
    'file_profile_not_configured' => 'Profil przesyłania plików "{profile}" nie jest skonfigurowany.',
    'file_profile_missing_target_directory' => 'Profil przesyłania plików "{profile}" nie ma skonfigurowanego target_directory.',
    'image_profile_not_configured' => 'Profil przesyłania obrazów "{profile}" nie jest skonfigurowany.',
    'image_profile_missing_target_directory' => 'Profil przesyłania obrazów "{profile}" nie ma skonfigurowanego target_directory.',
];
