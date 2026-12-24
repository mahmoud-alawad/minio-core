<?php

namespace Minio\Collections\Fields;

class Url extends Field
{
    protected string $type = 'url';

    protected function defaultRules(): array
    {
        return ['url', 'max:2048'];
    }
}
