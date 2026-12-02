<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Enum;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;

/**
 * 多规则之间的逻辑关系。
 */
enum RuleRelation: string implements EnhancedEnum
{
    use EnumEnhance;

    case Any = 'or';
    case All = 'and';

    public static function fromConfig(string $value): self
    {
        return self::tryGuess(strtolower(trim($value))) ?? self::Any;
    }

    /**
     * @return array<int|string, string>
     */
    protected static function defaultMessages(string $localizationGroup): array
    {
        return [
            self::Any->value => '任一满足',
            self::All->value => '全部满足',
        ];
    }
}
