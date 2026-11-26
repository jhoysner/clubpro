<script setup lang="ts">
definePageMeta({
  middleware: 'auth-panel',
})

const route = useRoute()
const { tenant } = useAuth()
const { request } = useApi()

const loading = ref(true)
const menuItems = ref<any[]>([])
const todayBookings = ref<any[]>([])
const openOrders = ref<any[]>([])
const recentOrders = ref<any[]>([])

const catalogTab = ref<'bookings' | 'all' | 'kitchen' | 'bar' | 'pro_shop' | 'rental'>('all')
const search = ref('')

// Cuenta en edición (nueva o abierta existente)
const activeOrderId = ref<number | null>(null)
const linkedBookingId = ref<number | null>(null)
const tableLabel = ref('')
const splitPlayers = ref(1)
const discountUsd = ref(0)
const cartItems = ref<{ menu_item_id: number | null; item_name: string; item_type: string; quantity: number; unit_price_usd: number }[]>([])

// Modal de pago mixto USD / Bs
const showPayModal = ref(false)
const paying = ref(false)
const payError = ref('')
const paymentRows = ref<{ method: string; currency: 'USD' | 'VES'; amount: string; reference: string }[]>([])

// Modal ticket 80mm / WhatsApp
const ticketModal = ref<{ order: any; text: string } | null>(null)
const copiedTicket = ref(false)

const paymentMethods = [
  { key: 'cash_usd', label: 'Efectivo USD', currency: 'USD' as const },
  { key: 'zelle', label: 'Zelle (USD)', currency: 'USD' as const },
  { key: 'pago_movil', label: 'Pago Móvil (Bs)', currency: 'VES' as const },
  { key: 'pos', label: 'Punto de Venta (Bs)', currency: 'VES' as const },
  { key: 'cash_bs', label: 'Efectivo Bs', currency: 'VES' as const },
  { key: 'transfer', label: 'Transferencia (Bs)', currency: 'VES' as const },
]

const exchangeRate = computed(() => Number(tenant.value?.exchange_rate || 0))

const filteredMenu = computed(() => {
  return menuItems.value.filter((item) => {
    if (!item.is_available) return false
    if (catalogTab.value !== 'all' && catalogTab.value !== 'bookings' && item.category?.section !== catalogTab.value) {
      return false
    }
    if (search.value.trim()) {
      const q = search.value.toLowerCase()
      return item.name.toLowerCase().includes(q)
    }
    return true
  })
})

const unpaidBookings = computed(() => {
  const nowMs = Date.now()
  return todayBookings.value.filter((b) => {
    if (b.payment_status === 'paid') return false
    if (b.status === 'cancelled' || b.status === 'no_show') return false
    if (b.status === 'pending_payment' && b.hold_expires_at) {
      if (new Date(b.hold_expires_at).getTime() <= nowMs) return false
    }
    return true
  })
})

const subtotalUsd = computed(() =>
  cartItems.value.reduce((acc, i) => acc + i.unit_price_usd * i.quantity, 0),
)
const totalUsd = computed(() => Math.max(0, subtotalUsd.value - Number(discountUsd.value || 0)))
const totalBs = computed(() => totalUsd.value * exchangeRate.value)
const perPlayerUsd = computed(() => totalUsd.value / Math.max(1, Number(splitPlayers.value || 1)))
const perPlayerBs = computed(() => totalBs.value / Math.max(1, Number(splitPlayers.value || 1)))

const paidTotalUsd = computed(() =>
  paymentRows.value.reduce((acc, row) => {
    const val = Number(row.amount || 0)
    if (val <= 0) return acc
    if (row.currency === 'VES') {
      return acc + (exchangeRate.value > 0 ? val / exchangeRate.value : 0)
    }
    return acc + val
  }, 0),
)
const remainingUsd = computed(() => Math.max(0, totalUsd.value - paidTotalUsd.value))
const remainingBs = computed(() => remainingUsd.value * exchangeRate.value)

