<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Domain;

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
        $prefix = $uid . ':';

        foreach (array_keys($this->ruleLists) as $key) {
            if (str_starts_with($key, $prefix)) {
                unset($this->ruleLists[$key], $this->indices[$key . ':index']);
            }
        }

        unset($this->roleIds[$uid], $this->roleRecords[$uid], $this->users[$uid]);

        if ($type !== null) {
            unset($this->indices[$prefix . $type . ':index']);
        }
    }
}
