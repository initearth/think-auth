<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\enum;

/**
 * 中间件对当前应用做出的鉴权决策。
 */
enum AppDecision: string
{
    case Authorize = 'auth';
    case Skip      = 'skip';
    case Deny      = 'deny';
}
