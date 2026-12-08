---
description: think-auth 的枚举、值对象、配置类型、上下文与契约接口签名。
---

# 枚举、类型与契约

## 枚举

所有公开枚举均使用 `Initearth\ThinkEnums\support\EnumEnhance` 并实现 `EnhancedEnum`，可获得 `label()`、`options()`、`fromValue()`、`resolve()` 等能力。内置文案按 case 名索引，可由 `enums` 语言包覆盖。

### AuthErrorCode

`Initearth\ThinkAuth\enum\AuthErrorCode: int` 实现 `ResponseCode`、`EnhancedEnum` 与 `DescribedEnum`。

| 成员 | 值 | HTTP | 说明 |
| --- | --- | --- | --- |
| `Unauthorized` | `401000` | 401 | 未登录或登录已过期 |
| `Forbidden` | `403000` | 403 | 没有访问权限 |
| `RuleDenied` | `403001` | 403 | 规则未授权 |
| `RoleDenied` | `403002` | 403 | 角色未授权 |
| `ConfigInvalid` | `500100` | 500 | 认证配置无效 |
| `StorageFailure` | `500101` | 500 | 权限数据读取失败 |

```php
code(): int
httpStatus(): int
status(): Initearth\ThinkResponse\enums\ResponseStatus
isSuccess(): bool
responseDescription(EnumLabeler $labels, string $locale = 'enums'): ?string
defaultMessages(string $group = 'enums'): array
```

### ResponseCode

`Initearth\ThinkAuth\contract\ResponseCode` 是认证业务码契约，要求 `code()`、`httpStatus()`、`status()`、`isSuccess()`。

### AuthType

`Initearth\ThinkAuth\enum\AuthType: int`

| 成员 | 值 | 说明 |
| --- | --- | --- |
| `Realtime` | `1` | 实时查询数据库 |
| `Cached` | `2` | 首次查询后写入共享缓存 |

```php
fromConfig(bool|float|int|string|array|null $value): self
usesCache(): bool
```

### CheckMode

`Initearth\ThinkAuth\enum\CheckMode: string`

| 成员 | 值 | 说明 |
| --- | --- | --- |
| `Url` | `url` | 校验规则名与 GET 参数 |
| `Node` | `node` | 只校验规则名 |

```php
fromConfig(string $value): self
checksRequest(): bool
```

### RuleRelation

`Initearth\ThinkAuth\enum\RuleRelation: string`

| 成员 | 值 | 说明 |
| --- | --- | --- |
| `Any` | `or` | 满足任一规则 |
| `All` | `and` | 满足全部规则 |

```php
fromConfig(string $value): self
```

### AppDecision

`Initearth\ThinkAuth\enum\AppDecision: string`

| 成员 | 值 | 说明 |
| --- | --- | --- |
| `Authorize` | `auth` | 执行鉴权 |
| `Skip` | `skip` | 跳过鉴权 |
| `Deny` | `deny` | 直接拒绝 |

## 值对象

### RuleName

`Initearth\ThinkAuth\value\RuleName` 是不可变的规则名，实现 `Stringable` 与 `JsonSerializable`。

```php
__construct(string $rule)
public string $node { get; }     // 规则节点，小写
public array $params { get; }    // 参数数组，键与字符串值小写
public string $value { get; }    // 节点 + '?' + http_build_query(params)
__toString(): string
jsonSerialize(): string
```

### RoleSet

`Initearth\ThinkAuth\value\RoleSet` 实现 `Countable`、`IteratorAggregate` 与 `JsonSerializable`，只保留 `int` 与 `string` 角色标识。

```php
__construct(array $roles = [])
count(): int
getIterator(): Traversable
jsonSerialize(): array
all(): array
```

## 请求上下文

### AuthContext

`Initearth\ThinkAuth\auth\AuthContext` 保存单次请求内的查询结果，不可跨请求共享。

```php
ruleList(string $key, Closure $factory): array
index(string $key, Closure $factory): array
roleIds(int $uid, Closure $factory): array
roleRecords(int $uid, Closure $factory): array
user(int $uid, Closure $factory): array
forget(int $uid, ?int $type): void
```

`$factory` 只在对应键不存在时执行。容器绑定为工厂，每次解析返回新实例。

## 配置类型

### AuthConfig

`Initearth\ThinkAuth\config\AuthConfig` 对外只读，构造时完成类型归一化。

```php
public bool $enabled;
public AuthType $type;
public string $userTable;
public string $userPrimaryKey;
public array $superAdmins;       // list<int>
public int $cacheTtl;
public string $cachePrefix;      // 去除首尾空白与尾部下划线
public string $cacheKeyBase;     // 纯计算属性，等同 cachePrefix

isSuperAdmin(int $uid): bool
```

### MiddlewareConfig

`Initearth\ThinkAuth\config\MiddlewareConfig` 在构造时收敛闭包与标量类型。

```php
public array $apps;              // list<string>，小写
public array $allow;             // list<string>，小写
public bool $failClosed;
public Closure|string $userIdSource;
public ?Closure $ruleResolver;
public ?Closure $denyResolver;

decisionFor(string $appName): AppDecision
isAllowed(string $rule): bool
```

## ConditionParser

`Initearth\ThinkAuth\auth\ConditionParser` 是纯函数式解析器，不持有请求、缓存或数据库状态。

```php
normalizeParams(array $data): array
matches(array $request, array $param): bool
evaluate(string $condition, array $user): bool
compare(bool|float|int|string|null $left, string $operator, bool|float|int|string|null $right): bool
equals(bool|float|int|string|null $left, bool|float|int|string|null $right): bool
parseValue(string $value): bool|float|int|string|null
```

- `normalizeParams()` 把键名与一层子数组的键名、字符串值转为小写。
- `matches()` 要求规则参数全部出现在请求参数中，且值一致。
- `evaluate()` 解析 `{字段}` 条件；无法识别的表达式返回 `false`。
- 条件语法见 [条件规则](../guide/conditions.md)。

## 契约

### AuthCache

`Initearth\ThinkAuth\contract\AuthCache`

```php
ruleList(string $key): ?array              // list<string>|null，null 表示未命中
hasRuleList(string $key): bool
putRuleList(string $key, array $rules, int $ttl): void
keyIndex(string $key): array               // list<string>
putKeyIndex(string $key, array $keys): void
forget(string $key): void
value(string $key): bool|float|int|string|null
```

默认实现为 `Initearth\ThinkAuth\adapter\think\Cache`。

### RuleSource

`Initearth\ThinkAuth\contract\RuleSource`

```php
roleIds(int $uid): array                   // list<int>
roleRecords(array $roleIds): array         // list<array<string, 标量|null>>
activeRules(array $roleIds): array         // list<array{name: string, condition: string}>
userData(int $uid, string $table, string $primaryKey): array
deleteUserRoles(int $uid): int
```

默认实现为 `Initearth\ThinkAuth\auth\RuleRepository`。

### ResponseFactory

`Initearth\ThinkAuth\contract\ResponseFactory`

```php
create(Closure $factory, \think\Request $request): \think\Response
forbidden(string $message): \think\Response
```

默认实现为 `Initearth\ThinkAuth\adapter\think\Response`。替换方式见 [服务与中间件](./service.md#替换实现)。
