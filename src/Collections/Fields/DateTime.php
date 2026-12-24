<?php

namespace Minio\Collections\Fields;

class DateTime extends Field
{
    protected string $type = 'datetime';

    protected function defaultRules(): array
    {
        return ['date'];
    }
}
