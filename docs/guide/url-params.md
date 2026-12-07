---
description: 在规则名中携带 GET 参数，使用 CheckMode::Url 追加请求参数校验。
---

# URL 参数认证

规则名带查询参数时，`CheckMode::Url`（默认）会校验当前请求的 GET 参数：

```text
user/index?type=admin
```

只有请求同时包含 `type = admin` 时通过：

```php
// GET /user/index?type=admin → 通过
// GET /user/index?type=guest → 不通过
// GET /user/index            → 不通过
$auth->check('user/index?type=admin', $uid);
```

## 匹配规则

- 只有 GET 参数参与校验，POST 与路由参数不参与。
- 规则名、参数名和字符串参数值统一按小写比较。
- 规则要求的参数是请求参数的子集：请求可以携带额外参数。
- 多个参数的键值必须完全一致，参数顺序不影响匹配。
- 规则名中的参数与请求参数都支持一层子数组，数组键名与字符串值同样按小写归一化。

```text
# auth_rule.name
order/list?status=paid&channel=web

# GET /order/list?channel=web&status=paid&page=2 → 通过
# GET /order/list?status=paid                    → 不通过（缺少 channel）
```

## CheckMode::Node

`CheckMode::Node` 只校验规则节点，不读取当前请求参数：

```php
use Initearth\ThinkAuth\enum\CheckMode;

$auth->check('user/index?type=admin', $uid, mode: CheckMode::Node);
```

此时规则名中自带的参数仍作为规则标识的一部分参与匹配，但不会与当前请求 GET 参数比较。

## 实现说明

规则名由 `Initearth\ThinkAuth\value\RuleName` 拆成节点与参数两部分，请求参数由 `ConditionParser::normalizeParams()` 归一化，`matches()` 完成参数覆盖检查。详见 [枚举、类型与契约](../api/types.md)。
