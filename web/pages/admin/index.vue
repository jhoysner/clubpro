<script setup lang="ts">
import type { AdminStats, Tenant } from '~/types/clubpro'

definePageMeta({
  middleware: 'auth-admin',
})

const { user, logout } = useAuth()
const { request } = useApi()
const config = useRuntimeConfig()

const stats = ref<AdminStats | null>(null)
const tenants = ref<Tenant[]>([])
const loading = ref(true)
const search = ref('')
const statusFilter = ref('')

const showCreateModal = ref(false)
const creating = ref(false)
const createError = ref('')
const createForm = reactive({
  name: '',
  subdomain: '',
  custom_domain: '',
  city: '',
  whatsapp: '',
  max_courts: 6,
  owner_name: '',
  owner_email: '',
  owner_password: '',
})

async function loadData() {
  loading.value = true
  try {
    const [statsRes, tenantsRes] = await Promise.all([
      request<AdminStats>('/api/admin/stats'),
      request<{ tenants: Tenant[] }>('/api/admin/tenants', {
        query: {
          q: search.value || undefined,
          status: statusFilter.value || undefined,
        },
      }),
    ])
    stats.value = statsRes
    tenants.value = tenantsRes.tenants
  } finally {
    loading.value = false
  }
}

async function createClub() {
  creating.value = true
  createError.value = ''
  try {
    await request('/api/admin/tenants', {
      method: 'POST',
      body: {
        name: createForm.name,
        subdomain: createForm.subdomain.toLowerCase().trim(),
        custom_domain: createForm.custom_domain.trim() || null,
        city: createForm.city.trim() || null,
        whatsapp: createForm.whatsapp.trim() || null,
        max_courts: Number(createForm.max_courts || 6),
        owner_name: createForm.owner_name,
        owner_email: createForm.owner_email,
        owner_password: createForm.owner_password,
      },
    })
    showCreateModal.value = false
    Object.assign(createForm, {
      name: '',
      subdomain: '',
      custom_domain: '',
      city: '',
      whatsapp: '',
      max_courts: 6,
      owner_name: '',
      owner_email: '',
      owner_password: '',
    })
    await loadData()
  } catch (e: any) {
    createError.value = errorMessage(e, 'No se pudo registrar el club.')
  } finally {
    creating.value = false
  }
}

async function toggleStatus(club: Tenant) {
  const nextStatus = club.status === 'active' ? 'suspended' : 'active'
  await request(`/api/admin/tenants/${club.id}/status`, {
    method: 'PATCH',
    body: { status: nextStatus },
  })
  await loadData()
}

function clubPublicUrl(club: Tenant): string {
  if (club.custom_domain) return `https://${club.custom_domain}`
  return `http://${club.subdomain}.${config.public.baseDomain}:4004`
}

async function handleLogout() {
  await logout()
  await navigateTo('/panel/login')
}

onMounted(loadData)
</script>

