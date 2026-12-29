<?php

namespace Inudev\Announcements;

use InvalidArgumentException;
use RuntimeException;

final class ImageStorage
{
    const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    /** @var string */
    private $directory;

    /** @var int */
    private $maxBytes;

    /** @var callable */
    private $mover;

    public function __construct(string $directory, int $maxBytes = 2097152, ?callable $mover = null)
    {
        $this->directory = rtrim($directory, '/');
        $this->maxBytes = $maxBytes;
        $this->mover = $mover ?: 'move_uploaded_file';
    }

    /**
     * @param array<string, mixed> $file una entrada de $_FILES
     * @return string nombre del archivo guardado
     */
    public function store(array $file): string
    {
        $tmp = $file['tmp_name'] ?? '';

        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($tmp) || !is_file($tmp)) {
            throw new InvalidArgumentException('No se recibió la imagen o supera el límite del servidor.');
        }

        if (filesize($tmp) > $this->maxBytes) {
            throw new InvalidArgumentException('La imagen supera el tamaño máximo.');
        }

        // El tipo se lee del contenido; el nombre y el tipo que envía el navegador no son confiables.
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);

        if (!isset(self::TYPES[$mime]) || @getimagesize($tmp) === false) {
            throw new InvalidArgumentException('Formato no permitido. Usa JPG, PNG, WebP o GIF.');
        }

        if (!is_dir($this->directory) && !mkdir($this->directory, 0755, true) && !is_dir($this->directory)) {
            throw new RuntimeException('No se pudo crear la carpeta de imágenes.');
        }

        $name = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];

        if (!call_user_func($this->mover, $tmp, $this->directory . '/' . $name)) {
            throw new RuntimeException('No se pudo guardar la imagen.');
        }

        return $name;
    }

    public function delete(string $name)
    {
        $path = $this->directory . '/' . basename($name);

        if (is_file($path)) {
            unlink($path);
        }
    }
}
