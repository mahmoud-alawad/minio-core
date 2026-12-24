<?php

namespace Minio\Models;

use Minio\Traits\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Blade;

class EmailTemplate extends Model
{
    use HasFactory;
    use HasTranslations;
    use SoftDeletes;

    protected $fillable = [
        'key',
        'description',
        'subject',
        'body',
        'from_name',
        'active',
    ];

    /**
     * Translatable attributes.
     */
    protected array $translatable = [
        'subject',
        'body',
        'from_name',
    ];

    protected function casts(): array
    {
        return [
            'subject' => 'array',
            'body' => 'array',
            'from_name' => 'array',

            'active' => 'boolean',
        ];
    }

    /**
     * Resolves an active template by its key.
     */
    public static function forKey(string $key): ?static
    {
        return static::query()
            ->where('key', $key)
            ->where('active', true)
            ->first();
    }

    /**
     * Renders the template (subject, body and from-name) for the given
     * locale, compiling Blade placeholders such as "{{ $name }}" with the
     * provided variables.
     *
     * @param  array<string, mixed>  $variables
     * @return array{subject: string, body: string, from_name: ?string}
     */
    public function render(array $variables = [], ?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return [
            'subject' => Blade::render(
                (string) $this->getTranslation('subject', $locale, false),
                $variables
            ),
            'body' => Blade::render(
                (string) $this->getTranslation('body', $locale, false),
                $variables
            ),
            'from_name' => $this->getTranslation('from_name', $locale, false),
        ];
    }
}
