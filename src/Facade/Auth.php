<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Facade;

use Initearth\ThinkAuth\Enum\AuthType;
use Initearth\ThinkAuth\Enum\CheckMode;
use Initearth\ThinkAuth\Enum\RuleRelation;
use Initearth\ThinkAuth\Domain\Auth as AuthService;
use Initearth\ThinkAuth\Domain\AuthContext;
use Initearth\ThinkAuth\Value\RoleSet;
use think\Facade;

/**
 * 认证服务门面（宿主项目可选入口）。
 *
 * 门面只做静态转发，实例始终由 ThinkPHP 容器解析；
 * 需要显式依赖管理的项目仍可直接注入 Initearth\ThinkAuth\Domain\Auth。
 *
 * @method static bool                                   check(string|array<int, bool|float|int|string|null> $names, int $uid, AuthType $type = AuthType::Realtime, CheckMode $mode = CheckMode::Url, RuleRelation $relation = RuleRelation::Any, ?AuthContext $context = null)
 * @method static list<string>                           rules(int $uid, AuthType $type = AuthType::Realtime, ?AuthContext $context = null)
 * @method static list<array<string, bool|float|int|string|null>> roleRecords(int $uid, ?AuthContext $context = null)
 * @method static list<int>                              roleIds(int $uid, ?AuthContext $context = null)
 * @method static list<array<string, bool|float|int|string|null>|bool|float|int|string|null> roles(int $uid, string $field = '', ?AuthContext $context = null)
 * @method static bool                                   hasRole(int $uid, int|string $role, ?AuthContext $context = null)
 * @method static bool                                   hasAnyRole(int $uid, array<int|string, bool|float|int|string|null>|RoleSet $roles, ?AuthContext $context = null)
 * @method static bool                                   hasAllRoles(int $uid, array<int|string, bool|float|int|string|null>|RoleSet $roles, ?AuthContext $context = null)
 * @method static void                                   clearCache(int $uid, ?AuthType $type = null, ?AuthContext $context = null)
 * @method static int                                    deleteUserData(int $uid)
 * @method static string                                 cacheKey(int $uid, AuthType $type)
 * @method static string                                 cacheIndexKey(int $uid)
 *
 * @see AuthService
 */
final class Auth extends Facade
{
    protected static function getFacadeClass(): string
    {
        return AuthService::class;
    }
}
