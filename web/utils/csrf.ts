export function readXsrfCookie(): string | null {
  if (typeof document === 'undefined') return null
  const match = document.cookie
    .split('; ')
    .find((row) => row.startsWith('XSRF-TOKEN='))
  if (!match) return null
  return decodeURIComponent(match.split('=').slice(1).join('='))
}

export async function fetchCsrfCookie(apiBase: string): Promise<void> {
  await $fetch('/sanctum/csrf-cookie', {
    baseURL: apiBase,
    credentials: 'include',
  })
}
