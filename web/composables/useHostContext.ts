export function useHostContext() {
  const config = useRuntimeConfig()
  const requestUrl = useRequestURL()
  const host = requestUrl.host.toLowerCase()

  const platformHosts = String(config.public.platformHosts || '')
    .split(',')
    .map((h) => h.trim().toLowerCase())
    .filter(Boolean)

  const isPlatformHost = platformHosts.includes(host)

  return {
    host,
    isPlatformHost,
  }
}
