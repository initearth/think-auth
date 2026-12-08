<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\enum;

use Initearth\ThinkEnums\contract\EnhancedEnum;
use Initearth\ThinkEnums\support\EnumEnhance;

/**
 * 认证模式：是否同时校验规则名中的 GET 参数。
 */
enum CheckMode: string implements EnhancedEnum
{
    use EnumEnhance;

    case Url  = 'url';
    case Node = 'node';

    /**
     * @return array<string, string>
     */
    public static function defaultMessages(string $group = EnhancedEnum::DEFAULT_GROUP): array
    {
        return $group === EnhancedEnum::DEFAULT_GROUP ? [
            'Url'  => '校验规则名与 GET 参数',
            'Node' => '仅校验规则名',
        ] : [];
    }

    public static function fromConfig(string $value): self
    {
        return self::tryFrom(strtolower(trim($value))) ?? self::Url;
    }

    public function checksRequest(): bool
    {
        return $this === self::Url;
    }
}
