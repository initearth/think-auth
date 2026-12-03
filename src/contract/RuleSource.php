<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\contract;

/**
 * RBAC 数据读取契约。服务层只依赖此接口，便于在常驻内存场景下替换实现。
 */
interface RuleSource
{
    /**
     * 用户所属且处于启用状态的角色 ID。
     *
     * @return list<int>
     */
    public function roleIds(int $uid): array;

    /**
     * @param list<int> $roleIds
     *
     * @return list<array<string, bool|float|int|string|null>>
     */
    public function roleRecords(array $roleIds): array;

    /**
     * 角色下的启用规则。
     *
     * @param list<int> $roleIds
     *
     * @return list<array{name: string, condition: string}>
     */
    public function activeRules(array $roleIds): array;

    /**
     * @return array<string, bool|float|int|string|null>
     */
    public function userData(int $uid, string $table, string $primaryKey): array;

    /**
     * 删除用户的全部角色关联，返回删除行数。
     */
    public function deleteUserRoles(int $uid): int;
}
