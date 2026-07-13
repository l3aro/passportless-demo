import { computed, ref } from 'vue'
import { apiRequest, refreshSession } from '@/api/client'

const user = ref(null)
const bootstrapped = ref(false)
let bootstrapPromise = null

const TEST_USERS = [
  { email: 'demo@example.com', password: 'password', name: 'Demo User' },
  { email: 'admin@example.com', password: 'admin123', name: 'Admin User' },
]

async function bootstrap({ allowRefresh = false } = {}) {
  if (bootstrapPromise) {
    return bootstrapPromise
  }

  bootstrapPromise = (async () => {
    try {
      let result = await apiRequest('/auth/me', {
        method: 'GET',
        skipRefresh: true,
        realm: 'user',
      })

      if (allowRefresh && !result.ok) {
        const refreshed = await refreshSession('user')
        if (refreshed.ok) {
          result = await apiRequest('/auth/me', {
            method: 'GET',
            skipRefresh: true,
            realm: 'user',
          })
        }
      }

      user.value = result.ok ? result.data?.user ?? null : null
    } catch {
      user.value = null
    } finally {
      bootstrapped.value = true
    }

    return user.value
  })()

  return bootstrapPromise
}

export function useAuth() {
  const isAuthenticated = computed(() => user.value !== null)

  async function login(email, password) {
    const result = await apiRequest('/auth/login', {
      method: 'POST',
      body: { email, password },
      csrf: false,
      skipRefresh: true,
      realm: 'user',
    })

    if (!result.ok) {
      const message =
        result.data?.errors?.email?.[0] ||
        result.data?.message ||
        'Invalid email or password'
      return { ok: false, error: message }
    }

    user.value = await fetchMe()
    return { ok: true, user: user.value }
  }

  async function logout() {
    try {
      await apiRequest('/auth/logout', { method: 'POST', realm: 'user' })
    } catch {}
    user.value = null
  }

  async function fetchMe() {
    const result = await apiRequest('/auth/me', { method: 'GET', realm: 'user' })
    user.value = result.ok ? result.data?.user ?? null : null
    return user.value
  }

  return {
    user,
    isAuthenticated,
    bootstrapped,
    bootstrap,
    login,
    logout,
    fetchMe,
    testUsers: TEST_USERS,
  }
}
