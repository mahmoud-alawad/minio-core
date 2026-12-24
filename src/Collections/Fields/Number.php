<?php

namespace Minio\Collections\Fields;

class Number extends Field
{
    protected string $type = 'number';

    protected function defaultRules(): array
    {
        return ['numeric'];
    }
}
