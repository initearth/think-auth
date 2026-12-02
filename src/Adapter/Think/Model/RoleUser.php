<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Adapter\Think\Model;

use think\Model;
use think\model\relation\HasMany;
use think\model\relation\HasOne;

/**
 * 用户与角色的关系
 */
class RoleUser extends Model
{
    /** @var string */
    protected $name = 'auth_role_user';

    /** @var string */
    protected $pk = 'user_id';

    /**
     * 角色对应的规则
     */
    public function rules(): HasMany
    {
        return $this->hasMany(RoleRule::class, 'role_id', 'role_id');
    }

    /**
     * 对应的角色
     */
    public function role(): HasOne
    {
        return $this->hasOne(Role::class, 'id', 'role_id');
    }
}