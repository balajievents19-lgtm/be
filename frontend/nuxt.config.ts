// Local Laravel origin for `nuxt dev` proxies only (never baked into production client JS).
const nodeEnv = (globalThis as { process?: { env?: Record<string, string | undefined> } }).process?.env
const laravelDevOrigin = (nodeEnv?.NUXT_DEV_LARAVEL_ORIGIN || 'http://127.0.0.1:8000').replace(/\/$/, '')

const laravelDevProxy = {
  '/storage': { target: laravelDevOrigin, changeOrigin: true },
  '/protected-media': { target: laravelDevOrigin, changeOrigin: true },
  '/api': { target: laravelDevOrigin, changeOrigin: true },
  '/sanctum': { target: laravelDevOrigin, changeOrigin: true }
}

// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  modules: [
    '@nuxt/eslint',
    '@nuxt/ui'
  ],

  // Bootstrap master is light-only — prevent Nuxt UI dark mode (slate-900) from restyling sections
  ui: {
    colorMode: false
  },

  // Devtools are stripped from production builds by Nuxt.
  devtools: {
    enabled: true
  },

  app: {
    head: {
      htmlAttrs: {
        lang: 'en'
      },
      charset: 'utf-8',
      viewport: 'width=device-width, initial-scale=1',
      meta: [
        {
          name: 'description',
          content: 'Balaji Royal Events provides wedding planning, tent house, catering, décor, photography, DJ and entertainment services in Jhunjhunu, Mandawa, and across Rajasthan.'
        }
      ]
    }
  },

  css: ['~/assets/css/main.css'],

  // Same-origin /storage, /protected-media, /api, and /sanctum during `nuxt dev`.
  vite: {
    server: {
      proxy: laravelDevProxy
    }
  },

  nitro: {
    compressPublicAssets: {
      gzip: true,
      brotli: true
    },
    devProxy: laravelDevProxy
  },

  runtimeConfig: {
    // Server-only: Nuxt SSR → Laravel trusted read header (NUXT_SSR_INTERNAL_SECRET).
    // Must match backend SSR_INTERNAL_SECRET. Never put this under `public`.
    ssrInternalSecret: '',
    // Server-only Laravel origin for SSR (NUXT_API_INTERNAL_BASE).
    // Production: http://127.0.0.1:8000/api — never expose this to the browser.
    apiInternalBase: '',
    public: {
      // Browser API prefix. Production always resolves to same-origin /api
      // (Nginx → Laravel). Local .env.example uses /api via the Nuxt dev proxy.
      // Do not bake 127.0.0.1 into a production client bundle.
      apiBase: ''
    }
  },

  // Homepage is CMS-driven via GET /api/home — always SSR so a down API
  // cannot bake "temporarily unavailable" / empty sections into static HTML.
  routeRules: {
    '/': { prerender: false },
    '/services/corporate-events': { redirect: { to: '/services', statusCode: 301 } },
    '/services/birthday-celebration': { redirect: { to: '/services', statusCode: 301 } },
    '/services/birthday': { redirect: { to: '/services', statusCode: 301 } },
    // Production Nginx sends unknown paths to Nuxt. Proxy display images to Laravel.
    '/protected-media/**': { proxy: 'http://127.0.0.1:8000/protected-media/**' },
    '/up': { proxy: 'http://127.0.0.1:8000/up' },
    '/**': {
      headers: {
        'X-Content-Type-Options': 'nosniff',
        'X-Frame-Options': 'SAMEORIGIN',
        'Referrer-Policy': 'strict-origin-when-cross-origin',
        'Permissions-Policy': 'camera=(), microphone=(), geolocation=(self)',
        'Strict-Transport-Security': 'max-age=31536000; includeSubDomains',
        'Content-Security-Policy-Report-Only': "default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'; object-src 'none'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://www.googletagmanager.com https://www.google-analytics.com https://maps.googleapis.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' data: https://fonts.gstatic.com; img-src 'self' data: blob: https://i.ytimg.com https://*.googleusercontent.com https://maps.gstatic.com https://maps.googleapis.com; connect-src 'self' https://www.google-analytics.com https://www.googletagmanager.com https://maps.googleapis.com https://places.googleapis.com; frame-src 'self' https://www.google.com https://maps.google.com https://www.youtube.com https://www.youtube-nocookie.com; media-src 'self' https://www.youtube.com https://www.youtube-nocookie.com"
      }
    }
  },

  compatibilityDate: '2026-06-30',

  eslint: {
    config: {
      stylistic: {
        commaDangle: 'never',
        braceStyle: '1tbs'
      }
    }
  }
})
