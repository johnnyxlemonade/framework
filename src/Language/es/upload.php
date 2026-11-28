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
    'payload_missing' => 'Falta la carga útil del archivo subido.',
    'file_empty' => 'El archivo subido está vacío.',
    'file_too_large' => 'El archivo subido supera el tamaño máximo permitido.',
    'mime_not_detected' => 'No se pudo detectar el tipo MIME del archivo subido.',
    'mime_not_allowed' => 'El tipo MIME "{mime}" no está permitido.',
    'extension_not_allowed' => 'La extensión de archivo "{extension}" no está permitida.',
    'tmp_not_valid' => 'El archivo temporal subido no es válido.',
    'error_too_large' => 'El archivo subido es demasiado grande.',
    'error_partial' => 'El archivo solo se subió parcialmente.',
    'error_no_file' => 'No se subió ningún archivo.',
    'error_no_tmp_dir' => 'Falta el directorio temporal de subida.',
    'error_cant_write' => 'No se pudo escribir el archivo en el disco.',
    'error_stopped_by_extension' => 'La subida del archivo fue detenida por una extensión de PHP.',
    'error_unknown' => 'Error de subida desconocido.',
    'target_directory_missing' => 'El directorio de destino de subida no está configurado.',
    'create_target_directory_failed' => 'No se pudo crear el directorio de destino: {directory}',
    'move_failed' => 'No se pudo mover el archivo subido.',
    'file_size_not_detected' => 'No se pudo detectar el tamaño del archivo almacenado.',
    'filename_generation_failed' => 'No se pudo generar el nombre del archivo almacenado.',
    'image_not_valid' => 'El archivo subido no es una imagen válida.',
    'image_dimensions_exceeded' => 'La imagen supera los límites permitidos: anchura máxima de {width} px, altura de {height} px y {pixels} píxeles en total. Reduzca su tamaño y vuelva a subirla.',
    'image_decode_memory_exceeded' => 'No hay suficiente memoria para procesar la imagen. Reduzca su tamaño y vuelva a subirla.',
    'image_min_width' => 'El ancho de la imagen debe ser de al menos {width} px.',
    'image_max_width' => 'El ancho de la imagen debe ser como máximo {width} px.',
    'image_min_height' => 'La altura de la imagen debe ser de al menos {height} px.',
    'image_max_height' => 'La altura de la imagen debe ser como máximo {height} px.',
    'image_mime_not_supported' => 'El tipo MIME de imagen "{mime}" no es compatible.',
    'gd_not_available' => 'La imagen no se puede procesar de forma segura porque la extensión GD no está disponible.',
    'stored_image_not_readable' => 'El archivo almacenado no es una imagen legible.',
    'image_decode_failed' => 'No se pudo decodificar la imagen subida.',
    'image_reencode_failed' => 'No se pudo guardar la imagen recodificada.',
    'file_profile_not_configured' => 'El perfil de subida de archivos "{profile}" no está configurado.',
    'file_profile_missing_target_directory' => 'El perfil de subida de archivos "{profile}" no tiene configurado target_directory.',
    'image_profile_not_configured' => 'El perfil de subida de imágenes "{profile}" no está configurado.',
    'image_profile_missing_target_directory' => 'El perfil de subida de imágenes "{profile}" no tiene configurado target_directory.',
];
