<?php

namespace Minio\Enums;

/**
 * How a page's body is authored. All modes are kept in storage regardless of
 * the active one, so switching back and forth never loses content.
 */
enum ContentMode: string
{
    case Blocks = 'blocks';
    case Builder = 'builder';

    /** Unknown or missing values fall back to blocks. */
    public static function normalize(mixed $value): self
    {
         return is_string($value)
            ? (self::tryFrom($value) ?? self::Blocks)
            : self::Blocks;
    }
}
