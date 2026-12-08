<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\enum;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\support\EnumEnhance;

/**
 * 多规则之间的逻辑关系。
 */
enum RuleRelation: string implements EnhancedEnum
{
    use EnumEnhance;

    case Any = 'or';
    case All = 'and';

    /**
     * @return array<string, string>
     */
    public static function defaultMessages(string $group = EnhancedEnum::DEFAULT_GROUP): array
    {
        return $group === EnhancedEnum::DEFAULT_GROUP ? [
            'Any' => '满足任一规则',
            'All' => '满足全部规则',
        ] : [];
    }

    public static function fromConfig(string $value): self
    {
        return self::tryFrom(strtolower(trim($value))) ?? self::Any;
    }
}
