<?php

namespace Minio\Collections\Fields;

class Select extends Field
{
    protected string $type = 'select';

    /** @var array<int|string, string> */
    protected array $options = [];

    /**
     * @param  array<int|string, string>  $options  value => label
     */
    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    protected function defaultRules(): array
    {
        return $this->options === [] ? [] : ['in:'.implode(',', array_keys($this->options))];
    }

    public function toArray(): array
    {
        return parent::toArray() + ['options' => $this->options];
    }
}
