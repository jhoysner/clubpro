<script setup lang="ts">
definePageMeta({
  middleware: 'auth-panel',
})

const { request } = useApi()
const { tenant } = useAuth()

const now = new Date()
const currentMonth = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`
const todayStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`

const month = ref(currentMonth)
const categoryFilter = ref('')
const search = ref('')
const loading = ref(true)
const expenses = ref<any[]>([])
const categories = ref<any[]>([])
const summary = ref({ count: 0, total_usd: '0.00' })

const showForm = ref(false)
const editingId = ref<number | null>(null)
const saving = ref(false)
const formError = ref('')

const form = reactive({
  expense_category_id: '' as string | number,
  date: todayStr,
  description: '',
  supplier: '',
  payment_method: 'cash_usd',
  currency: 'USD',
  amount: '',
  exchange_rate: '',
  reference: '',
  notes: '',
})

const showCatModal = ref(false)
const catName = ref('')
const catColor = ref('#0d9488')
const catSaving = ref(false)

const methodLabels: Record<string, string> = {
  cash_usd: 'Efectivo USD',
  cash_bs: 'Efectivo Bs',
  pago_movil: 'Pago Móvil',
  pos: 'Punto de Venta',
  zelle: 'Zelle',
  transfer: 'Transferencia',
  other: 'Otro',
}

const estimatedUsd = computed(() => {
  const amt = Number(form.amount || 0)
  if (amt <= 0) return '0.00'
  if (form.currency === 'USD') return amt.toFixed(2)
  const rate = Number(form.exchange_rate || tenant.value?.exchange_rate || 1)
  return (amt / Math.max(0.0001, rate)).toFixed(2)
})

