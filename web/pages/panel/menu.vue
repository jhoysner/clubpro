<script setup lang="ts">
definePageMeta({
  middleware: 'auth-panel',
})

const { tenant } = useAuth()
const { request } = useApi()
const config = useRuntimeConfig()

const loading = ref(true)
const categories = ref<any[]>([])
const items = ref<any[]>([])
const filterSection = ref('')
const copiedQrUrl = ref(false)
const showQrModal = ref(false)
const qrTarget = ref<'menu' | 'reservar'>('menu')

const publicBaseUrl = computed(() => {
  if (!tenant.value) return ''
  if (tenant.value.custom_domain) return `https://${tenant.value.custom_domain}`
  return `http://${tenant.value.subdomain}.${config.public.baseDomain}:4004`
})

const publicMenuUrl = computed(() => (publicBaseUrl.value ? `${publicBaseUrl.value}/${qrTarget.value}` : ''))

const qrImageUrl = computed(() => {
  if (!publicMenuUrl.value) return ''
  return `https://api.qrserver.com/v1/create-qr-code/?size=320x320&margin=10&data=${encodeURIComponent(publicMenuUrl.value)}`
})

function printQrCard() {
  window.print()
}

const sectionLabels: Record<string, string> = {
  kitchen: 'Cocina y Snacks',
  bar: 'Barra y Cocteles',
  pro_shop: 'Pro Shop',
  rental: 'Alquiler de Equipos',
}

// Modal Categoría
const showCatModal = ref(false)
const catForm = reactive({ name: '', section: 'bar', show_on_public: true })
const savingCat = ref(false)

// Modal Ítem
const showItemModal = ref(false)
const editingItemId = ref<number | null>(null)
const savingItem = ref(false)
const itemError = ref('')
const itemImageFile = ref<File | null>(null)
const itemForm = reactive({
  menu_category_id: '' as string | number,
  name: '',
  description: '',
  price_usd: '',
  cost_usd: '',
  is_rental: false,
  track_stock: false,
  stock: 0,
  show_on_public_menu: true,
  is_available: true,
})

async function loadMenu() {
  loading.value = true
  try {
    const [catRes, itemRes] = await Promise.all([
      request<{ categories: any[] }>('/api/panel/menu-categories'),
      request<{ items: any[] }>('/api/panel/menu-items', {
        query: { section: filterSection.value || undefined },
      }),
    ])
    categories.value = catRes.categories
    items.value = itemRes.items
  } finally {
    loading.value = false
  }
}

async function copyQrLink() {
  if (!publicMenuUrl.value || typeof navigator === 'undefined' || !navigator.clipboard) return
  await navigator.clipboard.writeText(publicMenuUrl.value)
  copiedQrUrl.value = true
  setTimeout(() => {
    copiedQrUrl.value = false
  }, 2500)
}

async function saveCategory() {
  savingCat.value = true
  try {
    await request('/api/panel/menu-categories', {
      method: 'POST',
      body: { ...catForm },
    })
    showCatModal.value = false
    catForm.name = ''
    await loadMenu()
  } finally {
    savingCat.value = false
  }
}

function openCreateItem() {
  editingItemId.value = null
  itemImageFile.value = null
  itemError.value = ''
  Object.assign(itemForm, {
    menu_category_id: categories.value[0]?.id ?? '',
    name: '',
    description: '',
    price_usd: '',
    cost_usd: '',
    is_rental: false,
    track_stock: false,
    stock: 0,
    show_on_public_menu: true,
    is_available: true,
  })
  showItemModal.value = true
}

function openEditItem(item: any) {
  editingItemId.value = item.id
  itemImageFile.value = null
  itemError.value = ''
  Object.assign(itemForm, {
    menu_category_id: item.menu_category_id,
    name: item.name,
    description: item.description || '',
    price_usd: String(item.price_usd),
    cost_usd: item.cost_usd ? String(item.cost_usd) : '',
    is_rental: Boolean(item.is_rental),
    track_stock: Boolean(item.track_stock),
    stock: Number(item.stock || 0),
    show_on_public_menu: Boolean(item.show_on_public_menu),
    is_available: Boolean(item.is_available),
  })
  showItemModal.value = true
}

function onItemImageChange(e: Event) {
  const input = e.target as HTMLInputElement
  itemImageFile.value = input.files?.[0] ?? null
}

async function saveItem() {
  savingItem.value = true
  itemError.value = ''
  try {
    const fd = new FormData()
    fd.append('menu_category_id', String(itemForm.menu_category_id))
    fd.append('name', itemForm.name)
    if (itemForm.description) fd.append('description', itemForm.description)
    fd.append('price_usd', String(itemForm.price_usd || 0))
    if (itemForm.cost_usd !== '') fd.append('cost_usd', String(itemForm.cost_usd))
    fd.append('is_rental', itemForm.is_rental ? '1' : '0')
    fd.append('track_stock', itemForm.track_stock ? '1' : '0')
    fd.append('stock', String(itemForm.stock || 0))
    fd.append('show_on_public_menu', itemForm.show_on_public_menu ? '1' : '0')
    fd.append('is_available', itemForm.is_available ? '1' : '0')
    if (itemImageFile.value) fd.append('image', itemImageFile.value)

    if (editingItemId.value) {
      await request(`/api/panel/menu-items/${editingItemId.value}`, { method: 'POST', body: fd })
    } else {
      await request('/api/panel/menu-items', { method: 'POST', body: fd })
    }
    showItemModal.value = false
    await loadMenu()
  } catch (e: any) {
    itemError.value = errorMessage(e, 'No se pudo guardar el producto.')
  } finally {
    savingItem.value = false
  }
}

