<?php

namespace Minio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rule;

class FormField extends Model
{
    /** Used when a published `config/cms.php` predates `uploads.form_mimes`. */
    private const DEFAULT_UPLOAD_EXTENSIONS = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'txt'];

    protected $guarded = [];

    protected $casts = [
        'required' => 'boolean',
        'width' => 'integer',
        'sort_order' => 'integer',
        'conditions' => 'array',
    ];

    public const TYPES = [
        'text',
        'textarea',
        'number',
        'email',
        'url',
        'tel',
        'date',
        'select',
        'radio',
        'checkbox',
        'consent',
        'file',
        'hidden',
    ];

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function isOptionType(): bool
    {
        return in_array($this->getAttribute('type'), ['select', 'radio', 'checkbox'], true);
    }

    /**
     * Parses the raw "value|Label" (or just "value") lines into an options array.
     *
     * @return array<string, string>
     */
    public function parsedOptions(): array
    {
        $options = [];

        foreach (preg_split('/\r?\n/', (string) $this->getAttribute('options')) as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            [$value, $label] = str_contains($line, '|')
                ? explode('|', $line, 2)
                : [$line, $line];

            $options[trim($value)] = trim($label);
        }

        return $options;
    }

    /**
     * Field config consumed by the public renderer (x-site.form) and the
     * admin submissions views.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $config = [
            'name' => $this->getAttribute('name'),
            'label' => $this->getAttribute('label'),
            'type' => $this->getAttribute('type'),
            'required' => $this->getAttribute('required'),
            'width' => (int) $this->getAttribute('width'),
            'class' => $this->getAttribute('class'),
            'placeholder' => $this->getAttribute('placeholder'),
            'description' => $this->getAttribute('description'),
        ];

        if ($this->isOptionType()) {
            $config['options'] = $this->parsedOptions();
        }

        if (! empty($this->getAttribute('conditions'))) {
            $config['conditions'] = $this->getAttribute('conditions');
        }

        return $config;
    }

    /**
     * Laravel validation rules for this field.
     *
     * @return array<int, mixed>
     */
    public function validationRules(): array
    {
        if ($this->getAttribute('type') === 'hidden') {
            return ['nullable', 'string', 'max:255'];
        }

        $rules = [$this->getAttribute('required') ? 'required' : 'nullable'];

        array_push($rules, ...match ($this->getAttribute('type')) {
            'email' => ['email'],
            'url' => ['url'],
            'number' => ['numeric'],
            'date' => ['date'],
            'file' => $this->fileRules(),
            'checkbox' => [$this->getOptionKeys() ? 'array' : 'boolean'],
            'consent' => [$this->getAttribute('required') ? 'accepted' : 'boolean'],
            default => ['string'],
        });

        if (in_array($this->getAttribute('type'), ['text', 'textarea', 'email', 'url', 'tel'], true)) {
            $rules[] = 'max:255';
        }

        if (in_array($this->getAttribute('type'), ['select', 'radio'], true) && $this->getOptionKeys()) {
            $rules[] = Rule::in($this->getOptionKeys());
        }

        return $rules;
    }

    /**
     * Upload rules for public "file" fields: both the client-supplied extension
     * ("extensions") and the content-sniffed type ("mimes") must be on the
     * whitelist, so a renamed HTML/PHP payload is rejected either way.
     *
     * @return array<int, string>
     */
    protected function fileRules(): array
    {
        $allowed = implode(',', (array) config('cms.uploads.form_mimes', self::DEFAULT_UPLOAD_EXTENSIONS));
        $maxSize = (int) config('cms.uploads.form_max_size', 5120);

        return ['file', "extensions:{$allowed}", "mimes:{$allowed}", "max:{$maxSize}"];
    }

    /**
     * @return array<int, string>
     */
    public function getOptionKeys(): array
    {
        return array_keys($this->parsedOptions());
    }
}
