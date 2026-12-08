// ══════════════════════════════════════════════════════════
// 仓库 / 包信息
// ══════════════════════════════════════════════════════════
const OWNER = 'initearth'
const REPO = 'think-auth'
const PKG_TITLE = 'think-auth'
const PKG_DESC = 'ThinkPHP 8 的 RBAC 权限认证扩展'

// 项目页默认 base 为 /<repo>/；自定义域名或本地根路径可设置 VITEPRESS_BASE=/。
const rawBase = process.env.VITEPRESS_BASE || `/${REPO}/`
const base = rawBase.endsWith('/') ? rawBase : `${rawBase}/`
const rawSiteUrl = process.env.VITEPRESS_SITE_URL || `https://${OWNER}.github.io/${REPO}/`
const siteUrl = rawSiteUrl.endsWith('/') ? rawSiteUrl : `${rawSiteUrl}/`
const repoUrl = `https://github.com/${OWNER}/${REPO}`

export default {
  base,
  lang: 'zh-CN',
  title: PKG_TITLE,
  description: PKG_DESC,
  cleanUrls: true,
  lastUpdated: false,
  ignoreDeadLinks: false,
  srcExclude: ['README.md'],

  head: [
    ['link', { rel: 'icon', type: 'image/svg+xml', href: `${base}favicon.svg` }],
    ['meta', { name: 'theme-color', content: '#ffffff' }],
    ['meta', { property: 'og:type', content: 'website' }],
    ['meta', { name: 'twitter:card', content: 'summary' }],
  ],

  transformHead({ page, title, description }) {
    const normalized = String(page ?? '')
      .replace(/\\/g, '/')
      .replace(/\.md$/, '')
      .replace(/\/index$/, '/')
    const path = normalized === 'index' ? '' : normalized.replace(/^\//, '')
    const pageUrl = `${siteUrl}${path}`
    return [
      ['link', { rel: 'canonical', href: pageUrl }],
      ['meta', { property: 'og:url', content: pageUrl }],
      ['meta', { property: 'og:title', content: title }],
      ['meta', { property: 'og:description', content: description }],
    ]
  },

  themeConfig: {
    nav: [
      { text: '指南', link: '/guide/' },
      { text: 'API', link: '/api/' },
      { text: 'FAQ', link: '/guide/faq' },
      { text: 'GitHub', link: repoUrl },
    ],

    outline: [2, 3],

    search: {
      provider: 'local',
    },

    socialLinks: [
      { icon: 'github', link: repoUrl },
    ],

    sidebar: [
      {
        text: '开始使用',
        collapsed: false,
        items: [
          { text: '简介', link: '/guide/' },
          { text: '环境要求', link: '/guide/requirements' },
          { text: '安装', link: '/guide/installation' },
          { text: '快速开始', link: '/guide/quickstart' },
        ],
      },
      {
        text: '核心能力',
        collapsed: false,
        items: [
          { text: '权限模型与数据表', link: '/guide/model' },
          { text: '权限判断', link: '/guide/check' },
          { text: '认证中间件', link: '/guide/middleware' },
          { text: '条件规则', link: '/guide/conditions' },
          { text: 'URL 参数认证', link: '/guide/url-params' },
          { text: '缓存', link: '/guide/cache' },
          { text: '配置参考', link: '/guide/configuration' },
          { text: '统一响应与错误码', link: '/guide/response-integration' },
        ],
      },
      {
        text: 'API',
        collapsed: false,
        items: [
          { text: '总览', link: '/api/' },
          { text: 'Auth', link: '/api/auth' },
          { text: '服务与中间件', link: '/api/service' },
          { text: '枚举、类型与契约', link: '/api/types' },
        ],
      },
      {
        text: '帮助与资源',
        collapsed: false,
        items: [
          { text: '常见问题', link: '/guide/faq' },
        ],
      },
      {
        text: '项目信息',
        collapsed: false,
        items: [
          { text: '关于我们', link: '/about' },
        ],
      },
    ],

    footer: {
      message: '基于 ThinkPHP 8 的 RBAC 权限认证扩展包',
      copyright: 'Copyright © initearth',
    },
  },
}