async function loadExpenses() {
  loading.value = true
  try {
    const query: Record<string, string> = { month: month.value }
    if (categoryFilter.value) query.category_id = categoryFilter.value
    if (search.value.trim()) query.search = search.value.trim()
    const res = await request<any>('/api/panel/expenses', { query })
    expenses.value = res.expenses || []
    categories.value = res.categories || []
    summary.value = res.summary || { count: 0, total_usd: '0.00' }
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editingId.value = null
  form.expense_category_id = categories.value[0]?.id || ''
  form.date = todayStr
  form.description = ''
  form.supplier = ''
  form.payment_method = 'cash_usd'
  form.currency = 'USD'
  form.amount = ''
  form.exchange_rate = String(tenant.value?.exchange_rate || '')
  form.reference = ''
  form.notes = ''
  formError.value = ''
  showForm.value = true
}

function openEdit(exp: any) {
  editingId.value = exp.id
  form.expense_category_id = exp.expense_category_id || ''
  form.date = exp.date
  form.description = exp.description
  form.supplier = exp.supplier || ''
  form.payment_method = exp.payment_method
  form.currency = exp.currency
  form.amount = String(exp.amount)
  form.exchange_rate = String(exp.exchange_rate)
  form.reference = exp.reference || ''
  form.notes = exp.notes || ''
  formError.value = ''
  showForm.value = true
}

async function saveExpense() {
  saving.value = true
  formError.value = ''
  try {
    const payload = {
      expense_category_id: form.expense_category_id ? Number(form.expense_category_id) : null,
      date: form.date,
      description: form.description,
      supplier: form.supplier || null,
      payment_method: form.payment_method,
      currency: form.currency,
      amount: Number(form.amount),
      exchange_rate: form.exchange_rate ? Number(form.exchange_rate) : null,
      reference: form.reference || null,
      notes: form.notes || null,
    }
    if (editingId.value) {
      await request(`/api/panel/expenses/${editingId.value}`, { method: 'PUT', body: payload })
    } else {
      await request('/api/panel/expenses', { method: 'POST', body: payload })
    }
    showForm.value = false
    await loadExpenses()
  } catch (e: any) {
    formError.value = errorMessage(e, 'No se pudo guardar el gasto.')
  } finally {
    saving.value = false
  }
}

async function deleteExpense(id: number) {
  if (!confirm('¿Eliminar este gasto?')) return
  await request(`/api/panel/expenses/${id}`, { method: 'DELETE' })
  await loadExpenses()
}

async function addCategory() {
  if (!catName.value.trim()) return
  catSaving.value = true
  try {
    await request('/api/panel/expense-categories', {
      method: 'POST',
      body: { name: catName.value.trim(), color: catColor.value },
    })
    catName.value = ''
    await loadExpenses()
  } finally {
    catSaving.value = false
  }
}

async function deleteCategory(id: number) {
  if (!confirm('¿Eliminar esta categoría? Los gastos asociados quedarán sin categoría.')) return
  await request(`/api/panel/expense-categories/${id}`, { method: 'DELETE' })
  await loadExpenses()
}

watch([month, categoryFilter], loadExpenses)
onMounted(loadExpenses)
</script>

<template>
  <PanelShell>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
          <h2 class="font-display text-2xl font-bold text-slate-900">Gastos Operativos del Club</h2>
          <p class="text-sm text-slate-500">
            Control de luz/reflectores, mantenimiento de arena/canchas, compras de barra, alquiler y soporte.
          </p>
        </div>
        <div class="flex items-center gap-2">
          <button
            type="button"
            class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold"
            @click="showCatModal = true"
          >
            Categorías
          </button>
          <button
            type="button"
            class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold"
            @click="openCreate"
          >
            + Registrar gasto
          </button>
        </div>
      </div>

      <!-- Filtros y resumen -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end bg-white rounded-2xl border border-slate-200 p-4">
        <div class="lg:col-span-3">
          <label class="block text-xs font-semibold text-slate-600 mb-1">Mes</label>
          <input v-model="month" type="month" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="lg:col-span-3">
          <label class="block text-xs font-semibold text-slate-600 mb-1">Categoría</label>
          <select v-model="categoryFilter" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <option value="">Todas las categorías</option>
            <option v-for="c in categories" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
          </select>
        </div>
        <div class="lg:col-span-3">
          <label class="block text-xs font-semibold text-slate-600 mb-1">Buscar</label>
          <div class="flex gap-1.5">
            <input
              v-model="search"
              type="text"
              placeholder="Descripción o proveedor..."
              class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
              @keyup.enter="loadExpenses"
            >
            <button
              type="button"
              class="px-3 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold"
              @click="loadExpenses"
            >
              Ir
            </button>
          </div>
        </div>
        <div class="lg:col-span-3 bg-rose-50 border border-rose-200 rounded-xl px-4 py-2.5 text-right">
          <p class="text-[11px] font-semibold uppercase text-rose-700">Total Gastos ({{ summary.count }})</p>
          <p class="font-display text-2xl font-bold text-rose-700">${{ summary.total_usd }}</p>
        </div>
      </div>

      <!-- Tabla de gastos -->
      <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
        <div v-if="loading" class="p-8 text-center text-sm text-slate-500">Cargando gastos...</div>
        <div v-else-if="!expenses.length" class="p-8 text-center text-sm text-slate-500">
          No hay gastos registrados en este período.
        </div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 uppercase text-slate-500">
              <tr>
                <th class="px-4 py-3">Fecha</th>
                <th class="px-4 py-3">Categoría</th>
                <th class="px-4 py-3">Descripción / Proveedor</th>
                <th class="px-4 py-3">Método</th>
                <th class="px-4 py-3 text-right">Monto Orig.</th>
                <th class="px-4 py-3 text-right">Monto USD</th>
                <th class="px-4 py-3 text-right">Acciones</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="exp in expenses" :key="exp.id" class="hover:bg-slate-50">
                <td class="px-4 py-3 whitespace-nowrap text-slate-700 font-medium">{{ exp.date }}</td>
                <td class="px-4 py-3">
                  <span
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold text-white"
                    :style="{ backgroundColor: exp.category?.color || '#64748b' }"
                  >
                    {{ exp.category?.name || 'Sin categoría' }}
                  </span>
                </td>
                <td class="px-4 py-3">
                  <p class="font-semibold text-slate-900">{{ exp.description }}</p>
                  <p v-if="exp.supplier || exp.reference" class="text-[11px] text-slate-500">
                    {{ exp.supplier || '' }}{{ exp.supplier && exp.reference ? ' · ' : '' }}{{ exp.reference ? `Ref: ${exp.reference}` : '' }}
                  </p>
                </td>
                <td class="px-4 py-3 text-slate-600">{{ methodLabels[exp.payment_method] || exp.payment_method }}</td>
                <td class="px-4 py-3 text-right text-slate-600 whitespace-nowrap">
                  {{ exp.currency === 'VES' ? `Bs. ${exp.amount}` : `$${exp.amount}` }}
                </td>
                <td class="px-4 py-3 text-right font-bold text-rose-700 whitespace-nowrap">${{ exp.amount_usd }}</td>
                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                  <button type="button" class="text-teal-700 hover:underline font-semibold" @click="openEdit(exp)">
                    Editar
                  </button>
                  <button type="button" class="text-red-600 hover:underline font-semibold" @click="deleteExpense(exp.id)">
                    Eliminar
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Modal Crear / Editar Gasto -->
      <div v-if="showForm" class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
          <div class="flex items-center justify-between">
            <h3 class="font-display text-lg font-bold text-slate-900">
              {{ editingId ? 'Editar gasto' : 'Registrar gasto operativo' }}
            </h3>
            <button type="button" class="text-slate-400 hover:text-slate-600" @click="showForm = false">✕</button>
          </div>

          <form class="space-y-3" @submit.prevent="saveExpense">
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha *</label>
                <input v-model="form.date" required type="date" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Categoría</label>
                <select v-model="form.expense_category_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                  <option value="">Sin categoría</option>
                  <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Descripción *</label>
              <input v-model="form.description" required type="text" placeholder="Ej. Cambio de reflector LED Cancha 1" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Proveedor</label>
                <input v-model="form.supplier" type="text" placeholder="Ej. Ferretería Central" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Método de pago *</label>
                <select v-model="form.payment_method" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                  <option v-for="(label, key) in methodLabels" :key="key" :value="key">{{ label }}</option>
                </select>
              </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Moneda *</label>
                <select v-model="form.currency" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                  <option value="USD">USD ($)</option>
                  <option value="VES">Bolívares (Bs)</option>
                </select>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Monto *</label>
                <input v-model="form.amount" required type="number" step="0.01" min="0.01" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tasa BCV</label>
                <input v-model="form.exchange_rate" type="number" step="0.0001" min="0.0001" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
            </div>

            <div class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 flex items-center justify-between text-xs">
              <span class="text-slate-600">Equivalente en USD:</span>
              <span class="font-bold text-slate-900">${{ estimatedUsd }} USD</span>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Referencia</label>
                <input v-model="form.reference" type="text" placeholder="Nro. factura o pago" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Notas</label>
                <input v-model="form.notes" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
              </div>
            </div>

            <div v-if="formError" class="text-xs text-red-600">{{ formError }}</div>

            <div class="flex justify-end gap-2 pt-2">
              <button type="button" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold" @click="showForm = false">
                Cancelar
              </button>
              <button type="submit" :disabled="saving" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold">
                {{ saving ? 'Guardando...' : 'Guardar gasto' }}
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Modal Categorías -->
      <div v-if="showCatModal" class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="font-display text-lg font-bold text-slate-900">Categorías de Gastos</h3>
            <button type="button" class="text-slate-400 hover:text-slate-600" @click="showCatModal = false">✕</button>
          </div>

          <form class="flex gap-2" @submit.prevent="addCategory">
            <input v-model="catColor" type="color" class="w-10 h-10 rounded-lg border border-slate-300 p-1 cursor-pointer">
            <input v-model="catName" required type="text" placeholder="Nueva categoría..." class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" :disabled="catSaving" class="px-4 py-2 rounded-xl bg-teal-600 text-white text-xs font-bold">
              Agregar
            </button>
          </form>

          <div class="divide-y divide-slate-100 max-h-64 overflow-y-auto">
            <div v-for="c in categories" :key="c.id" class="py-2.5 flex items-center justify-between text-sm">
              <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full" :style="{ backgroundColor: c.color || '#64748b' }" />
                <span class="font-medium text-slate-800">{{ c.name }}</span>
              </div>
              <button type="button" class="text-xs text-red-600 hover:underline" @click="deleteCategory(c.id)">
                Eliminar
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </PanelShell>
</template>
