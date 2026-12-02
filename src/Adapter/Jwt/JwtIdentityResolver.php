<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Adapter\Jwt;

use Initearth\ThinkAuth\Contract\IdentityResolver;
use Initearth\ThinkJwt\ValueObject\Claims;
use think\Request;

/**
 * 从 think-jwt 写入的 claims / auth 中解析 uid。
 */
final class JwtIdentityResolver implements IdentityResolver
{
    public function __construct(
        private readonly string $claim = 'user_id',
        private readonly bool $subjectFallback = false,
    ) {
    }

    public function resolve(Request $request): int
    {
        /** @var Claims|null $claims */
        $claims = $request->jwtClaims ?? null;

        if ($claims instanceof Claims) {
            if (!$claims->isAccess) {
                return 0;
            }

            /** @var array<string, bool|float|int|string|null|array<int|string, bool|float|int|string|null>> $data */
            $data = $claims->data;
            $uid  = $this->positiveInt($data[$this->claim] ?? null);

            if ($uid > 0) {
                return $uid;
            }

            return $this->subjectFallback ? $this->positiveInt($claims->subject) : 0;
        }

        /** @var array<string, bool|float|int|string|null|array<int|string, bool|float|int|string|null>> $auth */
        $auth = $request->auth ?? [];

        return $this->positiveInt($auth[$this->claim] ?? null);
    }

    /**
     * @param bool|float|int|string|null|array<int|string, bool|float|int|string|null> $value
     */
    private function positiveInt(bool|float|int|string|null|array $value): int
    {
        return match (true) {
            is_int($value) && $value > 0                          => $value,
            is_string($value) && ctype_digit($value) && (int) $value > 0 => (int) $value,
            is_float($value) && $value > 0                        => (int) $value,
            default                                               => 0,
        };
    }
}
