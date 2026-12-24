<?php

namespace Minio\Services\Pages;

/**
 * Turns an uploaded file (JSON export or CSV) into import rows.
 */
class PageImportReader
{
    /**
     * @return array<int, PageImportRow>|null null when the file is not a valid import
     */
    public function read(string $contents, string $extension, string $locale): ?array
    {
        $rows = strtolower($extension) === 'csv'
            ? $this->csvRows($contents, $locale)
            : $this->jsonRows($contents);

        if ($rows === null) {
            return null;
        }

        return array_values(array_filter(array_map(PageImportRow::fromArray(...), $rows)));
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    private function jsonRows(string $contents): ?array
    {
        $data = json_decode($contents, true);

        if (! is_array($data) || ! is_array($data['pages'] ?? null)) {
            return null;
        }

        return array_values(array_filter($data['pages'], 'is_array'));
    }

    /**
     * Header row required: title, slug; optional parent_path, meta_title,
     * meta_description, content (HTML). Values are stored for $locale.
     *
     * @return array<int, array<string, mixed>>|null
     */
    private function csvRows(string $contents, string $locale): ?array
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        $lines = array_values(array_filter(preg_split('/\r\n|\n|\r/', $contents) ?: [], fn (string $line) => trim($line) !== ''));

        if (count($lines) < 2) {
            return null;
        }

        $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $header = array_map(fn ($name) => strtolower(trim((string) $name)), str_getcsv($lines[0], $delimiter));

        if (! in_array('title', $header, true) || ! in_array('slug', $header, true)) {
            return null;
        }

        $rows = [];

        foreach (array_slice($lines, 1) as $line) {
            $cells = str_getcsv($line, $delimiter);
            $row = [];

            foreach ($header as $index => $name) {
                $row[$name] = trim((string) ($cells[$index] ?? ''));
            }

            $parent = trim($row['parent_path'] ?? '', '/');
            $optional = fn (string $key): array => ($row[$key] ?? '') !== '' ? [$locale => $row[$key]] : [];

            $rows[] = [
                'path' => trim($parent.'/'.$row['slug'], '/'),
                'parent_path' => $parent,
                'title' => [$locale => $row['title']],
                'slug' => [$locale => $row['slug']],
                'meta_title' => $optional('meta_title'),
                'meta_description' => $optional('meta_description'),
                'content' => ($row['content'] ?? '') !== '' ? ['mode' => 'rich_text', 'rich_text' => [$locale => $row['content']]] : null,
            ];
        }

        return $rows;
    }
}
