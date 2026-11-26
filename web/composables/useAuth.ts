import type { AuthUser, Tenant } from '~/types/clubpro'

export function useAuth() {
  const user = useState<AuthUser | null>('auth_user', () => null)
  const tenant = useState<Tenant | null>('auth_tenant', () => null)
  const loaded = useState<boolean>('auth_loaded', () => false)
  const { request } = useApi()

  async function fetchMe(force = false): Promise<AuthUser | null> {
    if (loaded.value && !force) return user.value
    try {
      const res = await request<{ user: AuthUser; tenant: Tenant | null }>('/api/auth/me')
      user.value = res.user
      tenant.value = res.tenant
    } catch {
      user.value = null
      tenant.value = null
    } finally {
      loaded.value = true
    }
    return user.value
  }

  async function login(email: string, password: string) {
    const res = await request<{ user: AuthUser; tenant: Tenant | null }>('/api/auth/login', {
      method: 'POST',
      body: { email, password },
    })
    user.value = res.user
    tenant.value = res.tenant
    loaded.value = true
    return res
  }

  async function logout() {
    try {
      await request('/api/auth/logout', { method: 'POST' })
    } finally {
      user.value = null
      tenant.value = null
      loaded.value = true
    }
  }

  return {
    user,
    tenant,
    loaded,
    fetchMe,
    login,
    logout,
  }
}
