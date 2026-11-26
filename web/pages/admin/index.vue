<script setup lang="ts">
import type { AdminStats, Tenant } from '~/types/clubpro'

definePageMeta({
  middleware: 'auth-admin',
})

const { user, logout } = useAuth()
const { request } = useApi()
const config = useRuntimeConfig()

const activeSection = ref<'clubs' | 'themes' | 'links'>('clubs')
const stats = ref<AdminStats | null>(null)
const tenants = ref<Tenant[]>([])
const loading = ref(true)
const search = ref('')
const statusFilter = ref('')

// Modal Nuevo Club
const showCreateModal = ref(false)
const creating = ref(false)
const createError = ref('')
const createForm = reactive({
  name: '',
  subdomain: '',
  custom_domain: '',
  city: '',
  whatsapp: '',
  theme: 'club_base',
  max_courts: 6,
  owner_name: '',
  owner_email: '',
  owner_password: '',
})

// Modal Editar Club
const showEditModal = ref(false)
const editingClubId = ref<number | null>(null)
const savingEdit = ref(false)
const editError = ref('')
const editForm = reactive({
  name: '',
  city: '',
  whatsapp: '',
  theme: 'club_base',
  primary_color: '#0d9488',
  secondary_color: '#0f172a',
  max_courts: 6,
  booking_mode: 'whatsapp_only',
  billing_notes: '',
})

const themeOptions = [
  { key: 'club_base', label: 'Clásica Multi-Deporte (club_base)', desc: 'Hero con tarjeta lateral, 4 columnas de deportes y carta destacada.' },
  { key: 'club_arena_pro', label: 'Estadio Pro Nocturno (club_arena_pro)', desc: 'Fondo oscuro, hero panorámico centrado, barra de métricas y Bento.' },
  { key: 'club_boutique', label: 'Editorial Luminosa (club_boutique)', desc: 'Fondo blanco limpio + bloque de marca intenso y sección 50/50.' },
]

const themeLabels: Record<string, string> = {
  club_base: 'Clásica',
  club_arena_pro: 'Estadio Pro',
  club_boutique: 'Editorial',
}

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
        theme: createForm.theme,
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
      theme: 'club_base',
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

function openEditClub(club: Tenant) {
  editingClubId.value = club.id
  editError.value = ''
  Object.assign(editForm, {
    name: club.name,
    city: club.city || '',
    whatsapp: club.whatsapp || '',
    theme: club.theme || 'club_base',
    primary_color: club.primary_color || '#0d9488',
    secondary_color: club.secondary_color || '#0f172a',
    max_courts: club.max_courts || 6,
    booking_mode: club.booking_mode || 'whatsapp_only',
    billing_notes: (club as any).billing_notes || '',
  })
  showEditModal.value = true
}

