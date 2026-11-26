export function useApiBase(): string {
  const config = useRuntimeConfig()
  if (import.meta.server) {
    if (config.apiBaseServer) {
      return config.apiBaseServer
    }
    return config.public.apiBase.replace('localhost', '127.0.0.1')
  }
  return config.public.apiBase
}
