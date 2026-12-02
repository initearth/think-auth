<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Adapter\Think\Model;

use think\Model;

/**
 * 用户模型。表名由 auth.auth_user 配置指定（不含数据库前缀）。
 */
class User extends Model
{
    /** @var string */
    protected $name = 'member';

    /** @var string */
    protected $pk = 'id';

    public function useTable(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /**
     * 仅删除权限关联；缓存需由注入的 Auth::deleteUserData() 同步清理。
     *
     * @deprecated 使用容器中 Auth 服务的 deleteUserData()，下一主版本移除。
     */
    #[\Deprecated(message: '改用 Auth::deleteUserData()，它会同步清理缓存', since: '8.4')]
    public static function deleteAuthData(int $uid): int
    {
        return (int) RoleUser::where('user_id', $uid)->delete();
    }
}
