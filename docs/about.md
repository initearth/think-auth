---
description: think-auth 的项目定位、设计原则与文档资源。
---

# 关于我们

`think-auth` 是面向 ThinkPHP 8 的第三方 Composer 扩展包，由 initearth 维护。

## 项目定位

- 为 ThinkPHP 项目提供规则、角色、用户三层 RBAC 鉴权
- 支持控制器/方法、接口、按钮级权限，以及条件规则与 URL 参数校验
- 通过依赖注入与请求级上下文适配常驻进程
- 对齐 top-think 官方仓库的工程范式

## 设计原则

1. **显式依赖** —— 核心服务通过构造函数声明全部依赖，不依赖全局助手。
2. **请求级状态隔离** —— `AuthContext` 由调用方创建，不写入容器单例。
3. **安全取 UID** —— 中间件不信任请求参数中的用户 ID。
4. **契约稳定** —— 数据源、缓存与响应策略通过接口解耦，可由宿主替换。
5. **依赖克制** —— 只声明运行必需的 PHP 与框架版本。

## 相关资源

- [GitHub 仓库](https://github.com/initearth/think-auth)
- [ThinkPHP 官方文档](https://doc.thinkphp.cn/)
- [Apache-2.0 许可证](https://github.com/initearth/think-auth/blob/main/LICENSE)
