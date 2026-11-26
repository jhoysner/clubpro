export function useApi() {
  const apiBase = useApiBase()

  async function request<T>(
    path: string,
    options: {
      method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
      body?: unknown
      query?: Record<string, unknown>
      headers?: Record<string, string>
    } = {},
  ): Promise<T> {
    const method = options.method ?? 'GET'
    const modifies = method !== 'GET'
    if (modifies && import.meta.client) {
      await fetchCsrfCookie(apiBase)
    }

    const headers: Record<string, string> = {
      Accept: 'application/json',
      ...(options.headers ?? {}),
    }

    if (modifies && import.meta.client) {
      headers['X-XSRF-TOKEN'] = readXsrfCookie() ?? ''
    }

    return $fetch<T>(path, {
      baseURL: apiBase,
      credentials: 'include',
      method,
      query: options.query,
      body: options.body as Record<string, unknown> | FormData | undefined,
      headers,
    })
  }

  return { request }
}

export function errorMessage(e: any, fallback: string): string {
  const errors = e?.data?.errors as Record<string, string[]> | undefined
  const first = errors ? Object.values(errors)[0]?.[0] : null
  return first || e?.data?.message || fallback
}