function todayIso(): string {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

async function loadPosData() {
  loading.value = true
  try {
    const [itemsRes, agendaRes, openRes, completedRes] = await Promise.all([
      request<{ items: any[] }>('/api/panel/menu-items'),
      request<{ bookings: any[] }>('/api/panel/agenda', { query: { date: todayIso() } }),
      request<{ orders: any[] }>('/api/panel/orders', { query: { status: 'open' } }),
      request<{ orders: any[] }>('/api/panel/orders', { query: { status: 'completed', date: todayIso() } }),
    ])
    menuItems.value = itemsRes.items
    todayBookings.value = agendaRes.bookings || []
    openOrders.value = openRes.orders
    recentOrders.value = completedRes.orders
  } finally {
    loading.value = false
  }
}

function resetCart() {
  activeOrderId.value = null
  linkedBookingId.value = null
  tableLabel.value = ''
  splitPlayers.value = 1
  discountUsd.value = 0
  cartItems.value = []
}

function addMenuItemToCart(item: any) {
  const existing = cartItems.value.find((c) => c.menu_item_id === item.id)
  if (existing) {
    existing.quantity++
    return
  }
  const section = item.category?.section
  const type = item.is_rental ? 'rental' : section === 'pro_shop' ? 'pro_shop' : 'bar'
  cartItems.value.push({
    menu_item_id: item.id,
    item_name: item.name,
    item_type: type,
    quantity: 1,
    unit_price_usd: Number(item.price_usd),
  })
}

function formatBookingTime(booking: any): string {
  const s = booking.starts_at ? String(booking.starts_at).slice(11, 16) : ''
  const e = booking.ends_at ? String(booking.ends_at).slice(11, 16) : ''
  return s && e ? `${s} – ${e}` : ''
}

function loadBookingIntoCart(booking: any) {
  resetCart()
  linkedBookingId.value = booking.id
  const courtName = booking.court?.name || 'Cancha'
  const timeRange = formatBookingTime(booking)
  tableLabel.value = `${courtName} · ${booking.player_name}`
  splitPlayers.value = booking.players_count || 4
  const remaining = Math.max(0, Number(booking.court_price_usd) - Number(booking.paid_usd || 0))
  if (remaining > 0) {
    cartItems.value.push({
      menu_item_id: null,
      item_name: `${courtName}${timeRange ? ` (${timeRange})` : ''} · ${booking.sport?.name || ''}`,
      item_type: 'court',
      quantity: 1,
      unit_price_usd: remaining,
    })
  }
  for (const extra of booking.extras || []) {
    cartItems.value.push({
      menu_item_id: extra.menu_item_id || null,
      item_name: extra.name,
      item_type: 'rental',
      quantity: extra.quantity,
      unit_price_usd: Number(extra.unit_price_usd),
    })
  }
}

function selectOpenOrder(order: any) {
  activeOrderId.value = order.id
  linkedBookingId.value = order.booking_id
  tableLabel.value = order.table_or_court_label || `Cuenta #${order.number}`
  splitPlayers.value = order.split_players || 1
  discountUsd.value = Number(order.discount_usd || 0)
  cartItems.value = (order.items || []).map((i: any) => ({
    menu_item_id: i.menu_item_id,
    item_name: i.item_name,
    item_type: i.item_type,
    quantity: i.quantity,
    unit_price_usd: Number(i.unit_price_usd),
  }))
}

async function saveAsOpenOrder() {
  if (!cartItems.value.length) return
  if (activeOrderId.value) {
    await request(`/api/panel/orders/${activeOrderId.value}/items`, {
      method: 'POST',
      body: {
        table_or_court_label: tableLabel.value || null,
        split_players: Number(splitPlayers.value || 1),
        discount_usd: Number(discountUsd.value || 0),
      },
    })
  } else {
    await request('/api/panel/orders', {
      method: 'POST',
      body: {
        booking_id: linkedBookingId.value,
        include_booking_charges: false,
        table_or_court_label: tableLabel.value || 'Barra',
        split_players: Number(splitPlayers.value || 1),
        discount_usd: Number(discountUsd.value || 0),
        items: cartItems.value,
      },
    })
  }
  resetCart()
  await loadPosData()
}

function openPaymentModal() {
  if (!cartItems.value.length) return
  payError.value = ''
  paymentRows.value = [
    {
      method: 'cash_usd',
      currency: 'USD',
      amount: totalUsd.value.toFixed(2),
      reference: '',
    },
  ]
  showPayModal.value = true
}

function addPaymentRow(methodKey: string) {
  const meta = paymentMethods.find((m) => m.key === methodKey) || paymentMethods[0]
  const suggested =
    meta.currency === 'VES'
      ? remainingBs.value.toFixed(2)
      : remainingUsd.value.toFixed(2)
  paymentRows.value.push({
    method: meta.key,
    currency: meta.currency,
    amount: suggested,
    reference: '',
  })
}

async function confirmPayment() {
  paying.value = true
  payError.value = ''
  const payments = paymentRows.value
    .filter((r) => Number(r.amount || 0) > 0)
    .map((r) => ({
      method: r.method,
      currency: r.currency,
      amount: Number(r.amount),
      reference: r.reference || null,
    }))

  try {
    let res: { order: any; ticket_text: string }
    if (activeOrderId.value) {
      res = await request(`/api/panel/orders/${activeOrderId.value}/pay`, {
        method: 'POST',
        body: {
          split_players: Number(splitPlayers.value || 1),
          discount_usd: Number(discountUsd.value || 0),
          payments,
        },
      })
    } else {
      res = await request('/api/panel/orders', {
        method: 'POST',
        body: {
          booking_id: linkedBookingId.value,
          include_booking_charges: false,
          table_or_court_label: tableLabel.value || 'Barra',
          split_players: Number(splitPlayers.value || 1),
          discount_usd: Number(discountUsd.value || 0),
          items: cartItems.value,
          payments,
        },
      })
    }

    showPayModal.value = false
    ticketModal.value = { order: res.order, text: res.ticket_text }
    resetCart()
    await loadPosData()
  } catch (e: any) {
    payError.value = errorMessage(e, 'No se pudo procesar el cobro.')
  } finally {
    paying.value = false
  }
}

async function copyTicketText() {
  if (!ticketModal.value || typeof navigator === 'undefined' || !navigator.clipboard) return
  await navigator.clipboard.writeText(ticketModal.value.text)
  copiedTicket.value = true
  setTimeout(() => {
    copiedTicket.value = false
  }, 2500)
}

function printTicket() {
  if (import.meta.client) window.print()
}

onMounted(async () => {
  await loadPosData()
  const bookingIdParam = Number(route.query.booking_id || 0)
  if (bookingIdParam > 0) {
    const target = unpaidBookings.value.find((b) => Number(b.id) === bookingIdParam)
    if (target) {
      catalogTab.value = 'bookings'
      loadBookingIntoCart(target)
    }
  }
})
</script>

<template>
  <PanelShell>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start print:hidden">
      <!-- Izquierda: Catálogo y reservas por cobrar -->
      <div class="lg:col-span-7 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="font-display text-2xl font-bold text-slate-900">POS Cancha + Barra</h2>
          <input
            v-model="search"
            type="search"
            placeholder="Buscar producto..."
            class="w-full sm:w-56 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm"
          >
        </div>

        <!-- Tabs catálogo -->
        <div class="flex gap-2 overflow-x-auto pb-1">
          <button
            type="button"
            class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border whitespace-nowrap"
            :class="catalogTab === 'bookings' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-slate-700 border-slate-200'"
            @click="catalogTab = 'bookings'"
          >
            Reservas por cobrar ({{ unpaidBookings.length }})
          </button>
          <button
            v-for="t in [
              { key: 'all', label: 'Todo Menú' },
              { key: 'kitchen', label: 'Cocina' },
              { key: 'bar', label: 'Barra' },
              { key: 'pro_shop', label: 'Pro Shop' },
              { key: 'rental', label: 'Alquiler' },
            ]"
            :key="t.key"
            type="button"
            class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border whitespace-nowrap"
            :class="catalogTab === t.key ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200'"
            @click="catalogTab = t.key as any"
          >
            {{ t.label }}
          </button>
        </div>

        <div v-if="loading" class="py-12 text-center text-sm text-slate-500">Cargando catálogo POS...</div>

        <!-- Reservas de hoy por cobrar -->
        <div v-else-if="catalogTab === 'bookings'" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div v-if="!unpaidBookings.length" class="sm:col-span-2 bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            Todas las reservas de hoy están pagadas.
          </div>
          <button
            v-for="b in unpaidBookings"
            :key="b.id"
            type="button"
            class="rounded-2xl border p-4 text-left shadow-sm transition"
            :class="
              linkedBookingId === b.id
                ? 'bg-teal-50 border-teal-600 ring-2 ring-teal-500/30'
                : 'bg-white border-amber-200 hover:border-amber-400'
            "
            @click="loadBookingIntoCart(b)"
          >
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold" :class="linkedBookingId === b.id ? 'text-teal-700' : 'text-amber-700'">
                {{ b.code }} {{ linkedBookingId === b.id ? '· En cuenta ✓' : '' }}
              </span>
              <span class="text-sm font-extrabold text-slate-900">${{ b.total_usd }}</span>
            </div>
            <p class="mt-1 font-bold text-slate-900">{{ b.player_name }}</p>
            <p class="text-xs text-slate-600">{{ b.court?.name }} · {{ b.sport?.name }}</p>
            <p v-if="formatBookingTime(b)" class="mt-1 text-[11px] font-semibold text-slate-500">
              Horario: {{ formatBookingTime(b) }}
            </p>
          </button>
        </div>

        <!-- Grid productos -->
        <div v-else class="grid grid-cols-2 sm:grid-cols-3 gap-3">
          <button
            v-for="item in filteredMenu"
            :key="item.id"
            type="button"
            class="bg-white rounded-2xl border border-slate-200 hover:border-teal-400 hover:bg-teal-50/30 p-3.5 text-left shadow-sm transition flex flex-col justify-between"
            @click="addMenuItemToCart(item)"
          >
            <div>
              <p class="font-semibold text-sm text-slate-900 leading-snug">{{ item.name }}</p>
              <p class="text-[11px] text-slate-500 mt-0.5">{{ item.category?.name }}</p>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
              <span class="font-display font-extrabold text-teal-700">${{ item.price_usd }}</span>
              <span v-if="item.track_stock" class="text-[10px] text-slate-400">Stock: {{ item.stock }}</span>
            </div>
          </button>
        </div>

        <!-- Ventas cobradas hoy -->
        <div v-if="recentOrders.length" class="bg-white rounded-2xl border border-slate-200 p-4">
          <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
            Cobros completados hoy ({{ recentOrders.length }})
          </p>
          <div class="space-y-2">
            <div
              v-for="ord in recentOrders.slice(0, 5)"
              :key="ord.id"
              class="flex items-center justify-between text-xs border-b border-slate-100 pb-2 last:border-0"
            >
              <div>
                <span class="font-bold text-slate-900">#{{ ord.number }}</span>
                <span class="text-slate-500 ml-2">{{ ord.table_or_court_label || 'Barra' }}</span>
              </div>
              <span class="font-bold text-teal-700">${{ ord.total_usd }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Derecha: Cuentas abiertas + Ticket actual -->
      <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-6">
        <!-- Cuentas abiertas -->
        <div v-if="openOrders.length" class="bg-white rounded-2xl border border-slate-200 p-4">
          <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
            Cuentas abiertas ({{ openOrders.length }})
          </p>
          <div class="flex flex-wrap gap-2">
            <button
              v-for="ord in openOrders"
              :key="ord.id"
              type="button"
              class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition"
              :class="activeOrderId === ord.id ? 'bg-teal-600 text-white border-teal-600' : 'bg-slate-50 text-slate-800 border-slate-200 hover:border-teal-300'"
              @click="selectOpenOrder(ord)"
            >
              #{{ ord.number }} {{ ord.table_or_court_label || 'Mesa' }} (${{ ord.total_usd }})
            </button>
          </div>
        </div>

        <!-- Cuenta actual -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-slate-900">
              {{ activeOrderId ? 'Cuenta abierta' : 'Nueva cuenta' }}
            </h3>
            <button
              v-if="cartItems.length || activeOrderId"
              type="button"
              class="text-xs text-slate-500 hover:text-slate-800"
              @click="resetCart"
            >
              Limpiar
            </button>
          </div>

          <input
            v-model="tableLabel"
            type="text"
            placeholder="Cancha o mesa (ej. Cancha Arena 1, Mesa 4)"
            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
          >

          <div v-if="!cartItems.length" class="py-8 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl">
            Agrega productos del menú o selecciona una reserva por cobrar.
          </div>

          <div v-else class="space-y-2 max-h-60 overflow-y-auto pr-1">
            <div
              v-for="(item, idx) in cartItems"
              :key="idx"
              class="flex items-center justify-between gap-2 text-xs border-b border-slate-100 pb-2"
            >
              <div class="min-w-0 flex-1">
                <p class="font-semibold text-slate-900 truncate">{{ item.item_name }}</p>
                <p class="text-slate-500">${{ item.unit_price_usd.toFixed(2) }} c/u</p>
              </div>
              <div v-if="item.item_type === 'court'" class="flex items-center gap-1.5">
                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">
                  Reserva
                </span>
                <button
                  type="button"
                  title="Quitar reserva"
                  class="w-6 h-6 rounded bg-slate-100 hover:bg-red-100 text-slate-500 hover:text-red-600 font-bold"
                  @click="cartItems.splice(idx, 1); linkedBookingId = null"
                >
                  ✕
                </button>
              </div>
              <div v-else class="flex items-center gap-1.5">
                <button
                  type="button"
                  class="w-6 h-6 rounded bg-slate-100 font-bold"
                  @click="item.quantity > 1 ? item.quantity-- : cartItems.splice(idx, 1)"
                >
                  -
                </button>
                <span class="w-5 text-center font-bold">{{ item.quantity }}</span>
                <button
                  type="button"
                  class="w-6 h-6 rounded bg-slate-100 font-bold"
                  @click="item.quantity++"
                >
                  +
                </button>
              </div>
              <span class="font-bold text-slate-900 w-14 text-right">
                ${{ (item.unit_price_usd * item.quantity).toFixed(2) }}
              </span>
            </div>
          </div>

          <!-- División entre jugadores y descuento -->
          <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-100">
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Dividir entre jugadores</label>
              <input v-model="splitPlayers" type="number" min="1" max="20" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
            </div>
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Descuento USD</label>
              <input v-model="discountUsd" type="number" step="0.01" min="0" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
            </div>
          </div>

          <!-- Totales -->
          <div class="rounded-xl bg-slate-900 text-white p-4 space-y-1">
            <div class="flex justify-between items-baseline">
              <span class="text-xs text-slate-300">TOTAL USD</span>
              <span class="font-display text-2xl font-extrabold">${{ totalUsd.toFixed(2) }}</span>
            </div>
            <div v-if="exchangeRate > 0" class="flex justify-between text-xs text-teal-300 font-semibold">
              <span>Equivalente Bs (BCV)</span>
              <span>Bs. {{ totalBs.toFixed(2) }}</span>
            </div>
            <div v-if="splitPlayers > 1" class="pt-2 mt-2 border-t border-white/10 text-xs text-amber-300 font-semibold flex justify-between">
              <span>Por jugador ({{ splitPlayers }}):</span>
              <span>${{ perPlayerUsd.toFixed(2) }} · Bs. {{ perPlayerBs.toFixed(2) }}</span>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-2">
            <button
              type="button"
              :disabled="!cartItems.length"
              class="px-3 py-2.5 rounded-xl border border-slate-300 hover:bg-slate-50 disabled:opacity-50 text-slate-800 text-xs font-bold transition"
              @click="saveAsOpenOrder"
            >
              Dejar abierta
            </button>
            <button
              type="button"
              :disabled="!cartItems.length"
              class="px-3 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 disabled:opacity-50 text-white text-sm font-bold transition"
              @click="openPaymentModal"
            >
              Cobrar cuenta
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Pagos Mixtos USD / Bs -->
    <div v-if="showPayModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4 print:hidden">
      <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between">
          <h3 class="font-display text-lg font-bold text-slate-900">Cobro mixto USD / Bs</h3>
          <button type="button" class="text-slate-400 hover:text-slate-600" @click="showPayModal = false">
            <Icon name="lucide:x" class="w-5 h-5" />
          </button>
        </div>

        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 flex items-center justify-between text-sm">
          <span>Total a cobrar: <strong>${{ totalUsd.toFixed(2) }}</strong></span>
          <span class="text-xs font-bold" :class="remainingUsd <= 0.01 ? 'text-teal-700' : 'text-amber-700'">
            {{ remainingUsd <= 0.01 ? 'Cubierto' : `Falta: $${remainingUsd.toFixed(2)} (Bs. ${remainingBs.toFixed(2)})` }}
          </span>
        </div>

        <div class="space-y-2">
          <div
            v-for="(row, idx) in paymentRows"
            :key="idx"
            class="grid grid-cols-12 gap-2 items-center"
          >
            <select
              v-model="row.method"
              class="col-span-5 rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs"
              @change="row.currency = paymentMethods.find((m) => m.key === row.method)?.currency || 'USD'"
            >
              <option v-for="m in paymentMethods" :key="m.key" :value="m.key">{{ m.label }}</option>
            </select>
            <input
              v-model="row.amount"
              type="number"
              step="0.01"
              min="0"
              class="col-span-3 rounded-xl border border-slate-300 px-2.5 py-2 text-xs font-bold"
            >
            <input
              v-model="row.reference"
              type="text"
              placeholder="Ref."
              class="col-span-3 rounded-xl border border-slate-300 px-2 py-2 text-xs"
            >
            <button
              type="button"
              class="col-span-1 text-red-500 hover:text-red-700 text-xs font-bold"
              @click="paymentRows.splice(idx, 1)"
            >
              ×
            </button>
          </div>
        </div>

        <div class="flex flex-wrap gap-1.5">
          <button
            v-for="m in paymentMethods"
            :key="m.key"
            type="button"
            class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-semibold text-slate-700"
            @click="addPaymentRow(m.key)"
          >
            + {{ m.label }}
          </button>
        </div>

        <div v-if="payError" class="rounded-xl bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700">
          {{ payError }}
        </div>

        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="px-4 py-2 rounded-xl border border-slate-300 text-sm" @click="showPayModal = false">
            Cancelar
          </button>
          <button
            type="button"
            :disabled="paying"
            class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-bold"
            @click="confirmPayment"
          >
            {{ paying ? 'Registrando...' : 'Confirmar cobro' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Ticket 80mm / WhatsApp -->
    <div v-if="ticketModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4 print:static print:bg-white print:p-0">
      <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl space-y-4 print:shadow-none print:max-w-none print:p-2">
        <div class="flex items-center justify-between print:hidden">
          <h3 class="font-display font-bold text-slate-900">Ticket #{{ ticketModal.order.number }}</h3>
          <button type="button" class="text-slate-400 hover:text-slate-600" @click="ticketModal = null">
            <Icon name="lucide:x" class="w-5 h-5" />
          </button>
        </div>

        <pre class="whitespace-pre-wrap text-xs font-mono bg-slate-50 border border-slate-200 rounded-xl p-4 text-slate-800 print:bg-white print:border-0 print:p-0">{{ ticketModal.text }}</pre>

        <div class="grid grid-cols-2 gap-2 print:hidden">
          <button
            type="button"
            class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-800 hover:bg-slate-50"
            @click="printTicket"
          >
            Imprimir 80mm
          </button>
          <button
            type="button"
            class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold"
            @click="copyTicketText"
          >
            {{ copiedTicket ? '¡Copiado!' : 'Copiar WhatsApp' }}
          </button>
        </div>
      </div>
    </div>
  </PanelShell>
</template>
