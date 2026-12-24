<?php

namespace Minio\Collections\Fields;

class Email extends Field
{
    protected string $type = 'email';

    protected function defaultRules(): array
    {
        return ['email', 'max:255'];
    }
}
