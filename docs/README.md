# 文档站

本目录是 `think-auth` 的 VitePress 文档源，发布到 GitHub Pages 站点根目录：`https://initearth.github.io/think-auth/`。

## 本地开发

在仓库根目录运行：

```bash
npm install
npm run docs:dev      # http://localhost:5173/think-auth/
npm run docs:build    # 产物在 docs/.vitepress/dist
npm run docs:preview
```

`base` 默认为 `/think-auth/`。如需在本地用根路径预览，可覆盖：

```bash
VITEPRESS_BASE=/ npm run docs:dev
```

本文件通过 `config.js` 的 `srcExclude` 配置保留在仓库中，但不会发布为站点页面。

## 发布流程

`.github/workflows/docs.yml` 在以下情况触发：

- 推送 `v*` tag：构建后把产物提交到 `gh-pages` 分支根目录
- 推送 `main`、PR 与手动运行：只构建校验，不发布

发布使用 `peaceiris/actions-gh-pages`，配置 `publish_branch: gh-pages`、`publish_dir: docs/.vitepress/dist`、`keep_files: false`。GitHub Pages 设置为 **Deploy from a branch**，分支 `gh-pages`、目录 `/ (root)`。

## 内容结构

```text
docs/
├── .vitepress/
│   └── config.js       站点标题、导航与侧边栏
├── index.md            首页数据与 frontmatter
├── about.md            项目信息
├── guide/              使用指南
└── api/                API 参考
```

新增页面后，记得同步更新 `config.js` 的 `sidebar`。
