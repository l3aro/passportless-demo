import { computed, ref } from 'vue'
import { apiRequest, refreshSession } from '@/api/client'

const staff = ref(null)
const bootstrapped = ref(false)
let bootstrapPromise = null

const TEST_STAFF = [
  { email: 'staff@example.com', password: 'staff123', name: 'Staff Admin' },
]

async function bootstrap({ allowRefresh = false } = {}) {
  if (bootstrapPromise) {
    return bootstrapPromise
  }

  bootstrapPromise = (async () => {
    try {
      let result = await apiRequest('/auth/admin/me', {
        method: 'GET',
        skipRefresh: true,
        realm: 'staff',
      })

      if (allowRefresh && !result.ok) {
        const refreshed = await refreshSession('staff')
        if (refreshed.ok) {
          result = await apiRequest('/auth/admin/me', {
            method: 'GET',
            skipRefresh: true,
            realm: 'staff',
          })
        }
      }

      staff.value = result.ok ? result.data?.user ?? null : null
    } catch {
      staff.value = null
    } finally {
      bootstrapped.value = true
    }

    return staff.value
  })()

  return bootstrapPromise
}

export function useStaffAuth() {
  const isAuthenticated = computed(() => staff.value !== null)

  async function login(email, password) {
    const result = await apiRequest('/auth/admin/login', {
      method: 'POST',
      body: { email, password },
      csrf: false,
      skipRefresh: true,
      realm: 'staff',
    })

    if (!result.ok) {
      const message =
        result.data?.errors?.email?.[0] ||
        result.data?.message ||
        'Invalid email or password'
      return { ok: false, error: message }
    }

    staff.value = await fetchMe()
    return { ok: true, user: staff.value }
  }

  async function logout() {
    try {
      await apiRequest('/auth/admin/logout', { method: 'POST', realm: 'staff' })
    } catch {}
    staff.value = null
  }

  async function fetchMe() {
    const result = await apiRequest('/auth/admin/me', {
      method: 'GET',
      realm: 'staff',
    })
    staff.value = result.ok ? result.data?.user ?? null : null
    return staff.value
  }

  return {
    staff,
    user: staff,
    isAuthenticated,
    bootstrapped,
    bootstrap,
    login,
    logout,
    fetchMe,
    testUsers: TEST_STAFF,
  }
}
