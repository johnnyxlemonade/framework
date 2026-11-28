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

namespace Lemonade\Framework\Upload\Uploader;

use Lemonade\Framework\Mime\MimeRisk;
use Lemonade\Framework\Upload\ImageUploadOptions;
use Lemonade\Framework\Upload\Resolver\UploadedFileResolver;
use Lemonade\Framework\Upload\UploadService;
use Lemonade\Framework\Upload\ValueObject\UploadedImage;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;

/**
 * Executes image uploads against one immutable resolved policy.
 */
final readonly class ConfiguredImageUploader
{
    /**
     * Couples image upload processing to one policy without owning request state.
     */
    public function __construct(
        private UploadService $service,
        private ImageUploadOptions $options,
        private UploadedFileResolver $uploadedFileResolver = new UploadedFileResolver(),
    ) {
    }

    /**
     * Validates, optionally re-encodes, and publishes one supplied image using this uploader's policy.
     */
    public function upload(?UploadedFileInterface $file): UploadedImage
    {
        return $this->service->uploadImage($file, $this->options);
    }

    /**
     * Resolves a nested request input and validates and publishes its uploaded image.
     */
    public function uploadFromRequest(ServerRequestInterface $request, string $inputName): UploadedImage
    {
        $uploadedFiles = [];

        foreach ($request->getUploadedFiles() as $key => $value) {
            if (is_string($key)) {
                $uploadedFiles[$key] = $value;
            }
        }

        return $this->upload(
            $this->uploadedFileResolver->resolve($uploadedFiles, $inputName),
        );
    }

    /**
     * Exposes the immutable policy used by subsequent image upload operations.
     */
    public function options(): ImageUploadOptions
    {
        return $this->options;
    }

    /**
     * Exports server-enforced rules for consumers that need to describe this uploader without changing validation.
     *
     * @return array{
     *     target_directory: string,
     *     max_bytes: int,
     *     allowed_extensions: list<string>,
     *     reencode: bool,
     *     min_width: int|null,
     *     max_width: int|null,
     *     min_height: int|null,
     *     max_height: int|null,
     *     visibility: string,
     *     allowed_risks: list<string>
     * }
     */
    public function rules(): array
    {
        return [
            'target_directory' => $this->options->targetDirectory(),
            'max_bytes' => $this->options->maxBytes(),
            'allowed_extensions' => $this->options->allowedExtensions(),
            'reencode' => $this->options->reencode(),
            'min_width' => $this->options->minWidth(),
            'max_width' => $this->options->maxWidth(),
            'min_height' => $this->options->minHeight(),
            'max_height' => $this->options->maxHeight(),
            'visibility' => 'private',
            'allowed_risks' => array_map(
                static fn(MimeRisk $risk): string => $risk->value,
                $this->options->allowedRisks(),
            ),
        ];
    }
}
