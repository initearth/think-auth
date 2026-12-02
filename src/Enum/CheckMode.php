<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Enum;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;

/**
 * 认证模式：是否同时校验规则名中的 GET 参数。
 */
enum CheckMode: string implements EnhancedEnum
{
    use EnumEnhance;

    case Url  = 'url';
    case Node = 'node';

    public static function fromConfig(string $value): self
    {
        return self::tryGuess(strtolower(trim($value))) ?? self::Url;
    }

    public function checksRequest(): bool
    {
        return $this === self::Url;
    }

    /**
     * @return array<int|string, string>
     */
    protected static function defaultMessages(string $localizationGroup): array
    {
        return [
            self::Url->value  => 'URL 模式',
            self::Node->value => '节点模式',
        ];
    }
}
