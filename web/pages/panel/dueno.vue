<script setup lang="ts">
definePageMeta({
  middleware: 'auth-panel',
})

const { request } = useApi()
const apiBase = useApiBase()
const { user } = useAuth()

const now = new Date()
const currentMonth = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`

const month = ref(currentMonth)
const loading = ref(true)
const errorMsg = ref('')
const exporting = ref(false)
const balance = ref<any>(null)

async function loadBalance() {
  loading.value = true
  errorMsg.value = ''
  try {
    balance.value = await request<any>('/api/panel/owner/balance', {
      query: { month: month.value },
    })
  } catch (e: any) {
    errorMsg.value = errorMessage(e, 'No se pudo cargar el balance mensual.')
    balance.value = null
  } finally {
    loading.value = false
  }
}

async function downloadXlsx() {
  exporting.value = true
  try {
    const res = await fetch(`${apiBase}/api/panel/owner/balance/export?month=${encodeURIComponent(month.value)}`, {
      credentials: 'include',
    })
    if (!res.ok) throw new Error('Error al exportar Excel')
    const blob = await res.blob()
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `balance_${balance.value?.club?.slug || 'club'}_${month.value}.xlsx`
    document.body.appendChild(a)
    a.click()
    a.remove()
    URL.revokeObjectURL(url)
  } catch {
    errorMsg.value = 'No se pudo descargar el archivo Excel (.xlsx).'
  } finally {
    exporting.value = false
  }
}

function printReport() {
  window.print()
}

watch(month, loadBalance)
onMounted(loadBalance)
</script>

<template>
  <PanelShell>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
          <h2 class="font-display text-2xl font-bold text-slate-900">Balance Mensual del Dueño</h2>
          <p class="text-sm text-slate-500">
            Cierre ejecutivo de ingresos (canchas + barra + pro shop), gastos operativos, nómina y flujo neto del club.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 print:hidden">
          <input v-model="month" type="month" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
          <button
            v-if="balance"
            type="button"
            :disabled="exporting"
            class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold"
            @click="downloadXlsx"
          >
            {{ exporting ? 'Generando...' : 'Exportar Excel (.xlsx)' }}
          </button>
          <button
            v-if="balance"
            type="button"
            class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold"
            @click="printReport"
          >
            Imprimir / PDF
          </button>
        </div>
      </div>

      <div v-if="user?.role !== 'owner'" class="bg-amber-50 border border-amber-200 rounded-2xl p-6 text-sm text-amber-900">
        Esta vista financiera es exclusiva para el <strong>Dueño del Club</strong>.
      </div>

      <div v-else-if="loading" class="py-12 text-center text-sm text-slate-500">
        Calculando balance mensual...
      </div>

      <div v-else-if="errorMsg" class="bg-red-50 border border-red-200 rounded-2xl p-6 text-sm text-red-700">
        {{ errorMsg }}
      </div>

      <div v-else-if="balance" class="space-y-6">
        <!-- Banner Resultado Neto -->
        <div
          class="rounded-2xl p-6 border shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4"
          :class="
            balance.summary.status === 'positive'
              ? 'bg-emerald-50 border-emerald-200'
              : 'bg-rose-50 border-rose-200'
          "
        >
          <div>
            <p class="text-xs font-bold uppercase tracking-wider" :class="balance.summary.status === 'positive' ? 'text-emerald-700' : 'text-rose-700'">
              {{ balance.summary.status === 'positive' ? 'Saldo Positivo del Mes' : 'Saldo Negativo del Mes' }} · {{ balance.month }}
            </p>
            <p class="mt-1 font-display text-4xl font-extrabold" :class="balance.summary.status === 'positive' ? 'text-emerald-900' : 'text-rose-900'">
              ${{ balance.summary.net_cash_flow_usd }} USD
            </p>
            <p class="text-xs mt-1" :class="balance.summary.status === 'positive' ? 'text-emerald-800' : 'text-rose-800'">
              Equivalente referencial: Bs. {{ balance.summary.net_cash_flow_bs }} (Tasa BCV: {{ balance.club.exchange_rate }})
            </p>
          </div>

          <div class="text-left sm:text-right text-xs space-y-1">
            <p class="text-slate-600">
              Utilidad operativa estimada (descontando costo mercancía):
              <strong class="text-slate-900">${{ balance.summary.operating_profit_usd }} USD</strong>
            </p>
            <p class="text-slate-600">
              Reservas activas del mes: <strong class="text-slate-900">{{ balance.summary.bookings_active_count }}</strong>
              (Canceladas/No-show: {{ balance.summary.bookings_cancelled_count }})
            </p>
            <p class="text-slate-600">
              Diferencias en {{ balance.summary.cash_shifts_closed }} cierres de caja:
              <strong :class="Number(balance.summary.cash_shifts_diff_usd) < 0 ? 'text-rose-700' : 'text-teal-700'">
                ${{ balance.summary.cash_shifts_diff_usd }} USD / Bs. {{ balance.summary.cash_shifts_diff_bs }}
              </strong>
            </p>
          </div>
        </div>

        <!-- KPIs principales -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs text-slate-500">Ingresos Totales POS</p>
            <p class="mt-2 font-display text-2xl font-bold text-teal-700">${{ balance.summary.total_income_usd }}</p>
            <p class="text-xs text-slate-400 mt-1">{{ balance.summary.orders_count }} cuentas cobradas</p>
          </div>
          <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs text-slate-500">Gastos Operativos</p>
            <p class="mt-2 font-display text-2xl font-bold text-rose-700">${{ balance.summary.total_expenses_usd }}</p>
            <p class="text-xs text-slate-400 mt-1">{{ balance.summary.expenses_count }} gastos registrados</p>
          </div>
          <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs text-slate-500">Nómina Pagada</p>
            <p class="mt-2 font-display text-2xl font-bold text-amber-700">${{ balance.summary.total_payroll_usd }}</p>
            <p class="text-xs text-slate-400 mt-1">{{ balance.summary.payroll_count }} recibos emitidos</p>
          </div>
          <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs text-slate-500">Utilidad Bruta Estimada</p>
            <p class="mt-2 font-display text-2xl font-bold text-slate-900">${{ balance.summary.gross_profit_usd }}</p>
            <p class="text-xs text-slate-400 mt-1">Costo mercancía: ${{ balance.summary.total_cogs_usd }}</p>
          </div>
        </div>

        <!-- Desgloses -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <!-- Ingresos por línea de negocio -->
          <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <h3 class="font-display font-bold text-slate-900">Ingresos por línea de negocio</h3>
            <div class="mt-4 divide-y divide-slate-100 text-sm">
              <div v-for="row in balance.income_by_type" :key="row.type" class="py-2.5 flex items-center justify-between">
                <span class="text-slate-700">{{ row.label }} ({{ row.quantity }})</span>
                <span class="font-bold text-slate-900">${{ row.amount_usd }}</span>
              </div>
            </div>
          </div>

          <!-- Ingresos por método de pago -->
          <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <h3 class="font-display font-bold text-slate-900">Ingresos por método de pago</h3>
            <div class="mt-4 divide-y divide-slate-100 text-sm">
              <div v-for="row in balance.income_by_method" :key="row.method" class="py-2.5 flex items-center justify-between">
                <span class="text-slate-700">{{ row.label }} ({{ row.count }})</span>
                <div class="text-right">
                  <span class="font-bold text-slate-900">${{ row.amount_usd }}</span>
                  <span v-if="['cash_bs', 'pago_movil', 'pos', 'transfer'].includes(row.method)" class="text-xs text-slate-500 ml-2">
                    (Bs. {{ row.amount_native }})
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Gastos por categoría -->
          <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <h3 class="font-display font-bold text-slate-900">Gastos por categoría</h3>
            <div v-if="!balance.expenses_by_category.length" class="py-6 text-center text-xs text-slate-500">
              Sin gastos registrados este mes.
            </div>
            <div v-else class="mt-4 divide-y divide-slate-100 text-sm">
              <div v-for="cat in balance.expenses_by_category" :key="cat.name" class="py-2.5 flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <span class="w-2.5 h-2.5 rounded-full" :style="{ backgroundColor: cat.color }" />
                  <span class="text-slate-700">{{ cat.name }} ({{ cat.count }})</span>
                </div>
                <span class="font-bold text-rose-700">${{ cat.amount_usd }}</span>
              </div>
            </div>
          </div>

          <!-- Nómina por trabajador -->
          <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <h3 class="font-display font-bold text-slate-900">Nómina por trabajador</h3>
            <div v-if="!balance.payroll_by_employee.length" class="py-6 text-center text-xs text-slate-500">
              Sin pagos de nómina registrados este mes.
            </div>
            <div v-else class="mt-4 divide-y divide-slate-100 text-sm">
              <div v-for="emp in balance.payroll_by_employee" :key="emp.employee_id" class="py-2.5 flex items-center justify-between">
                <div>
                  <p class="font-medium text-slate-800">{{ emp.name }}</p>
                  <p class="text-xs text-slate-500">{{ emp.role_title }} · {{ emp.payments_count }} pago(s)</p>
                </div>
                <span class="font-bold text-amber-800">${{ emp.total_usd }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </PanelShell>
</template>
