<?php

namespace Minio\Traits;

/**
 * Converts a DB-driven field row (name, label, type, options, ...) into
 * the field-config array shape the admin form pipeline (FieldConfigService,
 * ValidationService, x-admin.field) already knows how to render and
 * validate. Shared between Field (FieldGroup subfields) and BlockField
 * (BlockType subfields) since both expose the same columns.
 */
trait ConvertsToFieldConfig
{
    /**
     * @return array<string, mixed>
     */
    public function toConfig(): array
    {
        $required = (bool) $this->getAttribute('required');
        $type = (string) $this->getAttribute('type');

        $rules = [$required ? 'required' : 'nullable'];

        $rules[] = match ($type) {
            'email' => 'email',
            'url' => 'url',
            'number' => 'numeric',
            'date', 'datetime' => 'date',
            'toggle' => 'boolean',
            default => 'string',
        };

        $config = [
            'type' => $type,
            'label' => $this->getAttribute('label'),
            'placeholder' => $this->getAttribute('placeholder'),
            'description' => $this->getAttribute('description'),
            'translatable' => $this->getAttribute('translatable'),
            'width' => $this->getAttribute('width'),
            'rules' => $rules,
        ];

        if ($type === 'select' && filled($this->getAttribute('options'))) {
            $config['options'] = $this->parsedOptions();
        }

        return array_filter($config, fn ($value) => $value !== null);
    }

    /**
     * Parses the raw "value|Label" (or just "value") lines into an
     * options array for the select field type.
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
}
