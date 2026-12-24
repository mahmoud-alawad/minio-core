<?php

namespace Minio\Collections\Fields;

class Image extends Field
{
    protected string $type = 'image';

    protected function defaultRules(): array
    {
        return ['image', 'max:5120'];
    }
}
