<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\contract;

use BackedEnum;
use Initearth\ThinkResponse\enums\ResponseStatus;

/**
 * 认证业务码契约：六位码前三位对应 HTTP 状态。
 */
interface ResponseCode extends BackedEnum
{
    public function code(): int;

    public function httpStatus(): int;

    public function status(): ResponseStatus;

    public function isSuccess(): bool;
}
