<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Adapter\Think\Model;

use think\Model;
use think\model\relation\HasMany;

/**
 * 权限角色。
 *
 * @property int    $id
 * @property string $title
 */
class Role extends Model
{
    /** @var string */
    protected $name = 'auth_role';

    /** @var string */
    protected $pk = 'id';

    public static function onAfterDelete(Model $role): void
    {
        $roleId = $role->getData('id');
        RoleRule::where('role_id', $roleId)->delete();
        RoleUser::where('role_id', $roleId)->delete();
    }

    /**
     * 标准化状态值。
     */
    /**
     * @param bool|float|int|string|null|array<int|string, bool|float|int|string|null> $value
     */
    protected function setStatusAttr(bool|float|int|string|null|array $value): int
    {
        return in_array($value, ['on', 'true', '1', 1, true], true) ? 1 : 0;
    }

    /**
     * 角色下的用户数量。
     */
    protected function getUserNumAttr(): int
    {
        return (int) RoleUser::where('role_id', $this->getData('id'))->count();
    }

    public function rules(): HasMany
    {
        return $this->hasMany(RoleRule::class, 'role_id', 'id');
    }
}
