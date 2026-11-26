<script setup lang="ts">
const { host, isPlatformHost } = useHostContext()
const apiBase = useApiBase()
const { data: clubData, error: clubError } = await usePublicClub()

const club = computed(() => clubData.value?.club ?? null)
const selectedSection = ref<string>('')
const searchQuery = ref('')

const { data: menuData, refresh, pending } = await useAsyncData(
  `public-menu-${host}`,
  async () => {
    if (isPlatformHost || !club.value) return { exchange_rate: '0', categories: [] }
    return await $fetch<{ exchange_rate: string; categories: any[] }>('/api/public/menu', {
      baseURL: apiBase,
      headers: { Accept: 'application/json', 'X-Tenant-Host': host },
      query: {
        section: selectedSection.value || undefined,
        q: searchQuery.value.trim() || undefined,
      },
    })
  },
  { server: true },
)

const categories = computed(() => menuData.value?.categories ?? [])
const exchangeRate = computed(() => Number(menuData.value?.exchange_rate || club.value?.exchange_rate || 0))

const sections = [
  { key: '', label: 'Todo' },
  { key: 'kitchen', label: 'Cocina y Snacks' },
  { key: 'bar', label: 'Barra y Cocteles' },
  { key: 'pro_shop', label: 'Pro Shop' },
  { key: 'rental', label: 'Alquiler' },
]

watch(selectedSection, () => {
  if (import.meta.client) refresh()
})

useSeoMeta({
  title: () => (club.value ? `Carta Digital — ${club.value.name}` : 'Carta Digital — ClubPro'),
  ogTitle: () => (club.value ? `Menú Resto Bar y Pro Shop — ${club.value.name}` : 'ClubPro'),
  description: () =>
    club.value
      ? `Consulta la carta digital de comidas, bebidas, cocteles y Pro Shop de ${club.value.name} con precios en USD y Bs.`
      : 'Carta digital QR.',
})
</script>

<template>
  <ClubShell v-if="club && !isPlatformHost" :club="club">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-8">
      <!-- Header móvil-first para QR -->
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
          <p class="text-xs font-bold uppercase tracking-wider text-teal-700">Carta Digital QR</p>
          <h1 class="mt-1 font-display text-2xl sm:text-3xl font-extrabold text-slate-900">
            Resto Bar y Pro Shop
          </h1>
        </div>
        <span
          v-if="exchangeRate > 0"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-teal-50 text-teal-800 border border-teal-200 text-xs font-semibold self-start sm:self-auto"
        >
          <Icon name="lucide:banknote" class="w-3.5 h-3.5" />
          Tasa BCV: Bs. {{ exchangeRate.toFixed(2) }}
        </span>
      </div>

      <!-- Filtros y búsqueda -->
      <div class="mt-5 space-y-3">
        <div class="flex gap-2 overflow-x-auto pb-1">
          <button
            v-for="sec in sections"
            :key="sec.key"
            type="button"
            class="px-4 py-2 rounded-xl text-xs font-semibold whitespace-nowrap border transition"
            :class="
              selectedSection === sec.key
                ? 'bg-slate-900 text-white border-slate-900'
                : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300'
            "
            @click="selectedSection = sec.key"
          >
            {{ sec.label }}
          </button>
        </div>

        <form class="flex gap-2" @submit.prevent="refresh()">
          <input
            v-model="searchQuery"
            type="search"
            placeholder="Buscar comidas, bebidas, cocteles, pelotas..."
            class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm"
          >
          <button
            type="submit"
            class="px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold transition"
          >
            Buscar
          </button>
        </form>
      </div>

      <!-- Listado de categorías -->
      <div v-if="pending" class="py-12 text-center text-sm text-slate-500">
        Cargando carta digital...
      </div>

      <div v-else-if="!categories.length" class="mt-8 bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
        No encontramos productos para esta selección.
      </div>

      <div v-else class="mt-8 space-y-10">
        <section v-for="cat in categories" :key="cat.id">
          <div class="flex items-center justify-between border-b border-slate-200 pb-2.5">
            <h2 class="font-display text-xl font-bold text-slate-900">{{ cat.name }}</h2>
            <span class="text-xs text-slate-400">{{ cat.items.length }} opciones</span>
          </div>

          <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div
              v-for="item in cat.items"
              :key="item.id"
              class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex items-start gap-4"
            >
              <img
                v-if="item.image_url"
                :src="item.image_url"
                :alt="item.name"
                class="w-20 h-20 rounded-xl object-cover shrink-0 bg-slate-100"
              >
              <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-2">
                  <h3 class="font-display font-bold text-slate-900 leading-snug">{{ item.name }}</h3>
                  <div class="text-right shrink-0">
                    <p class="font-display font-extrabold text-slate-900">${{ item.price_usd }}</p>
                    <p v-if="exchangeRate > 0" class="text-[11px] font-semibold text-teal-700">
                      Bs. {{ item.price_bs }}
                    </p>
                  </div>
                </div>
                <p v-if="item.description" class="mt-1 text-xs text-slate-500 leading-relaxed">
                  {{ item.description }}
                </p>
                <div class="mt-2 flex flex-wrap gap-1.5">
                  <span
                    v-if="item.is_rental"
                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800"
                  >
                    Alquiler en cancha
                  </span>
                  <span
                    v-if="!item.in_stock"
                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-red-100 text-red-700"
                  >
                    Agotado temporalmente
                  </span>
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>
    </div>
  </ClubShell>

  <div v-else class="min-h-screen flex items-center justify-center bg-slate-50 px-4">
    <div class="max-w-md w-full bg-white rounded-2xl border border-slate-200 p-8 text-center">
      <h1 class="font-display text-xl font-bold text-slate-900">
        {{ (clubError as any)?.statusCode === 403 ? 'Club suspendido temporalmente' : 'Abre esta página desde el subdominio de un club' }}
      </h1>
    </div>
  </div>
</template>
