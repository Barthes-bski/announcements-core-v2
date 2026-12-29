<?php

use Inudev\Announcements\Announcement;
use Inudev\Announcements\AnnouncementRepository;

/** Repositorio en memoria para la demo, sin base de datos. */
final class DemoAnnouncementRepository implements AnnouncementRepository
{
    /** @var array<int, array<string, mixed>> */
    private $rows;

    /** @var DateTimeZone */
    private $timezone;

    /** @param array<int, array<string, mixed>> $rows */
    public function __construct(array $rows, DateTimeZone $timezone)
    {
        $this->rows = $rows;
        $this->timezone = $timezone;
    }

    /** @return Announcement[] */
    public function publishedIn(string $placement): array
    {
        $filtered = [];

        foreach ($this->rows as $row) {
            if (($row['placement'] ?? null) !== $placement) {
                continue;
            }

            if (($row['status'] ?? null) !== 'published' || !empty($row['deleted_at'])) {
                continue;
            }

            $filtered[] = $row;
        }

        usort($filtered, function (array $a, array $b) {
            $priority = ($b['priority'] ?? 0) <=> ($a['priority'] ?? 0);

            if ($priority !== 0) {
                return $priority;
            }

            return ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0);
        });

        $announcements = [];

        foreach ($filtered as $row) {
            $announcements[] = new Announcement($row, $this->timezone);
        }

        return $announcements;
    }
}
