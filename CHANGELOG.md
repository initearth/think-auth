# Changelog

本项目所有显著变更均记录于此。格式参考 [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)，版本号遵循 [Semantic Versioning](https://semver.org/spec/v2.0.0.html)。

## [2.0.0] - 2026-12-08

### Added

- 新增 `AuthErrorCode` 认证业务码枚举（401/403/500 段）与 `ResponseCode` 契约，接入 `think-response` / `think-enums` 的状态、文案与多语言能力。
- 新增 `AuthErrorCode` 与四个核心枚举的内置文案，可通过 `enums` 语言包覆盖。
- 新增包内默认用户表 `auth_user`，由 `auth:install` 一并创建，包含 `mobile`、`email` 及条件规则示例字段。
- 新增 JWT 集成指南，说明如何以 `think-jwt` 提供登录态、由 `think-auth` 完成 RBAC 鉴权。

### Changed

- **破坏性**：`think-response ^9.0`、`think-enums ^2.0`、`ext-json`、`ext-mbstring` 成为硬依赖，默认拒绝响应改为 `403000` 统一业务响应。
- **破坏性**：`AuthType`、`CheckMode`、`RuleRelation`、`AppDecision` 均使用 `EnumEnhance` 并实现 `EnhancedEnum`。
- **破坏性**：`auth_user` 默认值从 `member` 改为 `auth_user`，`auth:install` 现在会创建默认用户表；已有用户系统需显式配置 `auth_user` / `auth_user_pk`。
- **破坏性**：`middleware.user_id` 默认改为 `null`，必须显式配置可信登录态闭包或命名空间缓存键。
- **破坏性**：布尔配置字符串统一解析，`false`、`off`、`no`、`0` 现在可以正确关闭 `auth_on` 与 `fail_closed`。
- **破坏性**：`hasRole()` / `hasAnyRole()` / `hasAllRoles()` 按 ID 与标题严格分流，数字标题不再与角色 ID 互相命中。
- **破坏性**：`Auth` 公开方法对非正数 UID 直接拒绝，与中间件守护保持一致。
- CI 在推送 `v*` tag 时同步执行 QA，QA 统一走 `composer qa`，并改用 `composer validate --strict` 与 `composer update`。
- PHPStan level 9 覆盖 `src` 与 `tests`，测试启用随机顺序与更严格的状态检查。
- Composer 发布包排除文档站、npm 文件与静态分析配置。
- 库包不再跟踪 `composer.lock`。

### Removed

- 移除可选的 `adapter\thinkresponse\ResponseFactory` 桥接与对应 PHPStan 例外，不再需要宿主按需绑定。
- 移除未在核心流程中生效的 `AuthContext` 容器绑定。

### Fixed

- 修正 `auth_type = 2` 时 `check()` / `rules()` 默认使用 `Realtime` 缓存分组，导致按文档调用 `clearCache($uid, AuthType::Cached)` 清不掉实际缓存的问题。
- 修正 `AuthContext::forget()` 使用错误前缀，导致同一请求内 `clearCache()` 后仍命中旧规则与索引的问题。
- 修正 `ConditionParser::matches()` 将嵌套数组参数压平为空串，导致嵌套 GET 参数约束被绕过的问题。
- 修正共享缓存命中判断未使用 `hasRuleList()`，导致自定义缓存实现无法区分未命中与空规则列表的问题。
- 统一集成测试目录为 `tests/integration`，并将单体集成用例拆分为独立 fixture 的主题测试。
- 过滤 `auth_super_admins` 中的非法与非正值，避免 UID `0` 被意外授予超级管理员权限。

## [1.3.0] - 2026-12-08

### Added

- 新增 VitePress 文档站与 `docs` 工作流，推送 `v*` tag 时发布到 `gh-pages`。

[Unreleased]: https://github.com/initearth/think-auth/compare/v2.0.0...HEAD
[2.0.0]: https://github.com/initearth/think-auth/releases/tag/v2.0.0
[1.3.0]: https://github.com/initearth/think-auth/releases/tag/v1.3.0
