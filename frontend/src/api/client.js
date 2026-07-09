const API_BASE = import.meta.env.VITE_API_URL || '/api'
const CSRF_COOKIE = 'passportless_csrf_token'

function readCookie(name) {
  const match = document.cookie.match(
    new RegExp('(?:^|; )' + name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([^;]*)'),
  )
  return match ? decodeURIComponent(match[1]) : null
}

function buildHeaders(extra = {}, { csrf = false } = {}) {
  const headers = {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    ...extra,
  }

  if (csrf) {
    const token = readCookie(CSRF_COOKIE)
    if (token) {
      headers['X-CSRF-TOKEN'] = token
    }
  }

  return headers
}

async function parseJson(response) {
  const text = await response.text()
  if (!text) {
    return null
  }
  try {
    return JSON.parse(text)
  } catch {
    return null
  }
}

let refreshPromise = null

async function refreshSession() {
  if (!refreshPromise) {
    refreshPromise = fetch(`${API_BASE}/auth/refresh`, {
      method: 'POST',
      credentials: 'include',
      headers: buildHeaders(),
    })
      .then(async (response) => {
        const data = await parseJson(response)
        if (!response.ok) {
          return { ok: false, status: response.status, data }
        }
        return { ok: true, status: response.status, data }
      })
      .finally(() => {
        refreshPromise = null
      })
  }

  return refreshPromise
}

export async function apiRequest(path, options = {}) {
  const {
    method = 'GET',
    body,
    csrf = method !== 'GET' && method !== 'HEAD',
    skipRefresh = false,
    headers: extraHeaders = {},
  } = options

  const response = await fetch(`${API_BASE}${path}`, {
    method,
    credentials: 'include',
    headers: buildHeaders(extraHeaders, { csrf }),
    body: body !== undefined ? JSON.stringify(body) : undefined,
  })

  if (response.status === 401 && !skipRefresh && path !== '/auth/refresh' && path !== '/auth/login') {
    const refreshed = await refreshSession()
    if (refreshed.ok) {
      const retry = await fetch(`${API_BASE}${path}`, {
        method,
        credentials: 'include',
        headers: buildHeaders(extraHeaders, { csrf }),
        body: body !== undefined ? JSON.stringify(body) : undefined,
      })
      const retryData = await parseJson(retry)
      return { ok: retry.ok, status: retry.status, data: retryData }
    }
  }

  const data = await parseJson(response)
  return { ok: response.ok, status: response.status, data }
}

export { refreshSession, readCookie, CSRF_COOKIE, API_BASE }
