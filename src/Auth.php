<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth;

use Countable;
use Generator;
use Initearth\ThinkAuth\auth\AuthContext;
use Initearth\ThinkAuth\auth\ConditionParser;
use Initearth\ThinkAuth\config\AuthConfig;
use Initearth\ThinkAuth\contract\AuthCache;
use Initearth\ThinkAuth\contract\RuleSource;
use Initearth\ThinkAuth\enum\AuthType;
use Initearth\ThinkAuth\enum\CheckMode;
use Initearth\ThinkAuth\enum\RuleRelation;
use Initearth\ThinkAuth\value\RoleSet;
use Initearth\ThinkAuth\value\RuleName;
use IteratorAggregate;
use think\Request;

/**
 * 无状态认证服务。
 *
 * 唯一依赖是构造函数注入的配置、数据源、缓存、解析器和当前请求；
 * 请求级缓存由显式传入的 AuthContext 持有，绝不写回本对象。
 */
final class Auth
{
    public function __construct(
        private readonly AuthConfig $config,
        private readonly RuleSource $source,
        private readonly AuthCache $cache,
        private readonly ConditionParser $parser,
        private readonly Request $request,
    ) {
    }

    /**
     * @param string|array<int, bool|float|int|string|null> $names
     */
    public function check(
        string|array $names,
        int $uid,
        ?AuthType $type = null,
        CheckMode $mode = CheckMode::Url,
        RuleRelation $relation = RuleRelation::Any,
        ?AuthContext $context = null,
    ): bool {
        if ($uid <= 0) {
            return false;
        }

        $type ??= $this->config->type;

        if (!$this->config->enabled || $this->config->isSuperAdmin($uid)) {
            return true;
        }

        $context ??= new AuthContext();
        $ruleNames = $this->normalizeNames($names);

        if ($ruleNames === []) {
            return false;
        }

        $authList = $this->rules($uid, $type, $context);

        if ($authList === []) {
            return false;
        }

        $checksRequest = $mode->checksRequest();
        /** @var array<int|string, AuthParamInput> $rawParams */
        $rawParams     = $checksRequest ? $this->request->get() : [];
        $requestParams = $checksRequest ? $this->parser->normalizeParams($rawParams) : [];
        $index         = $context->index(
            $this->cacheKey($uid, $type) . ':index',
            fn (): array => $this->buildIndex($authList)
        );

        $passed = [];

        foreach ($ruleNames as $candidate) {
            $rule = new RuleName($candidate);

            foreach ($index[$rule->node] ?? [] as $ruleParams) {
                // == 忽略参数键顺序；值按 PHP 松散比较语义处理
                if ($rule->params !== [] && $rule->params != $ruleParams) {
                    continue;
                }

                if ($ruleParams !== [] && $checksRequest && !$this->parser->matches($requestParams, $ruleParams)) {
                    continue;
                }

                $passed[] = $candidate;
                break;
            }
        }

        return match ($relation) {
            RuleRelation::Any => $passed !== [],
            RuleRelation::All => array_diff($ruleNames, $passed) === [],
        };
    }

    /**
     * @return list<string>
     */
    public function rules(
        int $uid,
        ?AuthType $type = null,
        ?AuthContext $context = null
    ): array {
        if ($uid <= 0) {
            return [];
        }

        $type ??= $this->config->type;
        $context ??= new AuthContext();
        $storeKey = $this->cacheKey($uid, $type);

        return $context->ruleList($storeKey, function () use ($uid, $context, $storeKey): array {
            if ($this->config->type->usesCache() && $this->cache->hasRuleList($storeKey)) {
                $cached = $this->cache->ruleList($storeKey);

                if ($cached !== null) {
                    return $cached;
                }
            }

            $roleIds = $context->roleIds($uid, fn (): array => $this->source->roleIds($uid));

            if ($roleIds === []) {
                $rules = [];
            } else {
                $user  = null;
                $rules = [];

                foreach ($this->source->activeRules($roleIds) as $rule) {
                    if ($rule['condition'] !== '') {
                        $user ??= $context->user(
                            $uid,
                            fn (): array => $this->source->userData(
                                $uid,
                                $this->config->userTable,
                                $this->config->userPrimaryKey
                            )
                        );

                        if (!$this->parser->evaluate($rule['condition'], $user)) {
                            continue;
                        }
                    }

                    $rules[] = $rule['name'];
                }

                $rules = array_values(array_unique($rules));
            }

            if ($this->config->type->usesCache()) {
                $this->cache->putRuleList($storeKey, $rules, $this->config->cacheTtl);
                $this->rememberCacheKey($uid, $storeKey);
            }

            return $rules;
        });
    }

    /**
     * @return list<array<string, bool|float|int|string|null>>
     */
    public function roleRecords(int $uid, ?AuthContext $context = null): array
    {
        if ($uid <= 0) {
            return [];
        }

        $context ??= new AuthContext();

        return $context->roleRecords($uid, function () use ($uid, $context): array {
            $roleIds = $context->roleIds($uid, fn (): array => $this->source->roleIds($uid));

            return $this->source->roleRecords($roleIds);
        });
    }

    /**
     * @return list<int>
     */
    public function roleIds(int $uid, ?AuthContext $context = null): array
    {
        if ($uid <= 0) {
            return [];
        }

        $context ??= new AuthContext();

        return $context->roleIds($uid, fn (): array => $this->source->roleIds($uid));
    }

