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
    'payload_missing' => 'Отсутствуют данные загруженного файла.',
    'file_empty' => 'Загруженный файл пуст.',
    'file_too_large' => 'Загруженный файл превышает максимально допустимый размер.',
    'mime_not_detected' => 'Не удалось определить MIME-тип загруженного файла.',
    'mime_not_allowed' => 'MIME-тип "{mime}" не разрешён.',
    'extension_not_allowed' => 'Расширение файла "{extension}" не разрешено.',
    'tmp_not_valid' => 'Временный загруженный файл недействителен.',
    'error_too_large' => 'Загруженный файл слишком большой.',
    'error_partial' => 'Файл был загружен только частично.',
    'error_no_file' => 'Файл не был загружен.',
    'error_no_tmp_dir' => 'Отсутствует временный каталог для загрузок.',
    'error_cant_write' => 'Не удалось записать файл на диск.',
    'error_stopped_by_extension' => 'Загрузка файла была остановлена расширением PHP.',
    'error_unknown' => 'Неизвестная ошибка загрузки.',
    'target_directory_missing' => 'Целевой каталог для загрузки не настроен.',
    'create_target_directory_failed' => 'Не удалось создать целевой каталог: {directory}',
    'move_failed' => 'Не удалось переместить загруженный файл.',
    'file_size_not_detected' => 'Не удалось определить размер сохранённого файла.',
    'filename_generation_failed' => 'Не удалось сгенерировать имя сохранённого файла.',
    'image_not_valid' => 'Загруженный файл не является допустимым изображением.',
    'image_dimensions_exceeded' => 'Изображение превышает допустимые ограничения: максимальная ширина {width} пикс., высота {height} пикс. и всего {pixels} пикселей. Уменьшите его и загрузите снова.',
    'image_decode_memory_exceeded' => 'Недостаточно памяти для обработки изображения. Уменьшите его и загрузите снова.',
    'image_min_width' => 'Ширина изображения должна быть не менее {width} px.',
    'image_max_width' => 'Ширина изображения должна быть не более {width} px.',
    'image_min_height' => 'Высота изображения должна быть не менее {height} px.',
    'image_max_height' => 'Высота изображения должна быть не более {height} px.',
    'image_mime_not_supported' => 'MIME-тип изображения "{mime}" не поддерживается.',
    'gd_not_available' => 'Изображение нельзя безопасно обработать, потому что расширение GD недоступно.',
    'stored_image_not_readable' => 'Сохранённый файл не является читаемым изображением.',
    'image_decode_failed' => 'Не удалось декодировать загруженное изображение.',
    'image_reencode_failed' => 'Не удалось сохранить повторно закодированное изображение.',
    'file_profile_not_configured' => 'Профиль загрузки файлов "{profile}" не настроен.',
    'file_profile_missing_target_directory' => 'В профиле загрузки файлов "{profile}" не настроен target_directory.',
    'image_profile_not_configured' => 'Профиль загрузки изображений "{profile}" не настроен.',
    'image_profile_missing_target_directory' => 'В профиле загрузки изображений "{profile}" не настроен target_directory.',
];