<template>
  <div class="min-h-screen bg-slate-50">
    <header class="bg-slate-950 text-white border-b border-white/10">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="w-9 h-9 rounded-xl bg-teal-500 text-slate-950 font-display font-extrabold flex items-center justify-center">
            CP
          </div>
          <div>
            <p class="font-display font-bold leading-tight">ClubPro Plataforma</p>
            <p class="text-xs text-slate-400">Super Admin · {{ user?.email }}</p>
          </div>
        </div>

        <button
          type="button"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-semibold transition"
          @click="handleLogout"
        >
          <Icon name="lucide:log-out" class="w-3.5 h-3.5" />
          <span>Cerrar sesión</span>
        </button>
      </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-8 space-y-6">
      <!-- Stats -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
          <p class="text-xs font-medium text-slate-500">Total clubes</p>
          <p class="mt-2 font-display text-2xl font-bold text-slate-900">{{ stats?.total_tenants ?? 0 }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
          <p class="text-xs font-medium text-slate-500">Clubes activos</p>
          <p class="mt-2 font-display text-2xl font-bold text-teal-600">{{ stats?.active_tenants ?? 0 }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
          <p class="text-xs font-medium text-slate-500">Suspendidos</p>
          <p class="mt-2 font-display text-2xl font-bold text-amber-600">{{ stats?.suspended_tenants ?? 0 }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
          <p class="text-xs font-medium text-slate-500">Usuarios de clubes</p>
          <p class="mt-2 font-display text-2xl font-bold text-slate-900">{{ stats?.total_users ?? 0 }}</p>
        </div>
      </div>

      <!-- Filters & Actions -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 flex-1">
          <input
            v-model="search"
            type="text"
            placeholder="Buscar club, subdominio o ciudad..."
            class="w-full sm:w-72 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm"
            @keyup.enter="loadData"
          >
          <select
            v-model="statusFilter"
            class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"
            @change="loadData"
          >
            <option value="">Todos los estados</option>
            <option value="active">Activos</option>
            <option value="suspended">Suspendidos</option>
          </select>
          <button
            type="button"
            class="px-3.5 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-sm font-semibold transition"
            @click="loadData"
          >
            Buscar
          </button>
        </div>

        <button
          type="button"
          class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold transition"
          @click="showCreateModal = true"
        >
          <Icon name="lucide:plus" class="w-4 h-4" />
          <span>Nuevo Club</span>
        </button>
      </div>

      <!-- Table -->
      <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
        <div v-if="loading" class="p-8 text-center text-sm text-slate-500">
          Cargando clubes...
        </div>
        <div v-else-if="!tenants.length" class="p-8 text-center text-sm text-slate-500">
          No hay clubes registrados con ese filtro.
        </div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
              <tr>
                <th class="px-5 py-3.5">Club</th>
                <th class="px-5 py-3.5">Dominio</th>
                <th class="px-5 py-3.5">Canchas</th>
                <th class="px-5 py-3.5">Usuarios</th>
                <th class="px-5 py-3.5">Estado</th>
                <th class="px-5 py-3.5 text-right">Acciones</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="club in tenants" :key="club.id" class="hover:bg-slate-50/70">
                <td class="px-5 py-4">
                  <p class="font-semibold text-slate-900">{{ club.name }}</p>
                  <p class="text-xs text-slate-500">{{ club.city || 'Sin ciudad' }}</p>
                </td>
                <td class="px-5 py-4">
                  <a
                    :href="clubPublicUrl(club)"
                    target="_blank"
                    rel="noopener"
                    class="text-teal-700 hover:underline font-medium"
                  >
                    {{ club.custom_domain || `${club.subdomain}.${config.public.baseDomain}` }}
                  </a>
                </td>
                <td class="px-5 py-4 text-slate-700">{{ club.max_courts }}</td>
                <td class="px-5 py-4 text-slate-700">{{ club.users_count ?? 0 }}</td>
                <td class="px-5 py-4">
                  <span
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold"
                    :class="club.status === 'active' ? 'bg-teal-100 text-teal-800' : 'bg-amber-100 text-amber-800'"
                  >
                    {{ club.status === 'active' ? 'Activo' : 'Suspendido' }}
                  </span>
                </td>
                <td class="px-5 py-4 text-right">
                  <button
                    type="button"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition"
                    :class="
                      club.status === 'active'
                        ? 'border-amber-300 text-amber-700 hover:bg-amber-50'
                        : 'border-teal-300 text-teal-700 hover:bg-teal-50'
                    "
                    @click="toggleStatus(club)"
                  >
                    {{ club.status === 'active' ? 'Suspender' : 'Activar' }}
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </main>

    <!-- Create Club Modal -->
    <div
      v-if="showCreateModal"
      class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4"
    >
      <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between">
          <h2 class="font-display text-lg font-bold text-slate-900">Registrar nuevo club</h2>
          <button type="button" class="text-slate-400 hover:text-slate-600" @click="showCreateModal = false">
            <Icon name="lucide:x" class="w-5 h-5" />
          </button>
        </div>

        <form class="mt-5 space-y-4" @submit.prevent="createClub">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre del club *</label>
              <input v-model="createForm.name" required type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Subdominio *</label>
              <input v-model="createForm.subdomain" required type="text" placeholder="padelsport" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Ciudad</label>
              <input v-model="createForm.city" type="text" placeholder="Barinas" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Límite de canchas</label>
              <input v-model="createForm.max_courts" type="number" min="1" max="100" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">WhatsApp</label>
              <input v-model="createForm.whatsapp" type="text" placeholder="584245001234" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Dominio propio (opcional)</label>
              <input v-model="createForm.custom_domain" type="text" placeholder="miclub.com" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
          </div>

          <div class="pt-3 border-t border-slate-100">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Usuario dueño inicial</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre completo *</label>
                <input v-model="createForm.owner_name" required type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Correo *</label>
                <input v-model="createForm.owner_email" required type="email" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Contraseña *</label>
                <input v-model="createForm.owner_password" required type="password" minlength="6" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
            </div>
          </div>

          <div v-if="createError" class="rounded-xl bg-red-50 border border-red-200 px-3 py-2 text-sm text-red-700">
            {{ createError }}
          </div>

          <div class="flex justify-end gap-2 pt-2">
            <button
              type="button"
              class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-medium text-slate-700"
              @click="showCreateModal = false"
            >
              Cancelar
            </button>
            <button
              type="submit"
              :disabled="creating"
              class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 disabled:opacity-60 text-white text-sm font-semibold"
            >
              {{ creating ? 'Creando...' : 'Crear club' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
