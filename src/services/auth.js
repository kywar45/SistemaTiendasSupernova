const AUTH_STORAGE_KEY = 'supernova-auth'

function getStorage() {
  if (typeof window === 'undefined') return null
  return window.localStorage
}

export function isAuthenticated() {
  const storage = getStorage()
  return storage?.getItem(AUTH_STORAGE_KEY) === 'active'
}

export function login() {
  const storage = getStorage()
  storage?.setItem(AUTH_STORAGE_KEY, 'active')
}

export function logout() {
  const storage = getStorage()
  storage?.removeItem(AUTH_STORAGE_KEY)
}
