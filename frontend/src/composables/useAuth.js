import { computed, ref } from 'vue'

const STORAGE_KEY = 'passportless-test-auth'

const TEST_USERS = [
  { id: 1, email: 'demo@example.com', password: 'password', name: 'Demo User' },
  { id: 2, email: 'admin@example.com', password: 'admin123', name: 'Admin User' },
]

function loadStoredUser() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY)
    if (!raw) return null
    return JSON.parse(raw)
  } catch {
    return null
  }
}

const user = ref(loadStoredUser())

export function useAuth() {
  const isAuthenticated = computed(() => user.value !== null)

  function login(email, password) {
    const found = TEST_USERS.find(
      (u) => u.email === email && u.password === password,
    )
    if (!found) {
      return { ok: false, error: 'Invalid email or password' }
    }
    const session = { id: found.id, email: found.email, name: found.name }
    user.value = session
    localStorage.setItem(STORAGE_KEY, JSON.stringify(session))
    return { ok: true, user: session }
  }

  function logout() {
    user.value = null
    localStorage.removeItem(STORAGE_KEY)
  }

  return {
    user,
    isAuthenticated,
    login,
    logout,
    testUsers: TEST_USERS.map(({ email, password, name }) => ({
      email,
      password,
      name,
    })),
  }
}
