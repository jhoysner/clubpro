<script setup lang="ts">
definePageMeta({
  middleware: 'auth-panel',
})

const { request } = useApi()
const { tenant } = useAuth()

const now = new Date()
const currentMonth = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`
const todayStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`

const activeTab = ref<'payments' | 'employees'>('payments')
const month = ref(currentMonth)
const loading = ref(true)
const payments = ref<any[]>([])
const employees = ref<any[]>([])
const summary = ref({ count: 0, total_usd: '0.00' })

const showPayModal = ref(false)
const paySaving = ref(false)
const payError = ref('')
const payForm = reactive({
  employee_id: '' as string | number,
  paid_date: todayStr,
  period_start: '',
  period_end: '',
  base_usd: '0',
  bonuses_usd: '0',
  deductions_usd: '0',
  payment_method: 'cash_usd',
  currency: 'USD',
  exchange_rate: '',
  reference: '',
  notes: '',
})

const showEmpModal = ref(false)
const editingEmpId = ref<number | null>(null)
const empSaving = ref(false)
const empError = ref('')
const empForm = reactive({
  name: '',
  document: '',
  phone: '',
  role_title: '',
  pay_frequency: 'biweekly',
  base_salary_usd: '0',
  is_active: true,
  hired_at: todayStr,
  notes: '',
})

const receiptModal = ref<any>(null)
const copied = ref(false)

const methodLabels: Record<string, string> = {
  cash_usd: 'Efectivo USD',
  cash_bs: 'Efectivo Bs',
  pago_movil: 'Pago Móvil',
  pos: 'Punto de Venta',
  zelle: 'Zelle',
  transfer: 'Transferencia',
  other: 'Otro',
}

const frequencyLabels: Record<string, string> = {
  weekly: 'Semanal',
  biweekly: 'Quincenal',
  monthly: 'Mensual',
  per_class: 'Por clase / turno',
}

const payNetUsd = computed(() => {
  const net = Number(payForm.base_usd || 0) + Number(payForm.bonuses_usd || 0) - Number(payForm.deductions_usd || 0)
  return Math.max(0, net).toFixed(2)
})

const payAmountBs = computed(() => {
  const rate = Number(payForm.exchange_rate || tenant.value?.exchange_rate || 0)
  return (Number(payNetUsd.value) * rate).toFixed(2)
})

async function loadData() {
  loading.value = true
  try {
    const res = await request<any>('/api/panel/payroll', { query: { month: month.value } })
    payments.value = res.payments || []
    employees.value = res.employees || []
    summary.value = res.summary || { count: 0, total_usd: '0.00' }
  } finally {
    loading.value = false
  }
}

function openPayModal() {
  const firstActive = employees.value.find((e) => e.is_active) || employees.value[0]
  payForm.employee_id = firstActive?.id || ''
  payForm.base_usd = firstActive ? String(firstActive.base_salary_usd) : '0'
  payForm.bonuses_usd = '0'
  payForm.deductions_usd = '0'
  payForm.paid_date = todayStr
  payForm.period_start = ''
  payForm.period_end = ''
  payForm.payment_method = 'cash_usd'
  payForm.currency = 'USD'
  payForm.exchange_rate = String(tenant.value?.exchange_rate || '')
  payForm.reference = ''
  payForm.notes = ''
  payError.value = ''
  showPayModal.value = true
}

function onSelectEmployee() {
  const emp = employees.value.find((e) => String(e.id) === String(payForm.employee_id))
  if (emp) {
    payForm.base_usd = String(emp.base_salary_usd)
  }
}

async function savePayment() {
  paySaving.value = true
  payError.value = ''
  try {
    const res = await request<any>('/api/panel/payroll', {
      method: 'POST',
      body: {
        employee_id: Number(payForm.employee_id),
        paid_date: payForm.paid_date,
        period_start: payForm.period_start || null,
        period_end: payForm.period_end || null,
        base_usd: Number(payForm.base_usd || 0),
        bonuses_usd: Number(payForm.bonuses_usd || 0),
        deductions_usd: Number(payForm.deductions_usd || 0),
        payment_method: payForm.payment_method,
        currency: payForm.currency,
        exchange_rate: payForm.exchange_rate ? Number(payForm.exchange_rate) : null,
        reference: payForm.reference || null,
        notes: payForm.notes || null,
      },
    })
    showPayModal.value = false
    await loadData()
    receiptModal.value = { ...res.payment, receipt_text: res.receipt_text }
  } catch (e: any) {
    payError.value = errorMessage(e, 'No se pudo registrar el pago de nómina.')
  } finally {
    paySaving.value = false
  }
}

