<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Enum;

/**
 * 认证模式：是否同时校验规则名中的 GET 参数。
 */
enum CheckMode: string
{
    case Url  = 'url';
    case Node = 'node';

    public static function fromConfig(string $value): self
    {
        return self::tryFrom(strtolower(trim($value))) ?? self::Url;
    }

    public function checksRequest(): bool
    {
        return $this === self::Url;
    }
}
