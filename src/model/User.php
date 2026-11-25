<?php

declare(strict_types=1);

namespace Initearth\auth\model;

use think\Model;
use Initearth\auth\service\Auth;

/**
 * 用户模型
 *
 * 表名由 auth.auth_user 配置指定，不包含数据库前缀
 */
class User extends Model
{
    protected $name = 'member';

    protected $pk = 'id';

    /**
     * 设置用户表名（不含数据库前缀）
     */
    public function useTable(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /**
     * 删除用户在权限表中的关联数据，并清理其鉴权缓存。
     *
     * 用户表由主项目自行管理，本方法只处理 auth_role_user 中的记录；
     * 可在主项目删除用户时调用。
     */
    public static function deleteAuthData(int $uid): int
    {
        $deleted = RoleUser::where('user_id', $uid)->delete();

        try {
            app(Auth::class)->clearCache($uid);
        } catch (\Throwable $e) {
            // 认证服务未注册（如安装阶段）时忽略
        }

        return $deleted;
    }
}