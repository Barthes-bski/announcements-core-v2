<?php

namespace Inudev\Announcements;

/** Validación reutilizable por cualquier panel de administración. */
final class AnnouncementData
{
    const FIELDS = [
        'title', 'content', 'type', 'placement', 'image_path', 'cta_label', 'cta_url', 'featured',
        'is_dismissible', 'priority', 'sort_order', 'status', 'starts_at', 'ends_at',
        'published_at', 'trigger', 'trigger_delay', 'target_pages',
    ];

    const DEFAULTS = [
        'type' => 'info',
        'placement' => 'popup',
        'status' => 'draft',
        'trigger' => 'page_load',
        'featured' => 0,
        'is_dismissible' => 1,
        'priority' => 0,
    ];

    /**
     * @param array<string, mixed> $data
     * @return array<string, string> errores por campo; vacío si todo está bien
     */
    public static function validate(array $data): array
    {
        $errors = [];

        if (trim((string) ($data['title'] ?? '')) === '') {
            $errors['title'] = 'El título es obligatorio.';
        }

        $options = [
            'type' => Announcement::TYPES,
            'placement' => Announcement::PLACEMENTS,
            'status' => Announcement::STATUSES,
            'trigger' => Announcement::TRIGGERS,
        ];

        foreach ($options as $field => $allowed) {
            if (!in_array($data[$field] ?? null, $allowed, true)) {
                $errors[$field] = 'Valor no permitido. Usa: ' . implode(', ', $allowed) . '.';
            }
        }

        if (!empty($data['cta_url']) && !Announcement::isSafeUrl($data['cta_url'])) {
            $errors['cta_url'] = 'La URL debe comenzar con http, https, mailto, tel o /.';
        }

        foreach (['starts_at', 'ends_at'] as $field) {
            if (!empty($data[$field]) && strtotime((string) $data[$field]) === false) {
                $errors[$field] = 'Fecha no válida.';
            }
        }

        if (!empty($data['starts_at']) && !empty($data['ends_at'])
            && strtotime((string) $data['ends_at']) < strtotime((string) $data['starts_at'])) {
            $errors['ends_at'] = 'La fecha de término es anterior a la de inicio.';
        }

        return $errors;
    }
}
