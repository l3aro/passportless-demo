export const API_BASE = import.meta.env.VITE_API_URL || '/api'

export const AUTH_REALMS = {
  user: {
    csrfCookie: 'passportless_csrf_token',
    refreshPath: '/auth/refresh',
    loginPath: '/auth/login',
    logoutPath: '/auth/logout',
    mePath: '/auth/me',
  },
  staff: {
    csrfCookie: 'passportless_admin_csrf_token',
    refreshPath: '/auth/admin/refresh',
    loginPath: '/auth/admin/login',
    logoutPath: '/auth/admin/logout',
    mePath: '/auth/admin/me',
  },
}

function readCookie(name) {
  const match = document.cookie.match(
    new RegExp(`(?:^|; )${name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}=([^;]*)`),
  )
  return match ? decodeURIComponent(match[1]) : null
}

function buildHeaders(extra = {}, { csrf = false, realm = 'user' } = {}) {
  const headers = {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    ...extra,
  }

  if (csrf) {
    const config = AUTH_REALMS[realm] ?? AUTH_REALMS.user
    const token = readCookie(config.csrfCookie)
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

const refreshPromises = {
  user: null,
  staff: null,
}

export const CSRF_COOKIE = AUTH_REALMS.user.csrfCookie

async function refreshSession(realm = 'user') {
  const config = AUTH_REALMS[realm] ?? AUTH_REALMS.user

  if (!refreshPromises[realm]) {
    refreshPromises[realm] = fetch(`${API_BASE}${config.refreshPath}`, {
      method: 'POST',
      credentials: 'include',
      headers: buildHeaders({}, { csrf: true, realm }),
    })
      .then(async (response) => {
        const data = await parseJson(response)
        if (!response.ok) {
          return { ok: false, status: response.status, data }
        }
        return { ok: true, status: response.status, data }
      })
      .finally(() => {
        refreshPromises[realm] = null
      })
  }

  return refreshPromises[realm]
}

export async function apiRequest(path, options = {}) {
  const {
    method = 'GET',
    body,
    csrf = method !== 'GET' && method !== 'HEAD',
    skipRefresh = false,
    realm = 'user',
    headers: extraHeaders = {},
  } = options

  const config = AUTH_REALMS[realm] ?? AUTH_REALMS.user

  const response = await fetch(`${API_BASE}${path}`, {
    method,
    credentials: 'include',
    headers: buildHeaders(extraHeaders, { csrf, realm }),
    body: body !== undefined ? JSON.stringify(body) : undefined,
  })

  const isAuthEndpoint =
    path === config.refreshPath || path === config.loginPath

  if (response.status === 401 && !skipRefresh && !isAuthEndpoint) {
    const refreshed = await refreshSession(realm)
    if (refreshed.ok) {
      const retry = await fetch(`${API_BASE}${path}`, {
        method,
        credentials: 'include',
        headers: buildHeaders(extraHeaders, { csrf, realm }),
        body: body !== undefined ? JSON.stringify(body) : undefined,
      })
      const retryData = await parseJson(retry)
      return { ok: retry.ok, status: retry.status, data: retryData }
    }
  }

  const data = await parseJson(response)
  return { ok: response.ok, status: response.status, data }
}

export {
  AUTH_REALMS as REALMS,
  readCookie,
  refreshSession,
}