    /**
     * @deprecated 使用 roleIds() 或 roleRecords()，下一主版本移除。
     *
     * @return list<array<string, bool|float|int|string|null>|bool|float|int|string|null>
     */
    #[\Deprecated(message: '改用 roleIds() 或 roleRecords()', since: '8.4')]
    public function roles(int $uid, string $field = '', ?AuthContext $context = null): array
    {
        $records = $this->roleRecords($uid, $context);

        if ($field === '') {
            return $records;
        }

        $values = [];

        foreach ($records as $record) {
            $values[] = $record[$field] ?? null;
        }

        return $values;
    }

    public function hasRole(int $uid, int|string $role, ?AuthContext $context = null): bool
    {
        return $this->hasAnyRole($uid, [$role], $context);
    }

    /**
     * @param array<int|string, bool|float|int|string|null>|RoleSet $roles
     */
    public function hasAnyRole(int $uid, array|RoleSet $roles, ?AuthContext $context = null): bool
    {
        $owned = $this->roleIdentities($uid, $context);

        foreach ($this->iterateRoles($roles instanceof RoleSet ? $roles : new RoleSet($roles)) as $role) {
            if ($this->matchesIdentity($role, $owned)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int|string, bool|float|int|string|null>|RoleSet $roles
     */
    public function hasAllRoles(int $uid, array|RoleSet $roles, ?AuthContext $context = null): bool
    {
        $set = $roles instanceof RoleSet ? $roles : new RoleSet($roles);

        if ($set->count() === 0) {
            return false;
        }

        $owned = $this->roleIdentities($uid, $context);

        foreach ($this->iterateRoles($set) as $role) {
            if (!$this->matchesIdentity($role, $owned)) {
                return false;
            }
        }

        return true;
    }

    public function clearCache(int $uid, ?AuthType $type = null, ?AuthContext $context = null): void
    {
        if ($uid <= 0) {
            return;
        }

        $indexKey = $this->cacheIndexKey($uid);

        if ($type !== null) {
            $storeKey = $this->cacheKey($uid, $type);
            $this->cache->forget($storeKey);

            $keys = array_values(array_filter(
                $this->cache->keyIndex($indexKey),
                static fn (string $key): bool => $key !== $storeKey
            ));

            if ($keys === []) {
                $this->cache->forget($indexKey);
            } else {
                $this->cache->putKeyIndex($indexKey, $keys);
            }
        } else {
            foreach ($this->cache->keyIndex($indexKey) as $key) {
                $this->cache->forget($key);
            }

            $this->cache->forget($indexKey);
        }

        ($context ?? new AuthContext())->forget($uid, $type?->value);
    }

    /**
     * 删除用户权限关联并同步清理缓存。
     */
    public function deleteUserData(int $uid): int
    {
        if ($uid <= 0) {
            return 0;
        }

        $deleted = $this->source->deleteUserRoles($uid);
        $this->clearCache($uid);

        return $deleted;
    }

    public function cacheKey(int $uid, AuthType $type): string
    {
        return $this->config->cacheKeyBase . '_auth_list_' . $uid . ':' . $type->value;
    }

    public function cacheIndexKey(int $uid): string
    {
        return $this->config->cacheKeyBase . '_auth_keys_' . $uid;
    }

    /**
     * @return array{ids: list<int>, titles: list<string>}
     */
    private function roleIdentities(int $uid, ?AuthContext $context): array
    {
        $ids    = [];
        $titles = [];

        foreach ($this->roleRecords($uid, $context) as $role) {
            if (isset($role['id'])) {
                $ids[] = (int) $role['id'];
            }

            if (isset($role['title'])) {
                $titles[] = (string) $role['title'];
            }
        }

        return ['ids' => $ids, 'titles' => $titles];
    }

    /**
     * 整数只匹配角色 ID，字符串只匹配角色标题；两者均使用严格比较。
     *
     * @param array{ids: list<int>, titles: list<string>} $owned
     */
    private function matchesIdentity(int|string $role, array $owned): bool
    {
        return is_int($role)
            ? in_array($role, $owned['ids'], true)
            : in_array($role, $owned['titles'], true);
    }

    /**
     * 交集类型约束：角色来源既必须可计数，也必须可遍历。
     *
     * @param Countable&IteratorAggregate<int, int|string> $roles
     *
     * @return Generator<int, int|string>
     */
    private function iterateRoles(Countable&IteratorAggregate $roles): Generator
    {
        foreach ($roles as $role) {
            yield $role;
        }
    }

    /**
     * @param list<string> $authList
     *
     * @return array<string, list<array<string, AuthParam>>>
     */
    private function buildIndex(array $authList): array
    {
        $index = [];

        foreach ($authList as $auth) {
            $rule = new RuleName($auth);
            $index[$rule->node][] = $rule->params;
        }

        return $index;
    }

    /**
     * @param string|array<int, bool|float|int|string|null> $names
     *
     * @return list<string>
     */
    private function normalizeNames(string|array $names): array
    {
        $items = is_string($names) ? explode(',', $names) : $names;
        $result = [];

        foreach ($items as $item) {
            $name = strtolower(trim((string) $item));

            if ($name !== '') {
                $result[] = $name;
            }
        }

        return $result;
    }

    private function rememberCacheKey(int $uid, string $key): void
    {
        $indexKey = $this->cacheIndexKey($uid);
        $keys     = $this->cache->keyIndex($indexKey);

        if (!in_array($key, $keys, true)) {
            $keys[] = $key;
            $this->cache->putKeyIndex($indexKey, $keys);
        }
    }
}
