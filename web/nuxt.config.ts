// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  // Obligatorio (CLAUDE.md): evita CSS inline para preservar meta og:* en WhatsApp
  features: { inlineStyles: false },

  compatibilityDate: '2025-07-15',
  devtools: { enabled: true },
  telemetry: false,

  modules: ['@nuxtjs/tailwindcss', '@nuxt/fonts', '@nuxt/icon'],

  icon: { mode: 'svg' },

  components: [
    { path: '~/components/ui', pathPrefix: false },
    { path: '~/components/club', pathPrefix: false },
    { path: '~/components/panel', pathPrefix: false },
    { path: '~/components/admin', pathPrefix: false },
  ],

  css: ['~/assets/css/main.css'],

  app: {
    head: {
      title: 'ClubPro — Sistema Integral para Clubes Deportivos',
      htmlAttrs: { lang: 'es' },
      meta: [
        { name: 'viewport', content: 'width=device-width, initial-scale=1' },
        { name: 'theme-color', content: '#0f172a' },
      ],
    },
  },

  fonts: {
    families: [
      { name: 'Inter', provider: 'google', weights: [400, 500, 600, 700, 800] },
      { name: 'Plus Jakarta Sans', provider: 'google', weights: [500, 600, 700, 800] },
    ],
  },

  devServer: {
    host: '0.0.0.0',
    port: 4004,
  },

  runtimeConfig: {
    apiBaseServer: process.env.NUXT_API_BASE_SERVER || '',
    public: {
      apiBase: process.env.NUXT_PUBLIC_API_BASE || 'http://localhost:8004',
      platformHosts: process.env.NUXT_PUBLIC_PLATFORM_HOSTS || 'localhost:4004,127.0.0.1:4004',
      platformUrl: process.env.NUXT_PUBLIC_PLATFORM_URL || 'http://localhost:4004',
      baseDomain: process.env.NUXT_PUBLIC_BASE_DOMAIN || 'localhost',
    },
  },

  routeRules: {
    '/panel/**': { ssr: false },
    '/admin/**': { ssr: false },
  },
})
