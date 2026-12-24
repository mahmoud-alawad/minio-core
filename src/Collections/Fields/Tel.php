<?php

namespace Minio\Collections\Fields;

class Tel extends Field
{
    protected string $type = 'tel';

    protected function defaultRules(): array
    {
        return ['string', 'max:50'];
    }
}
