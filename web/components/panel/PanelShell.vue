<script setup lang="ts">
const route = useRoute()
const { user, tenant, logout } = useAuth()
const { request } = useApi()
const config = useRuntimeConfig()

const syncingBcv = ref(false)

const publicClubUrl = computed(() => {
  if (!tenant.value) return null
  if (tenant.value.custom_domain) return `https://${tenant.value.custom_domain}`
  return `http://${tenant.value.subdomain}.${config.public.baseDomain}:4004`
})

const roleLabels: Record<string, string> = {
  owner: 'Dueño',
  manager: 'Gerente',
  receptionist: 'Recepción',
  bar_cashier: 'Caja / Barra',
}

const navItems = computed(() => {
  const items = [
    { to: '/panel', label: 'Inicio del Club', icon: 'lucide:layout-dashboard' },
    { to: '/panel/agenda', label: 'Agenda de Canchas', icon: 'lucide:calendar-days' },
    { to: '/panel/pos', label: 'POS / Barra', icon: 'lucide:receipt' },
    { to: '/panel/caja', label: 'Caja por Turnos', icon: 'lucide:vault' },
    { to: '/panel/canchas', label: 'Deportes y Canchas', icon: 'lucide:trophy' },
    { to: '/panel/servicios', label: 'Servicios del Club', icon: 'lucide:sparkles' },
    { to: '/panel/menu', label: 'Carta QR y Pro Shop', icon: 'lucide:utensils' },
    { to: '/panel/gastos', label: 'Gastos del Club', icon: 'lucide:wallet' },
    { to: '/panel/nomina', label: 'Nómina y Recibos', icon: 'lucide:users' },
  ]
  if (user.value?.role === 'owner') {
    items.push({ to: '/panel/dueno', label: 'Balance del Dueño', icon: 'lucide:bar-chart-3' })
  }
  return items
})

function isActive(path: string): boolean {
  if (path === '/panel') return route.path === '/panel'
  return route.path.startsWith(path)
}

async function syncBcvRate() {
  syncingBcv.value = true
  try {
    const res = await request<{ exchange_rate: string; updated_at: string }>('/api/panel/bcv/sync', {
      method: 'POST',
    })
    if (tenant.value) {
      tenant.value = {
        ...tenant.value,
        exchange_rate: res.exchange_rate,
        exchange_rate_updated_at: res.updated_at,
      }
    }
  } catch {
    // Error silencioso o visible en configuración
  } finally {
    syncingBcv.value = false
  }
}

async function handleLogout() {
  await logout()
  await navigateTo('/panel/login')
}
</script>

<template>
  <div class="min-h-screen bg-slate-50 flex">
    <aside class="hidden md:flex md:w-64 bg-slate-900 text-slate-200 flex-col shrink-0 print:hidden">
      <div class="h-16 px-5 flex items-center gap-3 border-b border-white/10">
        <div
          class="w-9 h-9 rounded-xl flex items-center justify-center font-display font-bold text-white text-sm shrink-0"
          :style="{ backgroundColor: tenant?.primary_color || '#0d9488' }"
        >
          CP
        </div>
        <div class="min-w-0">
          <p class="font-display font-bold text-white text-sm truncate">
            {{ tenant?.name || 'Mi Club' }}
          </p>
          <p class="text-xs text-slate-400 truncate">Panel ClubPro</p>
        </div>
      </div>

      <nav class="flex-1 p-3 space-y-1 text-sm">
        <NuxtLink
          v-for="item in navItems"
          :key="item.to"
          :to="item.to"
          class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl font-medium transition"
          :class="
            isActive(item.to)
              ? 'bg-teal-600 text-white shadow-sm'
              : 'text-slate-300 hover:bg-white/10 hover:text-white'
          "
        >
          <Icon :name="item.icon" class="w-4 h-4" />
          <span>{{ item.label }}</span>
        </NuxtLink>
      </nav>

      <div class="p-4 border-t border-white/10 space-y-2">
        <a
          v-if="publicClubUrl"
          :href="publicClubUrl"
          target="_blank"
          rel="noopener"
          class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-teal-500/15 hover:bg-teal-500/25 text-teal-300 text-xs font-semibold transition"
        >
          <Icon name="lucide:external-link" class="w-3.5 h-3.5" />
          <span>Ver web pública del club</span>
        </a>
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

    <div class="flex-1 flex flex-col min-w-0">
      <header class="bg-white border-b border-slate-200 px-4 sm:px-6 print:hidden">
        <div class="h-16 flex items-center justify-between gap-4">
          <div class="min-w-0">
            <h1 class="font-display font-bold text-slate-900 truncate">
              {{ tenant?.name || 'Panel del Club' }}
            </h1>
            <p class="text-xs text-slate-500">
              {{ user?.name }} · {{ roleLabels[user?.role || ''] || user?.role }}
            </p>
          </div>

          <div class="flex items-center gap-2">
            <button
              type="button"
              :disabled="syncingBcv"
              title="Sincronizar tasa oficial BCV"
              class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-teal-50 hover:bg-teal-100 text-teal-800 border border-teal-200 text-xs font-semibold transition"
              @click="syncBcvRate"
            >
              <Icon name="lucide:refresh-cw" class="w-3.5 h-3.5" :class="syncingBcv ? 'animate-spin' : ''" />
              <span>BCV: Bs. {{ Number(tenant?.exchange_rate || 0).toFixed(2) }}</span>
            </button>
            <button
              type="button"
              class="md:hidden px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700"
              @click="handleLogout"
            >
              Salir
            </button>
          </div>
        </div>

        <!-- Mobile nav -->
        <div class="md:hidden flex items-center gap-2 pb-3 overflow-x-auto">
          <NuxtLink
            v-for="item in navItems"
            :key="item.to"
            :to="item.to"
            class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition"
            :class="isActive(item.to) ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-700'"
          >
            {{ item.label }}
          </NuxtLink>
        </div>
      </header>

      <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto">
        <slot />
      </main>
    </div>
  </div>
</template>
