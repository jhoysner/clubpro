<script setup lang="ts">
definePageMeta({
  middleware: 'auth-panel',
})

const { request } = useApi()

const loading = ref(true)
const activeShift = ref<any>(null)
const liveSummary = ref<any>(null)
const history = ref<any[]>([])

const openingForm = reactive({
  opening_usd: '0',
  opening_bs: '0',
  opening_notes: '',
})
const openingBusy = ref(false)
const openError = ref('')

const closingForm = reactive({
  counted_cash_usd: '',
  counted_cash_bs: '',
  closing_notes: '',
})
const closingBusy = ref(false)
const closeError = ref('')

const methodLabels: Record<string, string> = {
  cash_usd: 'Efectivo USD',
  cash_bs: 'Efectivo Bs',
  pago_movil: 'Pago Móvil',
  pos: 'Punto de Venta',
  zelle: 'Zelle',
  transfer: 'Transferencia',
  other: 'Otro',
}

async function loadShifts() {
  loading.value = true
  try {
    const res = await request<any>('/api/panel/cash-shifts')
    activeShift.value = res.active_shift
    liveSummary.value = res.live_summary
    history.value = res.history || []
    if (res.live_summary) {
      closingForm.counted_cash_usd = res.live_summary.expected_cash_usd
      closingForm.counted_cash_bs = res.live_summary.expected_cash_bs
    }
  } finally {
    loading.value = false
  }
}

async function openShift() {
  openingBusy.value = true
  openError.value = ''
  try {
    await request('/api/panel/cash-shifts/open', {
      method: 'POST',
      body: {
        opening_usd: Number(openingForm.opening_usd || 0),
        opening_bs: Number(openingForm.opening_bs || 0),
        opening_notes: openingForm.opening_notes || null,
      },
    })
    openingForm.opening_notes = ''
    await loadShifts()
  } catch (e: any) {
    openError.value = errorMessage(e, 'No se pudo abrir el turno.')
  } finally {
    openingBusy.value = false
  }
}

async function closeShift() {
  if (!activeShift.value) return
  closingBusy.value = true
  closeError.value = ''
  try {
    await request(`/api/panel/cash-shifts/${activeShift.value.id}/close`, {
      method: 'POST',
      body: {
        counted_cash_usd: Number(closingForm.counted_cash_usd || 0),
        counted_cash_bs: Number(closingForm.counted_cash_bs || 0),
        closing_notes: closingForm.closing_notes || null,
      },
    })
    closingForm.closing_notes = ''
    await loadShifts()
  } catch (e: any) {
    closeError.value = errorMessage(e, 'No se pudo cerrar el turno.')
  } finally {
    closingBusy.value = false
  }
}

onMounted(loadShifts)
</script>

