# Changelog

本项目所有显著变更均记录于此。格式参考 [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)，版本号遵循 [Semantic Versioning](https://semver.org/spec/v2.0.0.html)。

## [Unreleased]

### Added

- 新增可选的 `Initearth\ThinkAuth\adapter\thinkresponse\ResponseFactory`，宿主可在已安装 `think-response` 时把认证拒绝响应接入统一业务码与枚举文案；`think-auth` 本身不新增运行时依赖。

### Fixed

- 修正 `auth_type = 2` 时 `check()` / `rules()` 默认使用 `Realtime` 缓存分组，导致按文档调用 `clearCache($uid, AuthType::Cached)` 清不掉实际缓存的问题。
- 修正 `AuthContext::forget()` 使用错误前缀，导致同一请求内 `clearCache()` 后仍命中旧规则与索引的问题。
- 修正 `ConditionParser::matches()` 将嵌套数组参数压平为空串，导致嵌套 GET 参数约束被绕过的问题。
- 统一集成测试目录为 `tests/integration`，避免大小写敏感文件系统上 CI 收集不到测试。
- 过滤 `auth_super_admins` 中的非法与非正值，避免 UID `0` 被意外授予超级管理员权限。

### Changed

- CI 在推送 `v*` tag 时同步执行 QA，并改用 `composer validate --strict` 与 `composer update`。
- Composer 发布包排除文档站、npm 文件与静态分析配置。
- 库包不再跟踪 `composer.lock`。

## [1.3.0] - 2026-12-08

### Added

- 新增 VitePress 文档站与 `docs` 工作流，推送 `v*` tag 时发布到 `gh-pages`。

[Unreleased]: https://github.com/initearth/think-auth/compare/v1.3.0...HEAD
[1.3.0]: https://github.com/initearth/think-auth/releases/tag/v1.3.0
