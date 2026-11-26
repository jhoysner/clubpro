<script setup lang="ts">
definePageMeta({
  middleware: 'auth-panel',
})

const { request } = useApi()

function dateIso(offsetDays = 0): string {
  const d = new Date()
  d.setDate(d.getDate() + offsetDays)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

function monthStartIso(): string {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-01`
}

const periodPreset = ref<'today' | 'week' | 'month' | 'custom'>('today')
const fromDate = ref(dateIso(0))
const toDate = ref(dateIso(0))
const itemType = ref('')
const paymentMethod = ref('')
const statusFilter = ref('completed')
const search = ref('')

const loading = ref(true)
const orders = ref<any[]>([])
const summary = ref({
  count: 0,
  total_usd: '0.00',
  total_bs: '0.00',
  by_type: { court: '0.00', bar: '0.00', pro_shop: '0.00', rental: '0.00', other: '0.00' },
})

const ticketModal = ref<{ order: any; text: string } | null>(null)
const copied = ref(false)

const methodLabels: Record<string, string> = {
  cash_usd: 'Efectivo USD',
  cash_bs: 'Efectivo Bs',
  pago_movil: 'Pago Móvil',
  pos: 'Punto',
  zelle: 'Zelle',
  transfer: 'Transferencia',
  other: 'Otro',
}

const typeLabels: Record<string, string> = {
  court: 'Cancha',
  bar: 'Barra / Comida',
  pro_shop: 'Pro Shop',
  rental: 'Alquiler',
  other: 'Otro',
}

const typeColors: Record<string, string> = {
  court: 'bg-teal-100 text-teal-800',
  bar: 'bg-amber-100 text-amber-800',
  pro_shop: 'bg-blue-100 text-blue-800',
  rental: 'bg-purple-100 text-purple-800',
  other: 'bg-slate-100 text-slate-700',
}

function applyPreset(preset: 'today' | 'week' | 'month') {
  periodPreset.value = preset
  toDate.value = dateIso(0)
  if (preset === 'today') {
    fromDate.value = dateIso(0)
  } else if (preset === 'week') {
    fromDate.value = dateIso(-6)
  } else {
    fromDate.value = monthStartIso()
  }
  loadOrders()
}

async function loadOrders() {
  loading.value = true
  try {
    const query: Record<string, string> = {
      from: fromDate.value,
      to: toDate.value,
      status: statusFilter.value,
    }
    if (itemType.value) query.item_type = itemType.value
    if (paymentMethod.value) query.payment_method = paymentMethod.value
    if (search.value.trim()) query.search = search.value.trim()

    const res = await request<any>('/api/panel/orders', { query })
    orders.value = res.orders || []
    summary.value = res.summary || summary.value
  } finally {
    loading.value = false
  }
}

async function openTicket(orderId: number) {
  const res = await request<{ order: any; ticket_text: string }>(`/api/panel/orders/${orderId}`)
  ticketModal.value = { order: res.order, text: res.ticket_text }
}

async function cancelOrder(ord: any) {
  const reason = prompt(`¿Anular cuenta #${ord.number}? Indica el motivo (esto restaurará el stock):`)
  if (reason === null) return
  await request(`/api/panel/orders/${ord.id}/cancel`, {
    method: 'POST',
    body: { cancelled_reason: reason.trim() || 'Anulada desde historial de ingresos' },
  })
  await loadOrders()
}

async function copyTicket() {
  if (!ticketModal.value) return
  await navigator.clipboard.writeText(ticketModal.value.text)
  copied.value = true
  setTimeout(() => {
    copied.value = false
  }, 2000)
}

function printTicket() {
  window.print()
}

function formatDateTime(iso: string): string {
  if (!iso) return ''
  const d = new Date(iso)
  return d.toLocaleString('es-VE', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

watch([itemType, paymentMethod, statusFilter], loadOrders)
onMounted(loadOrders)
</script>

<template>
  <PanelShell>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 print:hidden">
        <div>
          <h2 class="font-display text-2xl font-bold text-slate-900">Ingresos y Ventas</h2>
          <p class="text-sm text-slate-500">
            Historial detallado de cobros por día, semana o mes, desglosado entre canchas, barra, pro shop y alquileres.
          </p>
        </div>
        <NuxtLink
          to="/panel/pos"
          class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold self-start sm:self-auto"
        >
          <Icon name="lucide:plus" class="w-4 h-4" />
          <span>Ir al POS / Cobrar</span>
        </NuxtLink>
      </div>

      <!-- KPIs -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 print:hidden">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
          <p class="text-xs text-slate-500">Total Ingresos ({{ summary.count }})</p>
          <p class="mt-1 font-display text-2xl font-bold text-teal-700">${{ summary.total_usd }}</p>
          <p class="text-[11px] text-slate-400 mt-0.5">Bs. {{ summary.total_bs }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
          <p class="text-xs text-slate-500">Canchas / Reservas</p>
          <p class="mt-1 font-display text-2xl font-bold text-slate-900">${{ summary.by_type.court }}</p>
          <p class="text-[11px] text-teal-600 mt-0.5">Alquiler de pistas</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
          <p class="text-xs text-slate-500">Resto Bar y Comidas</p>
          <p class="mt-1 font-display text-2xl font-bold text-amber-700">${{ summary.by_type.bar }}</p>
          <p class="text-[11px] text-slate-400 mt-0.5">Consumo en barra y mesas</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
          <p class="text-xs text-slate-500">Pro Shop y Alquiler Equipos</p>
          <p class="mt-1 font-display text-2xl font-bold text-blue-700">
            ${{ (Number(summary.by_type.pro_shop) + Number(summary.by_type.rental)).toFixed(2) }}
          </p>
          <p class="text-[11px] text-slate-400 mt-0.5">
            Tienda ${{ summary.by_type.pro_shop }} · Palas/Equipos ${{ summary.by_type.rental }}
          </p>
        </div>
      </div>

      <!-- Barra de filtros -->
      <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 print:hidden">
        <div class="flex flex-wrap items-center gap-2">
          <button
            type="button"
            class="px-3 py-1.5 rounded-lg text-xs font-semibold border"
            :class="periodPreset === 'today' ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-700 border-slate-200'"
            @click="applyPreset('today')"
          >
            Hoy
          </button>
          <button
            type="button"
            class="px-3 py-1.5 rounded-lg text-xs font-semibold border"
            :class="periodPreset === 'week' ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-700 border-slate-200'"
            @click="applyPreset('week')"
          >
            Últimos 7 días
          </button>
          <button
            type="button"
            class="px-3 py-1.5 rounded-lg text-xs font-semibold border"
            :class="periodPreset === 'month' ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-700 border-slate-200'"
            @click="applyPreset('month')"
          >
            Este mes
          </button>

          <div class="flex items-center gap-1.5 ml-auto flex-wrap">
            <input
              v-model="fromDate"
              type="date"
              class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs"
              @change="periodPreset = 'custom'; loadOrders()"
            >
            <span class="text-xs text-slate-400">a</span>
            <input
              v-model="toDate"
              type="date"
              class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs"
              @change="periodPreset = 'custom'; loadOrders()"
            >
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
          <select v-model="itemType" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Todos los conceptos</option>
            <option value="court">Solo Canchas</option>
            <option value="bar">Solo Barra / Comidas</option>
            <option value="pro_shop">Solo Pro Shop</option>
            <option value="rental">Solo Alquiler Equipos</option>
          </select>

          <select v-model="paymentMethod" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Todos los métodos de pago</option>
            <option v-for="(label, key) in methodLabels" :key="key" :value="key">{{ label }}</option>
          </select>

          <select v-model="statusFilter" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="completed">Solo Cobradas</option>
            <option value="open">Cuentas Abiertas</option>
            <option value="cancelled">Anuladas</option>
            <option value="all">Todos los estados</option>
          </select>

          <div class="flex gap-1.5">
            <input
              v-model="search"
              type="text"
              placeholder="Buscar cliente, cancha o #..."
              class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-xs"
              @keyup.enter="loadOrders"
            >
            <button
              type="button"
              class="px-3 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold"
              @click="loadOrders"
            >
              Ir
            </button>
          </div>
        </div>
      </div>

      <!-- Tabla de ingresos -->
      <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm print:hidden">
        <div v-if="loading" class="p-8 text-center text-sm text-slate-500">Cargando historial de ingresos...</div>
        <div v-else-if="!orders.length" class="p-8 text-center text-sm text-slate-500">
          No hay ventas o cobros registrados para los filtros seleccionados.
        </div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 uppercase text-slate-500">
              <tr>
                <th class="px-4 py-3"># / Fecha</th>
                <th class="px-4 py-3">Cancha / Cliente</th>
                <th class="px-4 py-3">Detalle de lo cobrado</th>
                <th class="px-4 py-3">Cómo pagó</th>
                <th class="px-4 py-3 text-right">Total</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3 text-right">Acciones</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="ord in orders" :key="ord.id" class="hover:bg-slate-50 align-top">
                <td class="px-4 py-3 whitespace-nowrap">
                  <p class="font-bold text-slate-900">#{{ ord.number }}</p>
                  <p class="text-[11px] text-slate-500">{{ formatDateTime(ord.date) }}</p>
                </td>
                <td class="px-4 py-3">
                  <p class="font-semibold text-slate-900">{{ ord.table_or_court_label || 'Mostrador' }}</p>
                  <p v-if="ord.booking?.code" class="text-[11px] text-amber-700 font-medium">
                    Reserva {{ ord.booking.code }}
                  </p>
                  <p v-if="ord.user?.name" class="text-[11px] text-slate-400">Cajero: {{ ord.user.name }}</p>
                </td>
                <td class="px-4 py-3 space-y-1">
                  <div v-for="it in ord.items" :key="it.id" class="flex items-center gap-1.5 flex-wrap">
                    <span
                      class="px-1.5 py-0.5 rounded text-[10px] font-bold"
                      :class="typeColors[it.item_type] || 'bg-slate-100 text-slate-700'"
                    >
                      {{ typeLabels[it.item_type] || it.item_type }}
                    </span>
                    <span class="text-slate-700">{{ it.quantity }}x {{ it.item_name }}</span>
                    <span class="text-slate-400">(${{ it.subtotal_usd }})</span>
                  </div>
                </td>
                <td class="px-4 py-3 space-y-1 whitespace-nowrap">
                  <div v-for="pay in ord.payments" :key="pay.id" class="text-[11px]">
                    <span class="font-semibold text-slate-800">{{ methodLabels[pay.method] || pay.method }}:</span>
                    <span class="text-slate-600 ml-1">
                      {{ pay.currency === 'VES' ? `Bs. ${pay.amount} ($${pay.amount_usd})` : `$${pay.amount}` }}
                    </span>
                    <span v-if="pay.reference" class="text-slate-400 ml-1">Ref: {{ pay.reference }}</span>
                  </div>
                  <span v-if="!ord.payments?.length" class="text-slate-400">Sin pago</span>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                  <p class="font-bold text-slate-900">${{ ord.total_usd }}</p>
                  <p class="text-[11px] text-slate-500">Bs. {{ ord.total_bs }}</p>
                </td>
                <td class="px-4 py-3 whitespace-nowrap">
                  <span
                    class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                    :class="
                      ord.status === 'completed'
                        ? 'bg-emerald-100 text-emerald-800'
                        : ord.status === 'open'
                          ? 'bg-amber-100 text-amber-800'
                          : 'bg-red-100 text-red-700'
                    "
                  >
                    {{ ord.status === 'completed' ? 'Cobrada' : ord.status === 'open' ? 'Abierta' : 'Anulada' }}
                  </span>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                  <button type="button" class="text-teal-700 hover:underline font-semibold" @click="openTicket(ord.id)">
                    Ticket
                  </button>
                  <button
                    v-if="ord.status !== 'cancelled'"
                    type="button"
                    class="text-red-600 hover:underline font-semibold"
                    @click="cancelOrder(ord)"
                  >
                    Anular
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Modal Ticket -->
      <div v-if="ticketModal" class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4 print:static print:bg-white print:p-0">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4 print:shadow-none print:max-w-full">
          <div class="flex items-center justify-between print:hidden">
            <h3 class="font-display text-lg font-bold text-slate-900">Ticket #{{ ticketModal.order.number }}</h3>
            <button type="button" class="text-slate-400 hover:text-slate-600" @click="ticketModal = null">✕</button>
          </div>
          <pre class="whitespace-pre-wrap text-xs bg-slate-50 border border-slate-200 rounded-xl p-4 font-mono text-slate-800">{{ ticketModal.text }}</pre>
          <div class="flex gap-2 print:hidden">
            <button type="button" class="flex-1 px-3 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold" @click="printTicket">
              Imprimir 80 mm
            </button>
            <button type="button" class="flex-1 px-3 py-2 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold" @click="copyTicket">
              {{ copied ? '¡Copiado!' : 'Copiar WhatsApp' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </PanelShell>
</template>
