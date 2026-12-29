<?php

namespace Inudev\Announcements;

use DateTimeImmutable;

final class AnnouncementService
{
    /** @var AnnouncementRepository */
    private $repository;

    public function __construct(AnnouncementRepository $repository)
    {
        $this->repository = $repository;
    }

    public function forDisplay(string $placement, string $path, ?DateTimeImmutable $now = null): ?Announcement
    {
        return $this->allForDisplay($placement, $path, $now)[0] ?? null;
    }

    /** @return Announcement[] todos los vigentes para la página, por preferencia */
    public function allForDisplay(string $placement, string $path, ?DateTimeImmutable $now = null): array
    {
        $now = $now ?: new DateTimeImmutable();

        return array_values(array_filter(
            $this->repository->publishedIn($placement),
            function (Announcement $announcement) use ($now, $path) {
                return $announcement->isActive($now) && $announcement->matchesPath($path);
            }
        ));
    }
}
