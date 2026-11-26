<script setup lang="ts">
const { login, fetchMe } = useAuth()

const email = ref('')
const password = ref('')
const loading = ref(false)
const errorText = ref('')

onMounted(async () => {
  const existing = await fetchMe()
  if (existing) {
    await navigateTo(existing.role === 'super_admin' ? '/admin' : '/panel')
  }
})

async function handleSubmit() {
  errorText.value = ''
  loading.value = true
  try {
    const res = await login(email.value.trim(), password.value)
    await navigateTo(res.user.role === 'super_admin' ? '/admin' : '/panel')
  } catch (e: any) {
    errorText.value = errorMessage(e, 'No se pudo iniciar sesión. Verifica tus datos.')
  } finally {
    loading.value = false
  }
}

function fillDemo(demoEmail: string) {
  email.value = demoEmail
  password.value = 'password'
}
</script>

<template>
  <div class="min-h-screen bg-slate-950 flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-teal-600 text-white font-display font-extrabold flex items-center justify-center">
          CP
        </div>
        <div>
          <h1 class="font-display text-xl font-bold text-slate-900">ClubPro</h1>
          <p class="text-xs text-slate-500">Acceso al Panel del Club y Plataforma</p>
        </div>
      </div>

      <form class="mt-6 space-y-4" @submit.prevent="handleSubmit">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Correo electrónico</label>
          <input
            v-model="email"
            type="email"
            required
            autocomplete="email"
            placeholder="dueno@arenaspalas.com"
            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500"
          >
        </div>

        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Contraseña</label>
          <input
            v-model="password"
            type="password"
            required
            autocomplete="current-password"
            placeholder="••••••••"
            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500"
          >
        </div>

        <div v-if="errorText" class="rounded-xl bg-red-50 border border-red-200 px-3.5 py-2.5 text-sm text-red-700">
          {{ errorText }}
        </div>

        <button
          type="submit"
          :disabled="loading"
          class="w-full rounded-xl bg-teal-600 hover:bg-teal-700 disabled:opacity-60 text-white font-semibold py-2.5 text-sm transition"
        >
          {{ loading ? 'Ingresando...' : 'Entrar' }}
        </button>
      </form>

      <div class="mt-6 pt-5 border-t border-slate-100">
        <p class="text-xs font-medium text-slate-500 mb-2">Accesos rápidos demo (clave: password):</p>
        <div class="flex flex-wrap gap-2">
          <button
            type="button"
            class="text-xs px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium transition"
            @click="fillDemo('dueno@arenaspalas.com')"
          >
            Dueño Arenas Palas
          </button>
          <button
            type="button"
            class="text-xs px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium transition"
            @click="fillDemo('admin@clubpro.app')"
          >
            Super Admin
          </button>
        </div>
      </div>

      <div class="mt-5 text-center">
        <NuxtLink to="/" class="text-xs text-slate-500 hover:text-slate-700">
          ← Volver a la portada
        </NuxtLink>
      </div>
    </div>
  </div>
</template>
