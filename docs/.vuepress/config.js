import { viteBundler } from '@vuepress/bundler-vite'
import { defaultTheme } from '@vuepress/theme-default'
import { defineUserConfig } from 'vuepress'
import { searchPlugin } from '@vuepress/plugin-search'
import { shikiPlugin } from '@vuepress/plugin-shiki'

const isProd = process.env.NODE_ENV === 'production'

export default defineUserConfig({
  bundler: viteBundler({
    viteOptions: {
      ssr: {
        noExternal: true,
      },
    },
  }),
  theme: defaultTheme({
    nav: [
      { text: 'Guide', link: '/' },
      { text: 'Usage', link: '/usage.html' },
      { text: 'Reference', link: '/reference.html' },
      { text: 'Author', link: 'https://jakobosterberger.com' },
      { text: 'Blog', link: 'https://jakobosterberger.com/posts' }
    ],

    repo: 'jk-oster/pa11y-php',
    docsBranch: 'gh-pages',
    docsDir: './docs',
    editLink: true,
    editLinkText: 'Edit this page on GitHub',
    sidebarDepth: 2,
    sidebar: [
      { text: 'Getting Started', link: '/' },
      { text: 'Usage', link: '/usage.html' },
      { text: 'API Reference', link: '/reference.html' },
    ],
    home: '/',
    colorMode: 'auto',
  }),

  lang: 'en-US',
  title: 'Pa11y-PHP',
  description: 'A PHP wrapper for Pa11y. Easily generate accessibility reports for any page with PHP.',
  base: '/pa11y-php/',

  plugins: [
    searchPlugin(),

    // only enable shiki plugin in production mode
    isProd
      ? shikiPlugin({
          langs: ['bash', 'diff', 'json', 'md', 'ts', 'vue', 'php'],
          theme: 'dark-plus',
        })
      : [],
  ],

  // the pinned theme reads the page type from `type`; keep the home layout
  extendsPage(page) {
    const { frontmatter, path } = page

    if (path === '/' && frontmatter.home === true) {
      frontmatter.type = 'home'
    }
  },
});