async function deletePayment(id: number) {
  if (!confirm('¿Eliminar este recibo de nómina?')) return
  await request(`/api/panel/payroll/${id}`, { method: 'DELETE' })
  await loadData()
}

function openCreateEmployee() {
  editingEmpId.value = null
  empForm.name = ''
  empForm.document = ''
  empForm.phone = ''
  empForm.role_title = ''
  empForm.pay_frequency = 'biweekly'
  empForm.base_salary_usd = '0'
  empForm.is_active = true
  empForm.hired_at = todayStr
  empForm.notes = ''
  empError.value = ''
  showEmpModal.value = true
}

function openEditEmployee(emp: any) {
  editingEmpId.value = emp.id
  empForm.name = emp.name
  empForm.document = emp.document || ''
  empForm.phone = emp.phone || ''
  empForm.role_title = emp.role_title
  empForm.pay_frequency = emp.pay_frequency
  empForm.base_salary_usd = String(emp.base_salary_usd)
  empForm.is_active = Boolean(emp.is_active)
  empForm.hired_at = emp.hired_at || ''
  empForm.notes = emp.notes || ''
  empError.value = ''
  showEmpModal.value = true
}

async function saveEmployee() {
  empSaving.value = true
  empError.value = ''
  try {
    const payload = {
      name: empForm.name,
      document: empForm.document || null,
      phone: empForm.phone || null,
      role_title: empForm.role_title,
      pay_frequency: empForm.pay_frequency,
      base_salary_usd: Number(empForm.base_salary_usd || 0),
      is_active: empForm.is_active,
      hired_at: empForm.hired_at || null,
      notes: empForm.notes || null,
    }
    if (editingEmpId.value) {
      await request(`/api/panel/employees/${editingEmpId.value}`, { method: 'PUT', body: payload })
    } else {
      await request('/api/panel/employees', { method: 'POST', body: payload })
    }
    showEmpModal.value = false
    await loadData()
  } catch (e: any) {
    empError.value = errorMessage(e, 'No se pudo guardar el trabajador.')
  } finally {
    empSaving.value = false
  }
}

async function deleteEmployee(id: number) {
  if (!confirm('¿Desactivar / eliminar este trabajador? Sus recibos previos se conservan.')) return
  await request(`/api/panel/employees/${id}`, { method: 'DELETE' })
  await loadData()
}

async function copyReceipt(text: string) {
  await navigator.clipboard.writeText(text)
  copied.value = true
  setTimeout(() => {
    copied.value = false
  }, 2000)
}

function whatsappLink(pay: any): string {
  const rawPhone = String(pay.employee?.phone || '').split(' ').join('').split('-').join('').split('+').join('')
  const encoded = encodeURIComponent(pay.receipt_text || '')
  return rawPhone ? `https://wa.me/${rawPhone}?text=${encoded}` : `https://wa.me/?text=${encoded}`
}

function printReceipt() {
  window.print()
}

watch(month, loadData)
onMounted(loadData)
</script>

