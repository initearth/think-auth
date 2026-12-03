<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\value;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use JsonSerializable;
use Traversable;

/**
 * 角色标识集合。同时实现 Countable 与 IteratorAggregate，
 * 供需要"可计数且可遍历"契约的调用方使用交集类型约束。
 *
 * @implements IteratorAggregate<int, int|string>
 */
final class RoleSet implements Countable, IteratorAggregate, JsonSerializable
{
    /** @var list<int|string> */
    private array $roles;

    /**
     * @param array<int|string, bool|float|int|string|null> $roles
     */
    public function __construct(array $roles = [])
    {
        $valid = array_values(array_filter(
            $roles,
            static fn ($role): bool => is_int($role) || is_string($role)
        ));

        $this->roles = $valid;
    }

    public function count(): int
    {
        return count($this->roles);
    }

    /**
     * @return Traversable<int, int|string>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->roles);
    }

    /**
     * @return list<int|string>
     */
    public function jsonSerialize(): array
    {
        return $this->roles;
    }

    /**
     * @return list<int|string>
     */
    public function all(): array
    {
        return $this->roles;
    }
}