<template>
  <PanelShell>
    <div class="space-y-6">
      <div>
        <h2 class="font-display text-2xl font-bold text-slate-900">Arqueo de Caja por Turnos</h2>
        <p class="text-sm text-slate-500">
          Control formal de apertura, ingresos por método de pago (USD/Bs) y cierre con diferencias.
        </p>
      </div>

      <div v-if="loading" class="py-12 text-center text-sm text-slate-500">Cargando turnos de caja...</div>

      <!-- Sin turno abierto -->
      <div v-else-if="!activeShift" class="bg-white rounded-2xl border border-slate-200 p-6 max-w-xl shadow-sm">
        <h3 class="font-display text-lg font-bold text-slate-900">Abrir nuevo turno de caja</h3>
        <p class="text-xs text-slate-500 mt-1">Indica el efectivo inicial en gaveta para empezar a operar.</p>

        <form class="mt-4 space-y-4" @submit.prevent="openShift">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Fondo inicial USD</label>
              <input v-model="openingForm.opening_usd" type="number" step="0.01" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Fondo inicial Bs</label>
              <input v-model="openingForm.opening_bs" type="number" step="0.01" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Notas de apertura</label>
            <input v-model="openingForm.opening_notes" type="text" placeholder="Ej. Turno tarde" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>

          <div v-if="openError" class="text-xs text-red-600">{{ openError }}</div>

          <button type="submit" :disabled="openingBusy" class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-bold">
            {{ openingBusy ? 'Abriendo...' : 'Abrir turno ahora' }}
          </button>
        </form>
      </div>

      <!-- Turno abierto en vivo -->
      <div v-else class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs text-slate-500">Ventas del turno</p>
            <p class="mt-2 font-display text-2xl font-bold text-teal-700">${{ liveSummary?.total_sales_usd || '0.00' }}</p>
            <p class="text-xs text-slate-400 mt-1">{{ liveSummary?.orders_count || 0 }} cuentas cobradas</p>
          </div>
          <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs text-slate-500">Efectivo USD esperado</p>
            <p class="mt-2 font-display text-2xl font-bold text-slate-900">${{ liveSummary?.expected_cash_usd || '0.00' }}</p>
            <p class="text-xs text-slate-400 mt-1">Fondo inicial: ${{ activeShift.opening_usd }}</p>
          </div>
          <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs text-slate-500">Efectivo Bs esperado</p>
            <p class="mt-2 font-display text-2xl font-bold text-slate-900">Bs. {{ liveSummary?.expected_cash_bs || '0.00' }}</p>
            <p class="text-xs text-slate-400 mt-1">Fondo inicial: Bs. {{ activeShift.opening_bs }}</p>
          </div>
          <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs text-slate-500">Responsable</p>
            <p class="mt-2 font-display text-base font-bold text-slate-900">{{ activeShift.opener?.name }}</p>
            <p class="text-xs text-teal-600 font-semibold mt-1">Turno abierto</p>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
          <!-- Desglose por método -->
          <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-5">
            <h3 class="font-display font-bold text-slate-900">Ingresos por método de pago</h3>
            <div class="mt-4 divide-y divide-slate-100 text-sm">
              <div
                v-for="(label, key) in methodLabels"
                :key="key"
                class="py-2.5 flex items-center justify-between"
              >
                <span class="text-slate-700">{{ label }} ({{ liveSummary?.by_method?.[key]?.count || 0 }})</span>
                <div class="text-right">
                  <span class="font-bold text-slate-900">${{ liveSummary?.by_method?.[key]?.amount_usd || '0.00' }}</span>
                  <span v-if="['cash_bs', 'pago_movil', 'pos', 'transfer'].includes(key)" class="text-xs text-slate-500 ml-2">
                    (Bs. {{ liveSummary?.by_method?.[key]?.amount_native || '0.00' }})
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Cierre de turno -->
          <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5">
            <h3 class="font-display font-bold text-slate-900">Cerrar turno y hacer arqueo</h3>
            <form class="mt-4 space-y-3" @submit.prevent="closeShift">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Efectivo USD contado *</label>
                <input v-model="closingForm.counted_cash_usd" required type="number" step="0.01" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Efectivo Bs contado *</label>
                <input v-model="closingForm.counted_cash_bs" required type="number" step="0.01" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Notas de cierre</label>
                <textarea v-model="closingForm.closing_notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
              </div>

              <div v-if="closeError" class="text-xs text-red-600">{{ closeError }}</div>

              <button type="submit" :disabled="closingBusy" class="w-full px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold">
                {{ closingBusy ? 'Cerrando turno...' : 'Confirmar cierre de caja' }}
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- Historial de turnos cerrados -->
      <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
        <div class="px-5 py-4 border-b border-slate-200">
          <h3 class="font-display font-bold text-slate-900">Historial de turnos cerrados</h3>
        </div>
        <div v-if="!history.length" class="p-6 text-center text-sm text-slate-500">
          Aún no hay turnos cerrados registrados.
        </div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 uppercase text-slate-500">
              <tr>
                <th class="px-4 py-3">Apertura / Cierre</th>
                <th class="px-4 py-3">Responsable</th>
                <th class="px-4 py-3">Ventas USD</th>
                <th class="px-4 py-3">Dif. USD</th>
                <th class="px-4 py-3">Dif. Bs</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="s in history" :key="s.id">
                <td class="px-4 py-3 text-slate-700">
                  {{ new Date(s.opened_at).toLocaleString('es-VE') }}
                </td>
                <td class="px-4 py-3 text-slate-700">{{ s.opener?.name }}</td>
                <td class="px-4 py-3 font-bold text-slate-900">${{ s.expected_summary?.total_sales_usd || '0.00' }}</td>
                <td class="px-4 py-3 font-bold" :class="Number(s.difference_usd) < 0 ? 'text-red-600' : 'text-teal-700'">
                  ${{ s.difference_usd }}
                </td>
                <td class="px-4 py-3 font-bold" :class="Number(s.difference_bs) < 0 ? 'text-red-600' : 'text-teal-700'">
                  Bs. {{ s.difference_bs }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </PanelShell>
</template>
