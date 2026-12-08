<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\config;

use Initearth\ThinkAuth\enum\AuthType;

/**
 * 认证核心配置。
 *
 * 对外只读（不对称可见性），内部通过属性钩子完成归一化；
 * 不再以非类型化数组在层与层之间裸传。
 */
final class AuthConfig
{
    public private(set) bool $enabled;
    public private(set) AuthType $type;
    public private(set) string $userTable;
    public private(set) string $userPrimaryKey;
    public private(set) string $roleTable;
    public private(set) string $ruleTable;
    public private(set) string $roleUserTable;
    public private(set) string $roleRuleTable;

    /** @var list<int> */
    public private(set) array $superAdmins;

    public private(set) int $cacheTtl;

    /**
     * set 钩子替代 setCachePrefix()：所有写入自动归一化。
     */
    public private(set) string $cachePrefix {
        set => rtrim(trim($value), '_');
    }

    /**
     * 纯计算属性，替代 getCacheKeyBase()。
     */
    public string $cacheKeyBase {
        get => $this->cachePrefix;
    }

    /**
     * @param array<string, bool|float|int|string|array<int|string, bool|float|int|string|null>|null> $config
     */
    public function __construct(array $config = [])
    {
        $this->enabled        = self::boolValue($config['auth_on'] ?? 1, true);
        $this->type           = AuthType::fromConfig($config['auth_type'] ?? 1);
        $this->userTable      = self::stringValue($config['auth_user'] ?? 'auth_user');
        $this->userPrimaryKey = self::stringValue($config['auth_user_pk'] ?? 'id');

        $this->roleTable      = self::tableName($config['auth_role'] ?? null, 'auth_role');
        $this->ruleTable      = self::tableName($config['auth_rule'] ?? null, 'auth_rule');
        $this->roleUserTable  = self::tableName($config['auth_role_user'] ?? null, 'auth_role_user');
        $this->roleRuleTable  = self::tableName($config['auth_role_rule'] ?? null, 'auth_role_rule');

        $admins = $config['auth_super_admins'] ?? [];
        $ids    = [];

        foreach (is_array($admins) ? $admins : [] as $admin) {
            if (is_int($admin) && $admin > 0) {
                $ids[] = $admin;

                continue;
            }

            if (!is_string($admin) || filter_var($admin, FILTER_VALIDATE_INT) === false) {
                continue;
            }

            $uid = (int) $admin;

            if ($uid > 0) {
                $ids[] = $uid;
            }
        }

        $this->superAdmins = array_values(array_unique($ids));

        $this->cachePrefix = self::stringValue($config['auth_cache_prefix'] ?? '');
        $this->cacheTtl    = max(0, (int) ($config['auth_cache_ttl'] ?? 0));
    }

    public function isSuperAdmin(int $uid): bool
    {
        return in_array($uid, $this->superAdmins, true);
    }

    /**
     * 只识别明确的布尔表示；其他类型或未知字符串回退默认值。
     *
     * @param bool|float|int|string|array<int|string, bool|float|int|string|null>|null $value
     */
    private static function boolValue(bool|float|int|string|array|null $value, bool $default): bool
    {
        return match (true) {
            $value === true, $value === 1, $value === '1' => true,
            $value === false, $value === 0 => false,
            is_string($value) => match (strtolower($value)) {
                'true', 'on', 'yes' => true,
                '0', 'false', 'off', 'no', '' => false,
                default => $default,
            },
            default => $default,
        };
    }

    /**
     * @param bool|float|int|string|array<int|string, bool|float|int|string|null>|null $value
     */
    private static function stringValue(bool|float|int|string|array|null $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * 表名不含数据库前缀；空白或非法类型回退到默认值。
     *
     * @param bool|float|int|string|array<int|string, bool|float|int|string|null>|null $value
     */
    private static function tableName(bool|float|int|string|array|null $value, string $default): string
    {
        $table = trim(self::stringValue($value));

        return $table === '' ? $default : $table;
    }
}
