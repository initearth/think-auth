---
layout: home
description: ThinkPHP 8 的 RBAC 权限认证扩展，规则、角色、用户三层模型，支持控制器/方法、接口、按钮级权限、条件规则与 URL 参数校验。

hero:
  name: think-auth
  badge: PHP 8.4+ · ThinkPHP 8.1+
  text: 规则、角色、用户三层 RBAC 鉴权
  tagline: 显式注入、请求级上下文，适配常驻进程；中间件与缓存按需配置。
  actions:
    - theme: brand
      text: 快速开始
      link: /guide/quickstart
    - theme: alt
      text: 在 GitHub 查看
      link: https://github.com/initearth/think-auth
    - theme: alt
      text: 更新日志
      link: https://github.com/initearth/think-auth/blob/main/CHANGELOG.md

features:
  - title: 三层 RBAC 模型
    details: 规则、角色、用户关系扁平清晰；支持控制器/方法、接口与按钮级权限。
    link: /guide/model
  - title: 条件规则
    details: 用 {字段} 表达式按用户表字段限制规则生效范围，不执行 PHP 代码。
    link: /guide/conditions
  - title: URL 参数认证
    details: 规则名可携带 GET 参数，在节点匹配之外追加请求参数校验。
    link: /guide/url-params
  - title: 认证中间件
    details: 多应用白名单、可信登录态取 UID、自定义规则名与拒绝响应。
    link: /guide/middleware
  - title: 统一响应与错误码
    details: 内置 401/403 业务码，拒绝响应由 think-response 统一渲染。
    link: /guide/response-integration
  - title: 常驻进程友好
    details: Auth 服务无状态，AuthContext 按请求创建，缓存与数据源通过契约解耦。
    link: /guide/cache
  - title: 可替换实现
    details: RuleSource、AuthCache 与 ResponseFactory 可通过容器重绑。
    link: /api/service

install:
  title: 快速安装
  commands:
    - composer require initearth/think-auth
    - php think service:discover
    - php think vendor:publish
    - php think auth:install

status:
  - label: 稳定版本
    value: GitHub Releases
  - label: 运行环境
    value: PHP 8.4+
  - label: 框架支持
    value: ThinkPHP 8.1+
  - label: 开源协议
    value: Apache-2.0
---
