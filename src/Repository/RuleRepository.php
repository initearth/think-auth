<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Repository;

use Initearth\ThinkAuth\Contract\RuleSource;
use Initearth\ThinkAuth\Adapter\Think\Model\Role;
use Initearth\ThinkAuth\Adapter\Think\Model\RoleRule;
use Initearth\ThinkAuth\Adapter\Think\Model\Rule;
use Initearth\ThinkAuth\Adapter\Think\Model\RoleUser;
use Initearth\ThinkAuth\Adapter\Think\Model\User;
use think\Model;

/**
 * RBAC 数据访问实现。
 *
 * 所有 ActiveRecord 调用都收敛在此处，业务服务只依赖 RuleSource 接口。
 */
final class RuleRepository implements RuleSource
{
    public function roleIds(int $uid): array
    {
        $roleTable = (new Role())->getTable();
        $columns   = RoleUser::alias('ru')
            ->join($roleTable . ' r', 'r.id = ru.role_id')
            ->where('ru.user_id', $uid)
            ->where('r.status', 1)
            ->column('ru.role_id');

        $roleIds = [];

        foreach ($columns as $column) {
            if (is_int($column) || is_string($column)) {
                $roleIds[] = (int) $column;
            }
        }

        return $roleIds;
    }

    public function roleRecords(array $roleIds): array
    {
        if ($roleIds === []) {
            return [];
        }

        $records = [];

        /** @var iterable<Role> $roles */
        $roles = Role::whereIn('id', $roleIds)->select();

        foreach ($roles as $role) {
            $records[] = self::scalars($role->toArray());
        }

        return $records;
    }

    public function activeRules(array $roleIds): array
    {
        if ($roleIds === []) {
            return [];
        }

        $rules = [];

        /** @var iterable<RoleRule> $roleRules */
        $roleRules = RoleRule::whereIn('role_id', $roleIds)->with(['rule'])->select();

        foreach ($roleRules as $roleRule) {
            /** @var Rule|null $rule */
            $rule = $roleRule->get('rule');

            if ($rule === null || (int) $rule->status !== 1) {
                continue;
            }

            /** @var AuthScalar $ruleName */
            $ruleName = $rule->get('name');
            $name     = strtolower(trim((string) $ruleName));

            if ($name === '') {
                continue;
            }

            $rules[] = [
                'name'      => $name,
                'condition' => trim((string) $rule->condition),
            ];
        }

        return $rules;
    }

    public function userData(int $uid, string $table, string $primaryKey): array
    {
        $user = (new User())->useTable($table)->where($primaryKey, $uid)->find();

        return $user instanceof Model ? self::scalars($user->toArray()) : [];
    }

    public function deleteUserRoles(int $uid): int
    {
        return (int) RoleUser::where('user_id', $uid)->delete();
    }

    /**
     * 条件表达式只消费标量字段；嵌套数组等结构在此边界被丢弃。
     *
     * @param array<int|string, bool|float|int|string|null|array<int|string, bool|float|int|string|null>> $row
     *
     * @return array<string, bool|float|int|string|null>
     */
    private static function scalars(array $row): array
    {
        $result = [];

        foreach ($row as $key => $value) {
            $result[(string) $key] = match (true) {
                $value === null, is_bool($value), is_float($value), is_int($value), is_string($value) => $value,
                default                                                                              => null,
            };
        }

        return $result;
    }
}