async function deleteItem(item: any) {
  if (!confirm(`¿Eliminar "${item.name}"?`)) return
  await request(`/api/panel/menu-items/${item.id}`, { method: 'DELETE' })
  await loadMenu()
}

watch(filterSection, loadMenu)
onMounted(loadMenu)
</script>

<template>
  <PanelShell>
    <div class="space-y-6 print:hidden">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
          <h2 class="font-display text-2xl font-bold text-slate-900">Carta y Pro Shop</h2>
          <p class="text-sm text-slate-500">
            Administra los productos visibles en el menú de mesas y los equipos alquilables en cancha.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <button
            type="button"
            class="hidden items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-900 bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition"
            @click="showQrModal = true"
          >
            <Icon name="lucide:qr-code" class="w-4 h-4" />
            <span>Ver / Imprimir QR</span>
          </button>
          <button
            type="button"
            class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50"
            @click="showCatModal = true"
          >
            + Categoría
          </button>
          <button
            type="button"
            class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold"
            @click="openCreateItem"
          >
            + Producto / Ítem
          </button>
        </div>
      </div>

      <!-- Filtro de sección -->
      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border"
          :class="filterSection === '' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200'"
          @click="filterSection = ''"
        >
          Todos ({{ items.length }})
        </button>
        <button
          v-for="(label, key) in sectionLabels"
          :key="key"
          type="button"
          class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border"
          :class="filterSection === key ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200'"
          @click="filterSection = key"
        >
          {{ label }}
        </button>
      </div>

      <!-- Tabla de ítems -->
      <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
        <div v-if="loading" class="p-8 text-center text-sm text-slate-500">Cargando productos...</div>
        <div v-else-if="!items.length" class="p-8 text-center text-sm text-slate-500">No hay productos registrados.</div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
              <tr>
                <th class="px-4 py-3">Producto</th>
                <th class="px-4 py-3">Categoría</th>
                <th class="px-4 py-3">Precio USD</th>
                <th class="px-4 py-3">Stock</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3 text-right">Acciones</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="item in items" :key="item.id" class="hover:bg-slate-50/70">
                <td class="px-4 py-3">
                  <div class="flex items-center gap-3">
                    <img v-if="item.image_url" :src="item.image_url" :alt="item.name" class="w-10 h-10 rounded-lg object-cover bg-slate-100">
                    <div>
                      <p class="font-semibold text-slate-900">{{ item.name }}</p>
                      <span v-if="item.is_rental" class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">
                        Alquiler
                      </span>
                    </div>
                  </div>
                </td>
                <td class="px-4 py-3 text-xs text-slate-600">{{ item.category?.name }}</td>
                <td class="px-4 py-3 font-bold text-slate-900">${{ item.price_usd }}</td>
                <td class="px-4 py-3 text-xs text-slate-600">
                  {{ item.track_stock ? `${item.stock} und.` : 'Sin control' }}
                </td>
                <td class="px-4 py-3">
                  <span
                    class="px-2 py-0.5 rounded-full text-xs font-semibold"
                    :class="item.is_available ? 'bg-teal-100 text-teal-800' : 'bg-slate-200 text-slate-600'"
                  >
                    {{ item.is_available ? 'Disponible' : 'Pausado' }}
                  </span>
                </td>
                <td class="px-4 py-3 text-right space-x-2">
                  <button type="button" class="text-xs font-semibold text-teal-700 hover:underline" @click="openEditItem(item)">
                    Editar
                  </button>
                  <button type="button" class="text-xs font-semibold text-red-600 hover:underline" @click="deleteItem(item)">
                    Eliminar
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal Código QR Imprimible para Mesas / Recepción -->
    <div
      v-if="showQrModal"
      class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4 print:static print:bg-white print:p-0"
    >
      <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4 print:shadow-none print:max-w-sm print:mx-auto">
        <div class="flex items-center justify-between print:hidden">
          <h3 class="font-display text-lg font-bold text-slate-900">Código QR del Club</h3>
          <button type="button" class="text-slate-400 hover:text-slate-600" @click="showQrModal = false">✕</button>
        </div>

        <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-slate-100 text-xs font-bold print:hidden">
          <button
            type="button"
            class="py-2 rounded-lg transition"
            :class="qrTarget === 'menu' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600'"
            @click="qrTarget = 'menu'"
          >
            QR Carta / Menú
          </button>
          <button
            type="button"
            class="py-2 rounded-lg transition"
            :class="qrTarget === 'reservar' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600'"
            @click="qrTarget = 'reservar'"
          >
            QR Reservar Cancha
          </button>
        </div>

        <!-- Tarjeta imprimible -->
        <div
          class="rounded-2xl overflow-hidden border-2 text-center"
          :style="{ borderColor: tenant?.primary_color || '#0d9488' }"
        >
          <div class="px-6 py-5 text-white" :style="{ backgroundColor: tenant?.secondary_color || '#0f172a' }">
            <img
              v-if="(tenant as any)?.logo_url"
              :src="(tenant as any).logo_url"
              :alt="tenant?.name"
              class="h-12 w-auto mx-auto object-contain mb-2"
            >
            <p v-else class="font-display font-extrabold text-xl">{{ tenant?.name }}</p>
            <p
              class="text-xs font-bold uppercase tracking-wider mt-1"
              :style="{ color: tenant?.primary_color || '#84cc16' }"
            >
              {{ qrTarget === 'menu' ? 'Escanea para ver nuestra Carta Digital' : 'Escanea para ver horarios y reservar' }}
            </p>
          </div>
          <div class="p-6 bg-white flex flex-col items-center">
            <img
              v-if="qrImageUrl"
              :src="qrImageUrl"
              alt="Código QR"
              class="w-56 h-56 rounded-xl border border-slate-200 p-2 bg-white"
            >
            <p class="mt-3 text-[11px] text-slate-500 break-all font-mono">{{ publicMenuUrl }}</p>
          </div>
        </div>

        <div class="flex flex-wrap gap-2 print:hidden">
          <button
            type="button"
            class="flex-1 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold"
            @click="printQrCard"
          >
            Imprimir / Guardar PDF
          </button>
          <button
            type="button"
            class="flex-1 px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50"
            @click="copyQrLink"
          >
            {{ copiedQrUrl ? '¡Enlace copiado!' : 'Copiar enlace' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Categoría -->
    <div v-if="showCatModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <h3 class="font-display text-lg font-bold text-slate-900">Nueva categoría</h3>
        <form class="mt-4 space-y-3" @submit.prevent="saveCategory">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre *</label>
            <input v-model="catForm.name" required type="text" placeholder="Ej. Cocteles de autor" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Sección</label>
            <select v-model="catForm.section" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
              <option v-for="(label, key) in sectionLabels" :key="key" :value="key">{{ label }}</option>
            </select>
          </div>
          <div class="flex justify-end gap-2 pt-2">
            <button type="button" class="px-4 py-2 rounded-xl border border-slate-300 text-sm" @click="showCatModal = false">Cancelar</button>
            <button type="submit" :disabled="savingCat" class="px-4 py-2 rounded-xl bg-teal-600 text-white text-sm font-semibold">Guardar</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Producto -->
    <div v-if="showItemModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
        <h3 class="font-display text-lg font-bold text-slate-900">
          {{ editingItemId ? 'Editar producto' : 'Nuevo producto / ítem' }}
        </h3>
        <form class="mt-4 space-y-3" @submit.prevent="saveItem">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="sm:col-span-2">
              <label class="block text-xs font-semibold text-slate-700 mb-1">Categoría *</label>
              <select v-model="itemForm.menu_category_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
            <div class="sm:col-span-2">
              <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre *</label>
              <input v-model="itemForm.name" required type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Precio venta USD *</label>
              <input v-model="itemForm.price_usd" required type="number" step="0.01" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Costo USD (opcional)</label>
              <input v-model="itemForm.cost_usd" type="number" step="0.01" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Descripción</label>
            <textarea v-model="itemForm.description" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
          </div>

          <div class="grid grid-cols-2 gap-3 text-xs font-medium text-slate-700">
            <label class="flex items-center gap-2"><input v-model="itemForm.is_rental" type="checkbox"><span>Es alquiler de equipo</span></label>
            <label class="flex items-center gap-2"><input v-model="itemForm.track_stock" type="checkbox"><span>Controlar stock</span></label>
            <label class="flex items-center gap-2"><input v-model="itemForm.show_on_public_menu" type="checkbox"><span>Visible en Carta QR</span></label>
            <label class="flex items-center gap-2"><input v-model="itemForm.is_available" type="checkbox"><span>Disponible</span></label>
          </div>

          <div v-if="itemForm.track_stock">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Stock actual</label>
            <input v-model="itemForm.stock" type="number" min="0" class="w-32 rounded-xl border border-slate-300 px-3 py-1.5 text-sm">
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Foto (WebP automático)</label>
            <input type="file" accept="image/*" class="text-xs" @change="onItemImageChange">
          </div>

          <div v-if="itemError" class="text-xs text-red-600">{{ itemError }}</div>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" class="px-4 py-2 rounded-xl border border-slate-300 text-sm" @click="showItemModal = false">Cancelar</button>
            <button type="submit" :disabled="savingItem" class="px-4 py-2 rounded-xl bg-teal-600 text-white text-sm font-semibold">
              {{ savingItem ? 'Guardando...' : 'Guardar' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </PanelShell>
</template>
