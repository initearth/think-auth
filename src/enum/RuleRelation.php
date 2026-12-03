<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\enum;

/**
 * 多规则之间的逻辑关系。
 */
enum RuleRelation: string
{
    case Any = 'or';
    case All = 'and';

    public static function fromConfig(string $value): self
    {
        return self::tryFrom(strtolower(trim($value))) ?? self::Any;
    }
}
