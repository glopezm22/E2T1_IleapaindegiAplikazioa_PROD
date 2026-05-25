import { vi } from 'vitest'

// Mock de vue-i18n para evitar errores en tests
vi.mock('vue-i18n', () => ({
  useI18n: () => ({
    t: (key) => key,
    locale: { value: 'es' }
  }),
  createI18n: () => ({
    install: () => {}
  })
}))

// Mock de vue-router
vi.mock('vue-router', () => ({
  useRoute: () => ({ path: '/', name: 'test' }),
  useRouter: () => ({ push: vi.fn() }),
  createRouter: () => ({ install: () => {} }),
  createWebHistory: () => ({})
}))
