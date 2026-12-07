<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\auth;

use Closure;

/**
 * 请求级鉴权上下文。
 *
 * 由调用方显式创建并传入 Auth，绝不挂载在容器单例上；
 * 因此在 Think-Swoole 常驻 worker 中不会跨请求残留。
 */
final class AuthContext
{
    /** @var array<string, list<string>> */
    private array $ruleLists = [];

    /** @var array<string, array<string, list<array<string, AuthParam>>>> */
    private array $indices = [];

    /** @var array<int, list<int>> */
    private array $roleIds = [];

    /** @var array<int, list<array<string, bool|float|int|string|null>>> */
    private array $roleRecords = [];

    /** @var array<int, array<string, bool|float|int|string|null>> */
    private array $users = [];

    /**
     * @param Closure(): list<string> $factory
     *
     * @return list<string>
     */
    public function ruleList(string $key, Closure $factory): array
    {
        return $this->ruleLists[$key] ??= $factory();
    }

    /**
     * @param Closure(): array<string, list<array<string, AuthParam>>> $factory
     *
     * @return array<string, list<array<string, AuthParam>>>
     */
    public function index(string $key, Closure $factory): array
    {
        return $this->indices[$key] ??= $factory();
    }

    /**
     * @param Closure(): list<int> $factory
     *
     * @return list<int>
     */
    public function roleIds(int $uid, Closure $factory): array
    {
        return $this->roleIds[$uid] ??= $factory();
    }

    /**
     * @param Closure(): list<array<string, bool|float|int|string|null>> $factory
     *
     * @return list<array<string, bool|float|int|string|null>>
     */
    public function roleRecords(int $uid, Closure $factory): array
    {
        return $this->roleRecords[$uid] ??= $factory();
    }

    /**
     * @param Closure(): array<string, bool|float|int|string|null> $factory
     *
     * @return array<string, bool|float|int|string|null>
     */
    public function user(int $uid, Closure $factory): array
    {
        return $this->users[$uid] ??= $factory();
    }

    public function forget(int $uid, ?int $type): void
    {
        foreach (array_keys($this->ruleLists) as $key) {
            if ($this->isUserKey($key, $uid, $type, false)) {
                unset($this->ruleLists[$key]);
            }
        }

        foreach (array_keys($this->indices) as $key) {
            if ($this->isUserKey($key, $uid, $type, true)) {
                unset($this->indices[$key]);
            }
        }

        unset($this->roleIds[$uid], $this->roleRecords[$uid], $this->users[$uid]);
    }

    private function isUserKey(string $key, int $uid, ?int $type, bool $index): bool
    {
        $uidPattern = preg_quote((string) $uid, '/');
        $suffix     = $index ? ':index' : '';

        foreach ([
            '/_auth_list_' . $uidPattern . ':(\d+)' . $suffix . '$/',
            '/^' . $uidPattern . ':(\d+)' . $suffix . '$/',
        ] as $pattern) {
            if (preg_match($pattern, $key, $matches) === 1) {
                return $type === null || (int) $matches[1] === $type;
            }
        }

        return false;
    }
}
