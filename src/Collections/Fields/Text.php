<?php

namespace Minio\Collections\Fields;

class Text extends Field
{
    protected string $type = 'text';

    protected function defaultRules(): array
    {
        return ['string', 'max:255'];
    }
}