<template>
  <PanelShell>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 print:hidden">
        <div>
          <h2 class="font-display text-2xl font-bold text-slate-900">Nómina y Recibos de Pago</h2>
          <p class="text-sm text-slate-500">
            Gestión de profesores de academia, cajeros, mesoneros y mantenimiento con recibos imprimibles y WhatsApp.
          </p>
        </div>
        <div class="flex items-center gap-2">
          <button
            type="button"
            class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold"
            @click="openCreateEmployee"
          >
            + Nuevo trabajador
          </button>
          <button
            type="button"
            :disabled="!employees.length"
            class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 disabled:opacity-50 text-white text-xs font-bold"
            @click="openPayModal"
          >
            + Registrar pago
          </button>
        </div>
      </div>

      <!-- Tabs + filtro mes -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 print:hidden">
        <div class="inline-flex rounded-xl bg-slate-200/70 p-1">
          <button
            type="button"
            class="px-4 py-1.5 rounded-lg text-xs font-bold transition"
            :class="activeTab === 'payments' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600'"
            @click="activeTab = 'payments'"
          >
            Recibos de Nómina ({{ summary.count }})
          </button>
          <button
            type="button"
            class="px-4 py-1.5 rounded-lg text-xs font-bold transition"
            :class="activeTab === 'employees' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600'"
            @click="activeTab = 'employees'"
          >
            Personal del Club ({{ employees.length }})
          </button>
        </div>

        <div v-if="activeTab === 'payments'" class="flex items-center gap-3">
          <input v-model="month" type="month" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm">
          <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-1.5 text-right">
            <span class="text-[11px] font-semibold text-amber-800 mr-2">Nómina del mes:</span>
            <span class="font-display font-bold text-amber-900">${{ summary.total_usd }}</span>
          </div>
        </div>
      </div>

      <!-- Tab: Pagos de Nómina -->
      <div v-if="activeTab === 'payments'" class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm print:hidden">
        <div v-if="loading" class="p-8 text-center text-sm text-slate-500">Cargando nómina...</div>
        <div v-else-if="!payments.length" class="p-8 text-center text-sm text-slate-500">
          No hay pagos de nómina registrados en este mes.
        </div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 uppercase text-slate-500">
              <tr>
                <th class="px-4 py-3">Recibo</th>
                <th class="px-4 py-3">Fecha</th>
                <th class="px-4 py-3">Trabajador</th>
                <th class="px-4 py-3">Método</th>
                <th class="px-4 py-3 text-right">Neto USD</th>
                <th class="px-4 py-3 text-right">Pagado</th>
                <th class="px-4 py-3 text-right">Acciones</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="pay in payments" :key="pay.id" class="hover:bg-slate-50">
                <td class="px-4 py-3 font-mono font-bold text-slate-900">{{ pay.receipt_number }}</td>
                <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ pay.paid_date }}</td>
                <td class="px-4 py-3">
                  <p class="font-semibold text-slate-900">{{ pay.employee?.name }}</p>
                  <p class="text-[11px] text-slate-500">{{ pay.employee?.role_title }}</p>
                </td>
                <td class="px-4 py-3 text-slate-600">{{ methodLabels[pay.payment_method] || pay.payment_method }}</td>
                <td class="px-4 py-3 text-right font-bold text-slate-900">${{ pay.total_usd }}</td>
                <td class="px-4 py-3 text-right text-slate-600 whitespace-nowrap">
                  {{ pay.currency === 'VES' ? `Bs. ${pay.amount_paid}` : `$${pay.amount_paid}` }}
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                  <button type="button" class="text-teal-700 hover:underline font-semibold" @click="receiptModal = pay">
                    Ver recibo
                  </button>
                  <button type="button" class="text-red-600 hover:underline font-semibold" @click="deletePayment(pay.id)">
                    Eliminar
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Tab: Personal -->
      <div v-if="activeTab === 'employees'" class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm print:hidden">
        <div v-if="!employees.length" class="p-8 text-center text-sm text-slate-500">
          No hay personal registrado todavía.
        </div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 uppercase text-slate-500">
              <tr>
                <th class="px-4 py-3">Nombre</th>
                <th class="px-4 py-3">Cargo</th>
                <th class="px-4 py-3">Frecuencia</th>
                <th class="px-4 py-3 text-right">Base USD</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3 text-right">Acciones</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="emp in employees" :key="emp.id" class="hover:bg-slate-50">
                <td class="px-4 py-3">
                  <p class="font-semibold text-slate-900">{{ emp.name }}</p>
                  <p class="text-[11px] text-slate-500">{{ emp.document || '' }}{{ emp.document && emp.phone ? ' · ' : '' }}{{ emp.phone || '' }}</p>
                </td>
                <td class="px-4 py-3 text-slate-700">{{ emp.role_title }}</td>
                <td class="px-4 py-3 text-slate-600">{{ frequencyLabels[emp.pay_frequency] || emp.pay_frequency }}</td>
                <td class="px-4 py-3 text-right font-bold text-slate-900">${{ emp.base_salary_usd }}</td>
                <td class="px-4 py-3">
                  <span
                    class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                    :class="emp.is_active ? 'bg-teal-100 text-teal-800' : 'bg-slate-200 text-slate-600'"
                  >
                    {{ emp.is_active ? 'Activo' : 'Inactivo' }}
                  </span>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                  <button type="button" class="text-teal-700 hover:underline font-semibold" @click="openEditEmployee(emp)">
                    Editar
                  </button>
                  <button type="button" class="text-red-600 hover:underline font-semibold" @click="deleteEmployee(emp.id)">
                    Eliminar
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Modal Registrar Pago -->
      <div v-if="showPayModal" class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4 print:hidden">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
          <div class="flex items-center justify-between">
            <h3 class="font-display text-lg font-bold text-slate-900">Emitir pago de nómina</h3>
            <button type="button" class="text-slate-400 hover:text-slate-600" @click="showPayModal = false">✕</button>
          </div>

          <form class="space-y-3" @submit.prevent="savePayment">
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Trabajador *</label>
                <select v-model="payForm.employee_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" @change="onSelectEmployee">
                  <option v-for="e in employees" :key="e.id" :value="e.id">{{ e.name }} ({{ e.role_title }})</option>
                </select>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha de pago *</label>
                <input v-model="payForm.paid_date" required type="date" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Período desde</label>
                <input v-model="payForm.period_start" type="date" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Período hasta</label>
                <input v-model="payForm.period_end" type="date" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Base USD *</label>
                <input v-model="payForm.base_usd" required type="number" step="0.01" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Bonos USD</label>
                <input v-model="payForm.bonuses_usd" type="number" step="0.01" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Deducciones USD</label>
                <input v-model="payForm.deductions_usd" type="number" step="0.01" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Método *</label>
                <select v-model="payForm.payment_method" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                  <option v-for="(label, key) in methodLabels" :key="key" :value="key">{{ label }}</option>
                </select>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Moneda *</label>
                <select v-model="payForm.currency" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                  <option value="USD">USD ($)</option>
                  <option value="VES">Bolívares (Bs)</option>
                </select>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tasa BCV</label>
                <input v-model="payForm.exchange_rate" type="number" step="0.0001" min="0.0001" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
            </div>

            <div class="rounded-xl bg-teal-50 border border-teal-200 px-3.5 py-2.5 flex items-center justify-between text-xs">
              <span class="font-semibold text-teal-900">Neto a pagar:</span>
              <div class="text-right">
                <p class="font-bold text-teal-900 text-sm">${{ payNetUsd }} USD</p>
                <p v-if="payForm.currency === 'VES'" class="text-[11px] text-teal-700">Bs. {{ payAmountBs }}</p>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Referencia</label>
                <input v-model="payForm.reference" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Notas</label>
                <input v-model="payForm.notes" type="text" placeholder="Ej. Clases privadas incluidas" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
            </div>

            <div v-if="payError" class="text-xs text-red-600">{{ payError }}</div>

            <div class="flex justify-end gap-2 pt-2">
              <button type="button" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold" @click="showPayModal = false">
                Cancelar
              </button>
              <button type="submit" :disabled="paySaving" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold">
                {{ paySaving ? 'Emitiendo...' : 'Emitir recibo' }}
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Modal Crear / Editar Empleado -->
      <div v-if="showEmpModal" class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4 print:hidden">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="font-display text-lg font-bold text-slate-900">
              {{ editingEmpId ? 'Editar trabajador' : 'Nuevo trabajador del club' }}
            </h3>
            <button type="button" class="text-slate-400 hover:text-slate-600" @click="showEmpModal = false">✕</button>
          </div>

          <form class="space-y-3" @submit.prevent="saveEmployee">
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre completo *</label>
                <input v-model="empForm.name" required type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Cargo *</label>
                <input v-model="empForm.role_title" required type="text" placeholder="Ej. Profesor de Pádel" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Cédula / Documento</label>
                <input v-model="empForm.document" type="text" placeholder="V-..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">WhatsApp / Teléfono</label>
                <input v-model="empForm.phone" type="text" placeholder="58414..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Frecuencia *</label>
                <select v-model="empForm.pay_frequency" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                  <option v-for="(label, key) in frequencyLabels" :key="key" :value="key">{{ label }}</option>
                </select>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Base USD *</label>
                <input v-model="empForm.base_salary_usd" required type="number" step="0.01" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha ingreso</label>
                <input v-model="empForm.hired_at" type="date" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
            </div>

            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
              <input v-model="empForm.is_active" type="checkbox" class="rounded">
              Trabajador activo
            </label>

            <div v-if="empError" class="text-xs text-red-600">{{ empError }}</div>

            <div class="flex justify-end gap-2 pt-2">
              <button type="button" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold" @click="showEmpModal = false">
                Cancelar
              </button>
              <button type="submit" :disabled="empSaving" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold">
                {{ empSaving ? 'Guardando...' : 'Guardar' }}
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Modal Recibo Imprimible / WhatsApp -->
      <div v-if="receiptModal" class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4 print:static print:bg-white print:p-0">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4 print:shadow-none print:max-w-full">
          <div class="flex items-center justify-between print:hidden">
            <h3 class="font-display text-lg font-bold text-slate-900">Recibo de Nómina</h3>
            <button type="button" class="text-slate-400 hover:text-slate-600" @click="receiptModal = null">✕</button>
          </div>

          <div class="border border-slate-200 rounded-xl p-4 space-y-2 text-xs">
            <div class="text-center border-b border-dashed border-slate-300 pb-2">
              <p class="font-display font-bold text-base text-slate-900">{{ tenant?.name }}</p>
              <p class="text-slate-500">COMPROBANTE DE PAGO · {{ receiptModal.receipt_number }}</p>
            </div>
            <div class="space-y-1 pt-1">
              <p><span class="text-slate-500">Trabajador:</span> <strong class="text-slate-900">{{ receiptModal.employee?.name }}</strong></p>
              <p><span class="text-slate-500">Cargo:</span> {{ receiptModal.employee?.role_title }}</p>
              <p v-if="receiptModal.employee?.document"><span class="text-slate-500">Documento:</span> {{ receiptModal.employee.document }}</p>
              <p><span class="text-slate-500">Fecha de pago:</span> {{ receiptModal.paid_date }}</p>
              <p v-if="receiptModal.period_start && receiptModal.period_end">
                <span class="text-slate-500">Período:</span> {{ receiptModal.period_start }} al {{ receiptModal.period_end }}
              </p>
            </div>
            <div class="border-t border-dashed border-slate-300 pt-2 space-y-1">
              <div class="flex justify-between">
                <span>Sueldo / Base</span>
                <span>${{ receiptModal.base_usd }}</span>
              </div>
              <div v-if="Number(receiptModal.bonuses_usd) > 0" class="flex justify-between text-teal-700">
                <span>Bonos / Clases extra</span>
                <span>+${{ receiptModal.bonuses_usd }}</span>
              </div>
              <div v-if="Number(receiptModal.deductions_usd) > 0" class="flex justify-between text-rose-700">
                <span>Deducciones</span>
                <span>-${{ receiptModal.deductions_usd }}</span>
              </div>
              <div class="flex justify-between font-bold text-sm text-slate-900 border-t border-slate-200 pt-1.5">
                <span>TOTAL NETO USD</span>
                <span>${{ receiptModal.total_usd }}</span>
              </div>
              <div v-if="receiptModal.currency === 'VES'" class="flex justify-between text-slate-600">
                <span>Pagado en Bs (BCV {{ receiptModal.exchange_rate }})</span>
                <span class="font-semibold">Bs. {{ receiptModal.amount_paid }}</span>
              </div>
              <p class="text-slate-500 pt-1">
                Método: {{ methodLabels[receiptModal.payment_method] || receiptModal.payment_method }}
                <span v-if="receiptModal.reference"> · Ref: {{ receiptModal.reference }}</span>
              </p>
              <p v-if="receiptModal.notes" class="text-slate-500">Nota: {{ receiptModal.notes }}</p>
            </div>
            <div class="pt-6 grid grid-cols-2 gap-6 text-center text-[11px] text-slate-500">
              <div class="border-t border-slate-400 pt-1">Firma Administración</div>
              <div class="border-t border-slate-400 pt-1">Firma Trabajador</div>
            </div>
          </div>

          <div class="flex flex-wrap gap-2 print:hidden">
            <button
              type="button"
              class="flex-1 px-3 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold"
              @click="printReceipt"
            >
              Imprimir / PDF
            </button>
            <button
              type="button"
              class="flex-1 px-3 py-2 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold"
              @click="copyReceipt(receiptModal.receipt_text)"
            >
              {{ copied ? '¡Copiado!' : 'Copiar texto' }}
            </button>
            <a
              :href="whatsappLink(receiptModal)"
              target="_blank"
              rel="noopener"
              class="flex-1 text-center px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold"
            >
              Enviar WhatsApp
            </a>
          </div>
        </div>
      </div>
    </div>
  </PanelShell>
</template>
