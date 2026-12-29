<?php

namespace Inudev\Announcements;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;

final class PdoAnnouncementRepository implements AnnouncementRepository
{
    /** @var PDO */
    private $pdo;

    /** @var DateTimeZone */
    private $timezone;

    public function __construct(PDO $pdo, ?DateTimeZone $timezone = null)
    {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo = $pdo;
        $this->timezone = $timezone ?: new DateTimeZone(date_default_timezone_get());
    }

    public function publishedIn(string $placement): array
    {
        $statement = $this->pdo->prepare(
            "SELECT * FROM announcements
             WHERE placement = ? AND status = 'published' AND deleted_at IS NULL
             ORDER BY priority DESC, sort_order ASC"
        );
        $statement->execute([$placement]);

        $announcements = [];

        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $announcements[] = new Announcement($row, $this->timezone);
        }

        return $announcements;
    }

    /**
     * Crea, o actualiza si $id viene informado. Devuelve el id.
     *
     * @param array<string, mixed> $input
     * @throws InvalidArgumentException con los errores en JSON
     */
    public function save(array $input, ?string $id = null): string
    {
        $current = $id === null ? AnnouncementData::DEFAULTS : $this->find($id);
        $data = array_merge($current, $input);
        $errors = AnnouncementData::validate($data);

        if ($errors !== []) {
            throw new InvalidArgumentException(json_encode($errors, JSON_UNESCAPED_UNICODE));
        }

        $now = (new DateTimeImmutable('now', $this->timezone))->format('Y-m-d H:i:s');
        $data['target_pages'] = json_encode(PathMatcher::parse($data['target_pages'] ?? null));

        foreach (['starts_at', 'ends_at'] as $field) {
            $data[$field] = empty($data[$field])
                ? null
                : (new DateTimeImmutable($data[$field], $this->timezone))->format('Y-m-d H:i:s');
        }

        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = $now;
        }

        if (!isset($data['sort_order']) || $data['sort_order'] === '') {
            $max = $this->pdo->query('SELECT MAX(sort_order) FROM announcements')->fetchColumn();
            $data['sort_order'] = (int) $max + 1;
        }

        $row = [];

        foreach (AnnouncementData::FIELDS as $field) {
            $value = $data[$field] ?? null;
            $row[$field] = is_bool($value) ? (int) $value : $value;
        }

        $row['updated_at'] = $now;

        // Las comillas invertidas protegen "trigger", palabra reservada en MySQL.
        $columns = array_keys($row);

        if ($id === null) {
            $id = self::uuid();
            $row += ['id' => $id, 'created_at' => $now];
            $columns = array_keys($row);
            $sql = 'INSERT INTO announcements (`' . implode('`, `', $columns) . '`) VALUES ('
                . implode(', ', array_fill(0, count($columns), '?')) . ')';
            $values = array_values($row);
        } else {
            $sql = 'UPDATE announcements SET `' . implode('` = ?, `', $columns) . '` = ? WHERE id = ?';
            $values = array_values($row);
            $values[] = $id;
        }

        $this->pdo->prepare($sql)->execute($values);

        return $id;
    }

    /** Sube una imagen nueva y elimina la anterior si nadie más la usa. */
    public function replaceImage(string $id, array $file, ImageStorage $storage): string
    {
        $old = $this->find($id)['image_path'] ?? null;
        $new = $storage->store($file);
        $this->save(['image_path' => $new], $id);
        $this->deleteUnusedImage($old, $storage);

        return $new;
    }

    /** Borrado reversible: el aviso deja de mostrarse. */
    public function delete(string $id)
    {
        $this->find($id);
        $now = (new DateTimeImmutable('now', $this->timezone))->format('Y-m-d H:i:s');
        $this->pdo->prepare('UPDATE announcements SET deleted_at = ? WHERE id = ?')->execute([$now, $id]);
    }

    public function restore(string $id)
    {
        $this->pdo->prepare('UPDATE announcements SET deleted_at = NULL WHERE id = ?')->execute([$id]);
    }

    /** Borrado definitivo del registro y de su imagen. */
    public function forceDelete(string $id, ImageStorage $storage)
    {
        $image = $this->find($id, true)['image_path'] ?? null;
        $this->pdo->prepare('DELETE FROM announcements WHERE id = ?')->execute([$id]);
        $this->deleteUnusedImage($image, $storage);
    }

    private function deleteUnusedImage($image, ImageStorage $storage)
    {
        if (empty($image)) {
            return;
        }

        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM announcements WHERE image_path = ?');
        $statement->execute([$image]);

        if ((int) $statement->fetchColumn() === 0) {
            $storage->delete($image);
        }
    }

    /** @return array<string, mixed> */
    public function find(string $id, bool $withDeleted = false): array
    {
        $sql = 'SELECT * FROM announcements WHERE id = ?' . ($withDeleted ? '' : ' AND deleted_at IS NULL');
        $statement = $this->pdo->prepare($sql);
        $statement->execute([$id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new InvalidArgumentException('Aviso no encontrado.');
        }

        return $row;
    }

    private static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
