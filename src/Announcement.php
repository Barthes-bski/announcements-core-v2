<?php

namespace Inudev\Announcements;

use DateTimeImmutable;
use DateTimeZone;

final class Announcement
{
    const TYPES = ['info', 'success', 'warning', 'danger'];
    const PLACEMENTS = ['top_bar', 'below_header', 'homepage_hero', 'footer', 'popup'];
    const STATUSES = ['draft', 'published', 'archived'];
    const TRIGGERS = ['page_load', 'delay', 'exit_intent'];

    /** @var array<string, mixed> */
    private $row;

    /** @var DateTimeZone */
    private $timezone;

    /** @param array<string, mixed> $row */
    public function __construct(array $row, DateTimeZone $timezone)
    {
        $this->row = $row;
        $this->timezone = $timezone;
    }

    public function isActive(DateTimeImmutable $now): bool
    {
        if (($this->row['status'] ?? null) !== 'published' || !empty($this->row['deleted_at'])) {
            return false;
        }

        $start = $this->date('starts_at');
        $end = $this->date('ends_at');

        return ($start === null || $start <= $now) && ($end === null || $end >= $now);
    }

    public function matchesPath(string $path): bool
    {
        return PathMatcher::matches(PathMatcher::parse($this->row['target_pages'] ?? null), $path);
    }

    /** Datos públicos para el front. */
    public function toArray(string $imageBaseUrl = '/uploads'): array
    {
        $image = $this->row['image_path'] ?? null;

        $url = $this->row['cta_url'] ?? null;

        return [
            'id' => $this->row['id'],
            'title' => $this->row['title'],
            'content' => $this->row['content'] ?? null,
            'type' => $this->row['type'] ?? 'info',
            'placement' => $this->row['placement'] ?? 'popup',
            'image_url' => empty($image) ? null : rtrim($imageBaseUrl, '/') . '/' . rawurlencode(basename($image)),
            'version' => $this->row['updated_at'] ?? '',
            'cta_label' => $this->row['cta_label'] ?? null,
            'cta_url' => self::isSafeUrl($url) ? $url : null,
            'is_dismissible' => (bool) ($this->row['is_dismissible'] ?? true),
            'trigger' => $this->row['trigger'] ?? 'page_load',
            'trigger_delay' => (int) ($this->row['trigger_delay'] ?? 0),
        ];
    }

    /** @param mixed $url */
    public static function isSafeUrl($url): bool
    {
        return is_string($url) && preg_match('#^(https?://|mailto:|tel:|/(?!/))#i', $url) === 1;
    }

    private function date(string $column): ?DateTimeImmutable
    {
        $value = $this->row[$column] ?? null;

        return empty($value) ? null : new DateTimeImmutable($value, $this->timezone);
    }
}
