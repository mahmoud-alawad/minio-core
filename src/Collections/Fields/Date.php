<?php

namespace Minio\Collections\Fields;

class Date extends Field
{
    protected string $type = 'date';

    protected function defaultRules(): array
    {
        return ['date'];
    }
}
