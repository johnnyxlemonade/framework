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
    'payload_missing' => 'La charge utile du fichier téléversé est manquante.',
    'file_empty' => 'Le fichier téléversé est vide.',
    'file_too_large' => 'Le fichier téléversé dépasse la taille maximale autorisée.',
    'mime_not_detected' => 'Impossible de détecter le type MIME du fichier téléversé.',
    'mime_not_allowed' => 'Le type MIME "{mime}" n’est pas autorisé.',
    'extension_not_allowed' => 'L’extension de fichier "{extension}" n’est pas autorisée.',
    'tmp_not_valid' => 'Le fichier temporaire téléversé n’est pas valide.',
    'error_too_large' => 'Le fichier téléversé est trop volumineux.',
    'error_partial' => 'Le fichier n’a été téléversé que partiellement.',
    'error_no_file' => 'Aucun fichier n’a été téléversé.',
    'error_no_tmp_dir' => 'Le répertoire temporaire de téléversement est manquant.',
    'error_cant_write' => 'Le fichier n’a pas pu être écrit sur le disque.',
    'error_stopped_by_extension' => 'Le téléversement du fichier a été arrêté par une extension PHP.',
    'error_unknown' => 'Erreur de téléversement inconnue.',
    'target_directory_missing' => 'Le répertoire cible de téléversement n’est pas configuré.',
    'create_target_directory_failed' => 'Impossible de créer le répertoire cible : {directory}',
    'move_failed' => 'Le fichier téléversé n’a pas pu être déplacé.',
    'file_size_not_detected' => 'Impossible de détecter la taille du fichier stocké.',
    'filename_generation_failed' => 'Impossible de générer le nom du fichier stocké.',
    'image_not_valid' => 'Le fichier téléversé n’est pas une image valide.',
    'image_dimensions_exceeded' => 'L’image dépasse les limites autorisées : largeur maximale de {width} px, hauteur de {height} px et {pixels} pixels au total. Réduisez l’image et téléversez-la à nouveau.',
    'image_decode_memory_exceeded' => 'La mémoire disponible est insuffisante pour traiter l’image. Réduisez l’image et téléversez-la à nouveau.',
    'image_min_width' => 'La largeur de l’image doit être d’au moins {width} px.',
    'image_max_width' => 'La largeur de l’image doit être d’au plus {width} px.',
    'image_min_height' => 'La hauteur de l’image doit être d’au moins {height} px.',
    'image_max_height' => 'La hauteur de l’image doit être d’au plus {height} px.',
    'image_mime_not_supported' => 'Le type MIME d’image "{mime}" n’est pas pris en charge.',
    'gd_not_available' => 'L’image ne peut pas être traitée en toute sécurité car l’extension GD n’est pas disponible.',
    'stored_image_not_readable' => 'Le fichier stocké n’est pas une image lisible.',
    'image_decode_failed' => 'L’image téléversée n’a pas pu être décodée.',
    'image_reencode_failed' => 'L’image réencodée n’a pas pu être enregistrée.',
    'file_profile_not_configured' => 'Le profil de téléversement de fichiers "{profile}" n’est pas configuré.',
    'file_profile_missing_target_directory' => 'Le profil de téléversement de fichiers "{profile}" n’a pas de target_directory configuré.',
    'image_profile_not_configured' => 'Le profil de téléversement d’images "{profile}" n’est pas configuré.',
    'image_profile_missing_target_directory' => 'Le profil de téléversement d’images "{profile}" n’a pas de target_directory configuré.',
];
