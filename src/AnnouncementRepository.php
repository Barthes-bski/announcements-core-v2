<?php

namespace Inudev\Announcements;

/** Implementa esta interfaz para leer los avisos desde otra fuente. */
interface AnnouncementRepository
{
    /** @return Announcement[] publicados en la ubicación, ordenados por preferencia */
    public function publishedIn(string $placement): array;
}
