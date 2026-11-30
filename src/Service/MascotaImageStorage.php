<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class MascotaImageStorage
{
    private const RELATIVE_DIRECTORY = 'uploads/mascotas/';
    private const MAX_SIZE = 5 * 1024 * 1024;
    private const ALLOWED_IMAGE_TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads/mascotas')]
        private readonly string $uploadDirectory,
    ) {
    }

    public function storeWebp(UploadedFile $file): string
    {
        if (!$file->isValid() || $file->getSize() > self::MAX_SIZE) {
            throw new \RuntimeException('No se pudo procesar la imagen. Comprueba que sea válida y no supere los 5 MB.');
        }

        $imageInfo = @getimagesize($file->getPathname());
        if ($imageInfo === false || !in_array($imageInfo[2] ?? null, self::ALLOWED_IMAGE_TYPES, true)) {
            throw new \RuntimeException('Selecciona una imagen JPG, JPEG, PNG o WebP válida.');
        }

        $imageContents = file_get_contents($file->getPathname());
        if ($imageContents === false) {
            throw new \RuntimeException('No se pudo leer la imagen seleccionada.');
        }

        $source = @imagecreatefromstring($imageContents);
        if (!$source instanceof \GdImage) {
            throw new \RuntimeException('No se pudo abrir la imagen seleccionada.');
        }

        if (!is_dir($this->uploadDirectory) && !mkdir($this->uploadDirectory, 0775, true) && !is_dir($this->uploadDirectory)) {
            unset($source);
            throw new \RuntimeException('No se pudo preparar el directorio para guardar la imagen.');
        }

        $filename = bin2hex(random_bytes(16)).'.webp';
        $destination = $this->uploadDirectory.'/'.$filename;
        $temporaryFile = tempnam($this->uploadDirectory, '.mascota-');
        if ($temporaryFile === false) {
            unset($source);
            throw new \RuntimeException('No se pudo preparar la conversión de la imagen.');
        }

        $converted = imagecreatetruecolor(imagesx($source), imagesy($source));
        if (!$converted instanceof \GdImage) {
            unset($source);
            unlink($temporaryFile);
            throw new \RuntimeException('No se pudo crear la imagen WebP.');
        }

        imagealphablending($converted, false);
        imagesavealpha($converted, true);
        $transparent = imagecolorallocatealpha($converted, 0, 0, 0, 127);
        imagefill($converted, 0, 0, $transparent);

        $saved = imagecopy($converted, $source, 0, 0, 0, 0, imagesx($source), imagesy($source))
            && imagewebp($converted, $temporaryFile, 85);
        unset($source, $converted);

        if (!$saved) {
            unlink($temporaryFile);
            throw new \RuntimeException('No se pudo convertir la imagen a WebP.');
        }

        if (!chmod($temporaryFile, 0644)) {
            unlink($temporaryFile);
            throw new \RuntimeException('No se pudieron asignar permisos de lectura a la imagen WebP.');
        }

        if (!rename($temporaryFile, $destination)) {
            unlink($temporaryFile);
            throw new \RuntimeException('No se pudo guardar la imagen WebP.');
        }

        return self::RELATIVE_DIRECTORY.$filename;
    }

    public function remove(?string $relativePath): void
    {
        if ($relativePath === null || !str_starts_with($relativePath, self::RELATIVE_DIRECTORY)) {
            return;
        }

        $filename = substr($relativePath, strlen(self::RELATIVE_DIRECTORY));
        if ($filename === '' || basename($filename) !== $filename) {
            return;
        }

        $path = $this->uploadDirectory.'/'.$filename;
        if (is_file($path) && !unlink($path)) {
            throw new \RuntimeException('No se pudo eliminar la fotografía anterior.');
        }
    }
}
