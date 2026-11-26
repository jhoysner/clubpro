export default defineNuxtRouteMiddleware(async () => {
  if (import.meta.server) return

  const { fetchMe } = useAuth()
  const user = await fetchMe()

  if (!user) {
    return navigateTo('/panel/login')
  }

  if (user.role === 'super_admin') {
    return navigateTo('/admin')
  }
})
