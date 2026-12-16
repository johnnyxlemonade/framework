<?php

declare(strict_types=1);

namespace Lemonade\Framework\Tests\Unit\Upload;

use Lemonade\Framework\Core\Context\ApplicationContext;
use Lemonade\Framework\Core\Context\DebugMode;
use Lemonade\Framework\Core\Context\Environment;
use Lemonade\Framework\Core\Context\Path;
use Lemonade\Framework\Filesystem\Filesystem;
use Lemonade\Framework\Filesystem\Manager\DirectoryManager;
use Lemonade\Framework\Filesystem\Manager\FileManager;
use Lemonade\Framework\Filesystem\Manager\LockManager;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Upload\Chunk\ChunkUploadConfig;
use Lemonade\Framework\Upload\Exception\UploadStorageException;
use Lemonade\Framework\Upload\Exception\UploadValidationException;
use Lemonade\Framework\Upload\Staging\UploadStaging;
use Lemonade\Framework\Upload\UploadPathPolicy;
use Nyholm\Psr7\Stream;
use Nyholm\Psr7\UploadedFile;
use PHPUnit\Framework\TestCase;

final class UploadStagingTest extends TestCase
{
    private string $basePath = '';
    private string $target = '';
    private UploadStaging $staging; // @phpstan-ignore property.uninitialized (initialized by PHPUnit setUp)

    protected function setUp(): void
    {
        $this->basePath = sys_get_temp_dir() . '/lemonade-target-part-' . bin2hex(random_bytes(8));
        mkdir($this->basePath . '/public', 0700, true);
        $this->target = $this->basePath . '/storage/uploads/files/a1/b2/c3';
        mkdir($this->target, 0700, true);
        $directory = new DirectoryManager();
        $filesystem = new Filesystem($directory, new FileManager(), new LockManager($directory));
        $context = new ApplicationContext(
            Environment::Testing,
            new Path($this->basePath, $this->basePath . '/public'),
            DebugMode::disabled(),
        );
        $this->staging = new UploadStaging(
            new TargetPartTranslatorStub(),
            $filesystem,
            new UploadPathPolicy($context),
            new ChunkUploadConfig(stagingOrphanTtlSeconds: 10),
        );
    }

    protected function tearDown(): void
    {
        if (is_dir($this->basePath)) {
            (new DirectoryManager())->delete($this->basePath);
        }
    }

    public function testStreamsAndSealsTargetLocalPart(): void
    {
        $path = $this->part('a');
        $snapshot = $this->staging->stage(
            new UploadedFile(Stream::create('hello'), 5, UPLOAD_ERR_OK, 'note.txt'),
            5,
            $path,
        );

        self::assertSame($path, $snapshot->path());
        self::assertSame(5, $snapshot->sizeBytes());
        self::assertSame(hash('sha256', 'hello'), $snapshot->sha256());
        self::assertSame('hello', file_get_contents($path));
        if (DIRECTORY_SEPARATOR !== '\\') {
            self::assertSame(0400, fileperms($path) & 0777);
        }

        $this->staging->discard($snapshot);
        self::assertFileDoesNotExist($path);
    }

    public function testGeneratedOutputUsesSiblingEncodedPart(): void
    {
        $path = $this->target . '/' . str_repeat('b', 32) . '.encoded.part';
        $snapshot = $this->staging->stageBytes('encoded', 'image.webp', 20, $path);

        self::assertSame($path, $snapshot->path());
        self::assertSame('encoded', file_get_contents($path));
    }

    public function testRejectsOversizedInputAndRemovesPart(): void
    {
        $path = $this->part('c');
        $this->expectException(UploadValidationException::class);

        try {
            $this->staging->stage(
                new UploadedFile(Stream::create('too large'), 9, UPLOAD_ERR_OK, 'note.txt'),
                4,
                $path,
            );
        } finally {
            self::assertFileDoesNotExist($path);
        }
    }

    public function testExclusiveCreationNeverOverwritesExistingPart(): void
    {
        $path = $this->part('d');
        file_put_contents($path, 'existing');
        $this->expectException(UploadStorageException::class);

        try {
            $this->staging->stageBytes('new', 'note.txt', 10, $path);
        } finally {
            self::assertSame('existing', file_get_contents($path));
        }
    }

    public function testSnapshotUsesExistingPartWithoutCopyingIt(): void
    {
        $path = $this->part('e');
        file_put_contents($path, 'assembled');
        $inode = fileinode($path);

        $snapshot = $this->staging->snapshot($path, 'note.txt', 20);

        self::assertSame($inode, fileinode($snapshot->path()));
        self::assertSame(hash('sha256', 'assembled'), $snapshot->sha256());
    }

    public function testExplicitCleanupSkipsLockedPartAndRemovesItAfterRelease(): void
    {
        $path = $this->part('f');
        $snapshot = $this->staging->stageBytes('orphan', 'note.txt', 20, $path);
        touch($path, 1);

        self::assertSame(0, $this->staging->cleanupOrphans(20));
        $snapshot->releaseLease();
        self::assertSame(1, $this->staging->cleanupOrphans(20));
        self::assertFileDoesNotExist($path);
        self::assertDirectoryDoesNotExist($this->target);
        self::assertDirectoryExists($this->basePath . '/storage/uploads/files');
    }

    public function testExplicitCleanupPreservesActiveSessionPayloadWithoutAnOpenHandle(): void
    {
        $path = $this->part('a');
        file_put_contents($path, 'active');
        touch($path, 1);

        self::assertSame(0, $this->staging->cleanupOrphans(20, [$path]));
        self::assertFileExists($path);
    }

    public function testCleanupDoesNotCreateMissingUploadRoot(): void
    {
        (new DirectoryManager())->delete($this->basePath . '/storage/uploads');

        self::assertSame(0, $this->staging->cleanupOrphans(20));
        self::assertDirectoryDoesNotExist($this->basePath . '/storage/uploads');
    }

    private function part(string $character): string
    {
        return $this->target . '/' . str_repeat($character, 32) . '.part';
    }
}

final class TargetPartTranslatorStub implements TranslatorInterface
{
    public function setLocale(?string $locale): self
    {
        unset($locale);

        return $this;
    }

    public function locale(): ?string
    {
        return null;
    }

    public function get(string $key, array $replacements = [], ?string $locale = null): string
    {
        unset($replacements, $locale);

        return $key;
    }

    public function group(string $group, ?string $locale = null): array
    {
        unset($locale);

        return [$group => $group];
    }

    public function all(?string $locale = null): array
    {
        unset($locale);

        return [];
    }
}
