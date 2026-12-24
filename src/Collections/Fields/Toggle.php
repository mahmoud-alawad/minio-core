<?php

namespace Minio\Collections\Fields;

class Toggle extends Field
{
    protected string $type = 'toggle';

    protected function defaultRules(): array
    {
        return ['boolean'];
    }
}
