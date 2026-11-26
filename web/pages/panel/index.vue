<script setup lang="ts">
import type { Tenant } from '~/types/clubpro'

definePageMeta({
  middleware: 'auth-panel',
})

const { user, tenant } = useAuth()
const { request } = useApi()

const loading = ref(true)
const saving = ref(false)
const saveMessage = ref('')
const saveError = ref('')
const summary = ref<any>(null)

const form = reactive({
  name: '',
  whatsapp: '',
  city: '',
  address: '',
  schedule_text: '',
  exchange_rate: '0',
  booking_mode: 'pre_booking_whatsapp' as Tenant['booking_mode'],
  hold_minutes: 20,
})

const bookingModeLabels: Record<string, string> = {
  whatsapp_only: 'Solo WhatsApp',
  pre_booking_whatsapp: 'Pre-reserva + WhatsApp',
  instant: 'Confirmación inmediata',
}

const featureLabels: Record<string, string> = {
  bookings: 'Canchas y Reservas',
  services: 'Servicios del Club',
  menu_bar: 'Carta Digital QR',
  pro_shop: 'Pro Shop y Alquiler',
  pos: 'POS Integrado',
  finance: 'Caja, Gastos y Nómina',
}

async function loadDashboard() {
  loading.value = true
  try {
    const res = await request<{ club: Tenant; summary: any }>('/api/panel/dashboard')
    tenant.value = res.club
    summary.value = res.summary
    form.name = res.club.name
    form.whatsapp = res.club.whatsapp || ''
    form.city = res.club.city || ''
    form.address = res.club.address || ''
    form.schedule_text = res.club.schedule_text || ''
    form.exchange_rate = String(res.club.exchange_rate || '0')
    form.booking_mode = res.club.booking_mode
    form.hold_minutes = res.club.hold_minutes
  } finally {
    loading.value = false
  }
}

async function saveClubSettings() {
  saving.value = true
  saveMessage.value = ''
  saveError.value = ''
  try {
    const res = await request<{ club: Tenant }>('/api/panel/club', {
      method: 'PUT',
      body: {
        name: form.name,
        whatsapp: form.whatsapp || null,
        city: form.city || null,
        address: form.address || null,
        schedule_text: form.schedule_text || null,
        exchange_rate: Number(form.exchange_rate || 0),
        booking_mode: form.booking_mode,
        hold_minutes: Number(form.hold_minutes || 20),
      },
    })
    tenant.value = res.club
    if (summary.value) {
      summary.value.exchange_rate = res.club.exchange_rate
      summary.value.booking_mode = res.club.booking_mode
      summary.value.hold_minutes = res.club.hold_minutes
    }
    saveMessage.value = 'Configuración del club actualizada correctamente.'
  } catch (e: any) {
    saveError.value = errorMessage(e, 'No se pudo guardar la configuración.')
  } finally {
    saving.value = false
  }
}

onMounted(loadDashboard)
</script>

<template>
  <PanelShell>
    <div v-if="loading" class="py-12 text-center text-sm text-slate-500">
      Cargando resumen del club...
    </div>

    <div v-else class="space-y-6">
      <!-- KPIs -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
          <p class="text-xs font-medium text-slate-500">Canchas contratadas</p>
          <p class="mt-2 font-display text-2xl font-bold text-slate-900">
            {{ summary?.max_courts ?? 0 }}
          </p>
          <p class="mt-1 text-xs text-slate-400">Límite de tu plan actual</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
          <p class="text-xs font-medium text-slate-500">Tasa BCV vigente</p>
          <p class="mt-2 font-display text-2xl font-bold text-teal-700">
            Bs. {{ Number(summary?.exchange_rate || 0).toFixed(2) }}
          </p>
          <p class="mt-1 text-xs text-slate-400">Referencia USD → Bs</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
          <p class="text-xs font-medium text-slate-500">Modo de reserva web</p>
          <p class="mt-2 font-display text-base font-bold text-slate-900">
            {{ bookingModeLabels[summary?.booking_mode || ''] || summary?.booking_mode }}
          </p>
          <p class="mt-1 text-xs text-slate-400">Retención: {{ summary?.hold_minutes ?? 20 }} min</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
          <p class="text-xs font-medium text-slate-500">Usuarios del club</p>
          <p class="mt-2 font-display text-2xl font-bold text-slate-900">
            {{ summary?.active_users_count ?? 0 }} / {{ summary?.users_count ?? 0 }}
          </p>
          <p class="mt-1 text-xs text-slate-400">Activos en el panel</p>
        </div>
      </div>

      <!-- Módulos activos -->
      <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <h2 class="font-display text-lg font-bold text-slate-900">Módulos habilitados</h2>
        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
          <div
            v-for="(label, key) in featureLabels"
            :key="key"
            class="flex items-center justify-between p-3.5 rounded-xl border"
            :class="summary?.features?.[key] ? 'bg-teal-50/60 border-teal-200' : 'bg-slate-50 border-slate-200 opacity-60'"
          >
            <span class="text-sm font-medium text-slate-800">{{ label }}</span>
            <span
              class="text-xs font-semibold px-2 py-0.5 rounded-full"
              :class="summary?.features?.[key] ? 'bg-teal-600 text-white' : 'bg-slate-200 text-slate-600'"
            >
              {{ summary?.features?.[key] ? 'Activo' : 'Inactivo' }}
            </span>
          </div>
        </div>
      </div>

      <!-- Configuración básica del club (solo dueño) -->
      <div v-if="user?.role === 'owner'" class="bg-white rounded-2xl border border-slate-200 p-6">
        <h2 class="font-display text-lg font-bold text-slate-900">Datos generales del club</h2>
        <p class="text-xs text-slate-500 mt-1">
          Estos datos se reflejan de inmediato en la web pública de tu club.
        </p>

        <form class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4" @submit.prevent="saveClubSettings">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre del club</label>
            <input v-model="form.name" type="text" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">WhatsApp (584XXXXXXXXX)</label>
            <input v-model="form.whatsapp" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Ciudad</label>
            <input v-model="form.city" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Horario visible</label>
            <input v-model="form.schedule_text" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>

          <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Dirección</label>
            <input v-model="form.address" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Tasa BCV (Bs por USD)</label>
            <input v-model="form.exchange_rate" type="number" step="0.0001" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Modo de reserva web</label>
            <select v-model="form.booking_mode" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
              <option value="pre_booking_whatsapp">Pre-reserva temporal + WhatsApp</option>
              <option value="whatsapp_only">Solo WhatsApp (sin bloqueo)</option>
              <option value="instant">Confirmación inmediata</option>
            </select>
          </div>

          <div class="sm:col-span-2 flex flex-wrap items-center gap-3 pt-2">
            <button
              type="submit"
              :disabled="saving"
              class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 disabled:opacity-60 text-white text-sm font-semibold transition"
            >
              {{ saving ? 'Guardando...' : 'Guardar cambios' }}
            </button>
            <span v-if="saveMessage" class="text-sm text-teal-700 font-medium">{{ saveMessage }}</span>
            <span v-if="saveError" class="text-sm text-red-600 font-medium">{{ saveError }}</span>
          </div>
        </form>
      </div>
    </div>
  </PanelShell>
</template>
