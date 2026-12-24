<?php

namespace Minio\Collections\Fields;

class Textarea extends Field
{
    protected string $type = 'textarea';

    protected function defaultRules(): array
    {
        return ['string'];
    }

    public function rows(int $rows): static
    {
        return $this->set('rows', $rows);
    }
}