async function saveEditClub() {
  if (!editingClubId.value) return
  savingEdit.value = true
  editError.value = ''
  try {
    await request(`/api/admin/tenants/${editingClubId.value}`, {
      method: 'PUT',
      body: {
        name: editForm.name,
        city: editForm.city.trim() || null,
        whatsapp: editForm.whatsapp.trim() || null,
        theme: editForm.theme,
        primary_color: editForm.primary_color,
        secondary_color: editForm.secondary_color,
        max_courts: Number(editForm.max_courts || 6),
        booking_mode: editForm.booking_mode,
        billing_notes: editForm.billing_notes.trim() || null,
      },
    })
    showEditModal.value = false
    await loadData()
  } catch (e: any) {
    editError.value = errorMessage(e, 'No se pudo actualizar el club.')
  } finally {
    savingEdit.value = false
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
  <div class="min-h-screen bg-slate-50 flex">
    <!-- Menú Lateral Super Admin (estilo igual al de los clubes) -->
    <aside class="hidden md:flex md:w-64 bg-slate-950 text-slate-200 flex-col shrink-0">
      <div class="h-16 px-4 flex items-center gap-2.5 border-b border-white/10">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" fill="none" class="h-9 w-9 shrink-0">
          <rect x="2" y="2" width="44" height="44" rx="12" fill="#14b8a6" />
          <rect x="11" y="11" width="26" height="26" rx="4" stroke="#020617" stroke-width="2.6" />
          <line x1="24" y1="11" x2="24" y2="37" stroke="#020617" stroke-width="2.4" />
          <line x1="11" y1="24" x2="37" y2="24" stroke="#020617" stroke-width="2.2" stroke-dasharray="3 2" />
          <circle cx="31" cy="17" r="3.2" fill="#020617" />
        </svg>
        <div class="min-w-0">
          <p class="font-display font-bold text-white text-sm truncate">ClubPro Plataforma</p>
          <p class="text-[11px] text-teal-400 font-semibold truncate">Super Admin</p>
        </div>
      </div>

      <nav class="flex-1 p-3 space-y-1 text-sm">
        <button
          type="button"
          class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-medium transition text-left"
          :class="activeSection === 'clubs' ? 'bg-teal-500 text-slate-950 font-bold shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white'"
          @click="activeSection = 'clubs'"
        >
          <Icon name="lucide:building-2" class="w-4 h-4" />
          <span>Clubes Registrados</span>
        </button>

        <button
          type="button"
          class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-medium transition text-left"
          :class="activeSection === 'themes' ? 'bg-teal-500 text-slate-950 font-bold shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white'"
          @click="activeSection = 'themes'"
        >
          <Icon name="lucide:palette" class="w-4 h-4" />
          <span>Plantillas Visuales</span>
        </button>

        <button
          type="button"
          class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-medium transition text-left"
          :class="activeSection === 'links' ? 'bg-teal-500 text-slate-950 font-bold shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white'"
          @click="activeSection = 'links'"
        >
          <Icon name="lucide:globe" class="w-4 h-4" />
          <span>Webs en Vivo</span>
        </button>

        <div class="pt-4 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
          Acciones rápidas
        </div>
        <button
          type="button"
          class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-teal-300 hover:bg-white/10 font-semibold transition text-left"
          @click="showCreateModal = true"
        >
          <Icon name="lucide:plus-circle" class="w-4 h-4" />
          <span>Nuevo Club</span>
        </button>
      </nav>

      <div class="p-4 border-t border-white/10 space-y-2">
        <NuxtLink
          to="/"
          class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-white/10 hover:bg-white/15 text-white text-xs font-semibold transition"
        >
          <Icon name="lucide:home" class="w-3.5 h-3.5" />
          <span>Ver Home ClubPro</span>
        </NuxtLink>
        <button
          type="button"
          class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300 text-xs font-medium transition"
          @click="handleLogout"
        >
          <Icon name="lucide:log-out" class="w-3.5 h-3.5" />
          <span>Cerrar sesión</span>
        </button>
      </div>
    </aside>

    <!-- Contenido Principal -->
    <div class="flex-1 flex flex-col min-w-0">
      <header class="bg-white border-b border-slate-200 px-4 sm:px-6">
        <div class="h-16 flex items-center justify-between gap-4">
          <div class="min-w-0">
            <h1 class="font-display font-bold text-slate-900 truncate">
              {{ activeSection === 'clubs' ? 'Administración de Clubes' : activeSection === 'themes' ? 'Plantillas Visuales' : 'Webs Públicas en Vivo' }}
            </h1>
            <p class="text-xs text-slate-500 truncate">
              Super Admin · {{ user?.email }}
            </p>
          </div>
          <div class="flex items-center gap-2">
            <button
              type="button"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold transition"
              @click="showCreateModal = true"
            >
              <Icon name="lucide:plus" class="w-4 h-4" />
              <span>Nuevo Club</span>
            </button>
            <button
              type="button"
              class="md:hidden px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700"
              @click="handleLogout"
            >
              Salir
            </button>
          </div>
        </div>

        <!-- Mobile nav -->
        <div class="md:hidden flex items-center gap-2 pb-3 overflow-x-auto">
          <button
            type="button"
            class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap"
            :class="activeSection === 'clubs' ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-700'"
            @click="activeSection = 'clubs'"
          >
            Clubes
          </button>
          <button
            type="button"
            class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap"
            :class="activeSection === 'themes' ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-700'"
            @click="activeSection = 'themes'"
          >
            Plantillas
          </button>
          <button
            type="button"
            class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap"
            :class="activeSection === 'links' ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-700'"
            @click="activeSection = 'links'"
          >
            Webs en Vivo
          </button>
        </div>
      </header>

      <main class="flex-1 p-4 sm:p-6 max-w-6xl w-full mx-auto space-y-6">
        <!-- Sección: Clubes Registrados -->
        <template v-if="activeSection === 'clubs'">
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

          <div class="flex flex-wrap items-center gap-2">
            <input
              v-model="search"
              type="search"
              placeholder="Buscar club, subdominio o ciudad..."
              class="w-full sm:w-64 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm"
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
              class="px-3.5 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-sm font-medium transition"
              @click="loadData"
            >
              Buscar
            </button>
          </div>

          <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
            <div v-if="loading" class="p-8 text-center text-sm text-slate-500">
              Cargando clubes registrados...
            </div>
            <div v-else-if="!tenants.length" class="p-8 text-center text-sm text-slate-500">
              No se encontraron clubes con ese filtro.
            </div>
            <div v-else class="overflow-x-auto">
              <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                  <tr>
                    <th class="px-4 py-3">Club</th>
                    <th class="px-4 py-3">Dominio / WhatsApp</th>
                    <th class="px-4 py-3">Plantilla</th>
                    <th class="px-4 py-3">Canchas</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  <tr v-for="club in tenants" :key="club.id" class="hover:bg-slate-50/70">
                    <td class="px-4 py-3.5">
                      <p class="font-bold text-slate-900">{{ club.name }}</p>
                      <p class="text-xs text-slate-500">{{ club.city || 'Sin ciudad' }}</p>
                    </td>
                    <td class="px-4 py-3.5">
                      <a
                        :href="clubPublicUrl(club)"
                        target="_blank"
                        rel="noopener"
                        class="text-teal-700 hover:underline font-medium text-xs block"
                      >
                        {{ club.custom_domain || `${club.subdomain}.${config.public.baseDomain}` }}
                      </a>
                      <span v-if="club.whatsapp" class="text-[11px] text-slate-500">WA: {{ club.whatsapp }}</span>
                    </td>
                    <td class="px-4 py-3.5 text-xs">
                      <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">
                        {{ themeLabels[club.theme || 'club_base'] || club.theme }}
                      </span>
                    </td>
                    <td class="px-4 py-3.5 text-slate-700 text-xs">
                      {{ club.max_courts }} máx. · {{ (club as any).users_count ?? 0 }} usr.
                    </td>
                    <td class="px-4 py-3.5">
                      <span
                        class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold"
                        :class="club.status === 'active' ? 'bg-teal-100 text-teal-800' : 'bg-amber-100 text-amber-800'"
                      >
                        {{ club.status === 'active' ? 'Activo' : 'Suspendido' }}
                      </span>
                    </td>
                    <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-2">
                      <button
                        type="button"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-300 text-slate-700 hover:bg-slate-50 transition"
                        @click="openEditClub(club)"
                      >
                        Editar
                      </button>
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
        </template>

        <!-- Sección: Plantillas Visuales -->
        <template v-else-if="activeSection === 'themes'">
          <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div
              v-for="tpl in themeOptions"
              :key="tpl.key"
              class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3"
            >
              <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-teal-400 text-[11px] font-mono font-bold">
                {{ tpl.key }}
              </span>
              <h3 class="font-display font-bold text-lg text-slate-900">{{ tpl.label }}</h3>
              <p class="text-sm text-slate-600 leading-relaxed">{{ tpl.desc }}</p>
              <div class="pt-3 border-t border-slate-100 text-xs text-slate-500">
                Clubes usando esta plantilla:
                <strong class="text-slate-900">
                  {{ tenants.filter((t) => (t.theme || 'club_base') === tpl.key).length }}
                </strong>
              </div>
            </div>
          </div>
        </template>

        <!-- Sección: Webs en Vivo -->
        <template v-else>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div
              v-for="club in tenants"
              :key="club.id"
              class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between gap-4"
            >
              <div>
                <div class="flex items-center justify-between">
                  <span
                    class="w-4 h-4 rounded-full border border-slate-200"
                    :style="{ backgroundColor: club.secondary_color || '#0f172a' }"
                  />
                  <span class="text-[11px] font-semibold text-slate-500">
                    {{ themeLabels[club.theme || 'club_base'] || club.theme }}
                  </span>
                </div>
                <h3 class="mt-3 font-display font-bold text-lg text-slate-900">{{ club.name }}</h3>
                <p class="text-xs text-slate-500">{{ club.city }} · WA: {{ club.whatsapp || 'Sin WhatsApp' }}</p>
              </div>
              <a
                :href="clubPublicUrl(club)"
                target="_blank"
                rel="noopener"
                class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold"
              >
                <span>Abrir Web Pública</span>
                <Icon name="lucide:external-link" class="w-3.5 h-3.5" />
              </a>
            </div>
          </div>
        </template>
      </main>
    </div>

    <!-- Modal Nuevo Club -->
    <div v-if="showCreateModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between">
          <h2 class="font-display text-lg font-bold text-slate-900">Registrar nuevo club</h2>
          <button type="button" class="text-slate-400 hover:text-slate-600" @click="showCreateModal = false">✕</button>
        </div>

        <form class="mt-4 space-y-3" @submit.prevent="createClub">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre del club *</label>
              <input v-model="createForm.name" required type="text" placeholder="Ej. Barinas Padel Club" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Subdominio *</label>
              <input v-model="createForm.subdomain" required type="text" placeholder="barinaspadel" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Ciudad</label>
              <input v-model="createForm.city" type="text" placeholder="Barinas" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">WhatsApp (584...)</label>
              <input v-model="createForm.whatsapp" type="text" placeholder="584241234567" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Plantilla Visual</label>
              <select v-model="createForm.theme" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option v-for="t in themeOptions" :key="t.key" :value="t.key">{{ t.label }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Límite de canchas</label>
              <input v-model="createForm.max_courts" type="number" min="1" max="50" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
          </div>

          <div class="pt-2 border-t border-slate-100">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Dueño inicial del club</p>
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

          <div v-if="createError" class="rounded-xl bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700">
            {{ createError }}
          </div>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-medium text-slate-700" @click="showCreateModal = false">
              Cancelar
            </button>
            <button type="submit" :disabled="creating" class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">
              {{ creating ? 'Creando...' : 'Crear Club' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Editar Club -->
    <div v-if="showEditModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between">
          <h2 class="font-display text-lg font-bold text-slate-900">Editar configuración del club</h2>
          <button type="button" class="text-slate-400 hover:text-slate-600" @click="showEditModal = false">✕</button>
        </div>

        <form class="mt-4 space-y-3" @submit.prevent="saveEditClub">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre *</label>
              <input v-model="editForm.name" required type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">WhatsApp (584...)</label>
              <input v-model="editForm.whatsapp" type="text" placeholder="58424..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Ciudad</label>
              <input v-model="editForm.city" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Límite de canchas</label>
              <input v-model="editForm.max_courts" type="number" min="1" max="50" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
              <label class="block text-xs font-semibold text-slate-700 mb-1">Plantilla Visual</label>
              <select v-model="editForm.theme" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option v-for="t in themeOptions" :key="t.key" :value="t.key">{{ t.label }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Color Acento (Primario)</label>
              <input v-model="editForm.primary_color" type="color" class="w-full h-10 rounded-xl border border-slate-300 p-1">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Color Base (Header / Panel)</label>
              <input v-model="editForm.secondary_color" type="color" class="w-full h-10 rounded-xl border border-slate-300 p-1">
            </div>
            <div class="sm:col-span-2">
              <label class="block text-xs font-semibold text-slate-700 mb-1">Modo de reservas web</label>
              <select v-model="editForm.booking_mode" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="whatsapp_only">Solo WhatsApp (sin bloquear cupo)</option>
                <option value="pre_booking_whatsapp">Pre-reserva temporal + WhatsApp</option>
                <option value="instant">Confirmación inmediata</option>
              </select>
            </div>
            <div class="sm:col-span-2">
              <label class="block text-xs font-semibold text-slate-700 mb-1">Notas de facturación</label>
              <input v-model="editForm.billing_notes" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
          </div>

          <div v-if="editError" class="rounded-xl bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700">
            {{ editError }}
          </div>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-medium text-slate-700" @click="showEditModal = false">
              Cancelar
            </button>
            <button type="submit" :disabled="savingEdit" class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">
              {{ savingEdit ? 'Guardando...' : 'Guardar cambios' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
