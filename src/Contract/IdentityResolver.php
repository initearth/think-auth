<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Contract;

use think\Request;

/**
 * 从请求中解析可信用户 ID。
 */
interface IdentityResolver
{
    public function resolve(Request $request): int;
}
