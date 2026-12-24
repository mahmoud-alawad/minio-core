<?php

namespace Minio\Services\Pages;

/**
 * One page of an import file, whatever the format (JSON or CSV) it came from.
 * Translatable values are arrays keyed by locale.
 */
final readonly class PageImportRow
{
    /**
     * @param  array<string, string>  $title
     * @param  array<string, string>  $slug
     * @param  array<string, string>  $metaTitle
     * @param  array<string, string>  $metaDescription
     * @param  array<string, string>  $metaKeywords
     * @param  array<string, string>  $canonicalUrl
     * @param  array<string, mixed>|null  $content
     */
    public function __construct(
        public ?string $path,
        public ?string $parentPath,
        public array $title,
        public array $slug,
        public string $robots = 'index,follow',
        public array $metaTitle = [],
        public array $metaDescription = [],
        public array $metaKeywords = [],
        public array $canonicalUrl = [],
        public ?array $content = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): ?self
    {
        $strings = fn (mixed $value): array => array_filter((array) $value, 'is_string');

        $title = $strings($data['title'] ?? []);
        $slug = $strings($data['slug'] ?? []);

        if ($title === [] || $slug === []) {
            return null;
        }

        return new self(
            path: self::nonEmpty($data['path'] ?? null),
            parentPath: self::nonEmpty($data['parent_path'] ?? null),
            title: $title,
            slug: $slug,
            robots: is_string($data['robots'] ?? null) ? $data['robots'] : 'index,follow',
            metaTitle: $strings($data['meta_title'] ?? []),
            metaDescription: $strings($data['meta_description'] ?? []),
            metaKeywords: $strings($data['meta_keywords'] ?? []),
            canonicalUrl: $strings($data['canonical_url'] ?? []),
            content: is_array($data['content'] ?? null) ? $data['content'] : null,
        );
    }

    /** How deep the page sits, used to import parents before children. */
    public function depth(): int
    {
        return substr_count((string) $this->path, '/');
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(?int $parentId): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'parent_id' => $parentId,
            'robots' => $this->robots,
            'meta_title' => $this->metaTitle,
            'meta_description' => $this->metaDescription,
            'meta_keywords' => $this->metaKeywords,
            'canonical_url' => $this->canonicalUrl,
            'content' => $this->content,
        ];
    }

    private static function nonEmpty(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
