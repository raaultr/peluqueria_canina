<?php

namespace App\Tests\Service;

use App\Service\MascotaImageStorage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class MascotaImageStorageTest extends TestCase
{
    private string $directory;
    /** @var string[] */
    private array $filesToClean = [];

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/paws-mascota-image-'.bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->directory, 0775, true));
    }

    protected function tearDown(): void
    {
        foreach ($this->filesToClean as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        rmdir($this->directory);
    }

    public function testConvertsSupportedSourceFormatsToWebpAndStoresOnlyRelativePaths(): void
    {
        $storage = new MascotaImageStorage($this->directory);

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $extension) {
            $source = $this->createImage('mascota.'.$extension, $extension);
            $mimeType = in_array($extension, ['jpg', 'jpeg'], true) ? 'image/jpeg' : 'image/'.$extension;
            $relativePath = $storage->storeWebp(new UploadedFile($source, 'mascota.'.$extension, $mimeType, UPLOAD_ERR_OK, true));
            $storedImage = $this->directory.'/'.basename($relativePath);
            $this->filesToClean[] = $storedImage;

            self::assertStringStartsWith('uploads/mascotas/', $relativePath);
            self::assertSame('webp', pathinfo($relativePath, PATHINFO_EXTENSION));
            self::assertSame(IMAGETYPE_WEBP, getimagesize($storedImage)[2]);
        }
    }

    public function testReplacingAnImageAllowsThePreviousFileToBeRemoved(): void
    {
        $storage = new MascotaImageStorage($this->directory);
        $firstSource = $this->createImage('primera.png', 'png');
        $secondSource = $this->createImage('segunda.png', 'png');
        $firstPath = $storage->storeWebp(new UploadedFile($firstSource, 'primera.png', 'image/png', UPLOAD_ERR_OK, true));
        $secondPath = $storage->storeWebp(new UploadedFile($secondSource, 'segunda.png', 'image/png', UPLOAD_ERR_OK, true));
        $firstFile = $this->directory.'/'.basename($firstPath);
        $secondFile = $this->directory.'/'.basename($secondPath);
        $this->filesToClean[] = $secondFile;

        $storage->remove($firstPath);

        self::assertFileDoesNotExist($firstFile);
        self::assertFileExists($secondFile);
    }

    public function testRejectsAnImageLargerThanFiveMegabytes(): void
    {
        $path = $this->directory.'/demasiado-grande.jpg';
        $this->filesToClean[] = $path;
        file_put_contents($path, str_repeat('x', 5 * 1024 * 1024 + 1));
        $file = new UploadedFile($path, 'demasiado-grande.jpg', 'image/jpeg', UPLOAD_ERR_OK, true);

        $this->expectException(\RuntimeException::class);

        (new MascotaImageStorage($this->directory))->storeWebp($file);
    }

    public function testRejectsUnsupportedImageContents(): void
    {
        $path = $this->directory.'/no-es-imagen.gif';
        $this->filesToClean[] = $path;
        file_put_contents($path, 'not an image');
        $file = new UploadedFile($path, 'no-es-imagen.gif', 'image/gif', UPLOAD_ERR_OK, true);

        $this->expectException(\RuntimeException::class);

        (new MascotaImageStorage($this->directory))->storeWebp($file);
    }

    private function createImage(string $filename, string $format): string
    {
        $path = $this->directory.'/'.$filename;
        $this->filesToClean[] = $path;
        $image = imagecreatetruecolor(2, 2);
        if (!$image instanceof \GdImage) {
            throw new \RuntimeException('Could not generate test image.');
        }

        $saved = match ($format) {
            'jpg', 'jpeg' => imagejpeg($image, $path),
            'png' => imagepng($image, $path),
            'webp' => imagewebp($image, $path),
        };

        if (!$saved) {
            throw new \RuntimeException('Could not generate test image.');
        }

        unset($image);

        return $path;
    }
}
