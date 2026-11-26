import type { Tenant } from '~/types/clubpro'

export function usePublicClub() {
  const { host, isPlatformHost } = useHostContext()
  const apiBase = useApiBase()

  return useAsyncData<{ club: Tenant } | null>(
    `public-club-${host}`,
    async () => {
      if (isPlatformHost) return null
      return await $fetch<{ club: Tenant }>('/api/public/club', {
        baseURL: apiBase,
        headers: {
          Accept: 'application/json',
          'X-Tenant-Host': host,
        },
      })
    },
    { server: true },
  )
}
