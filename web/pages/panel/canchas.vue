<script setup lang="ts">
import type { CourtModel, SportModel } from '~/types/clubpro'

definePageMeta({
  middleware: 'auth-panel',
})

const { tenant } = useAuth()
const { request } = useApi()

const activeTab = ref<'courts' | 'sports'>('courts')
const loading = ref(true)
const sports = ref<SportModel[]>([])
const courts = ref<CourtModel[]>([])

// Modal Deporte
const showSportModal = ref(false)
const editingSportId = ref<number | null>(null)
const savingSport = ref(false)
const sportError = ref('')
const sportForm = reactive({
  name: '',
  color: '#0d9488',
  default_slot_minutes: 60,
  is_active: true,
})
const sportImageFile = ref<File | null>(null)
const sportImagePreview = ref<string | null>(null)

// Modal Cancha
const showCourtModal = ref(false)
const editingCourtId = ref<number | null>(null)
const savingCourt = ref(false)
const courtError = ref('')

interface CourtSportDraft {
  enabled: boolean
  sport_id: number
  sport_name: string
  price_usd: string
  night_start_time: string
  night_price_usd: string
  weekend_price_usd: string
}

const courtForm = reactive({
  name: '',
  surface_type: 'arena',
  description: '',
  is_indoor: false,
  has_lighting: true,
  open_time: '07:00',
  close_time: '23:00',
  slot_minutes: 60,
  is_active: true,
  sports: [] as CourtSportDraft[],
})

const surfaceLabels: Record<string, string> = {
  cristal_cesped: 'Cristal y césped',
  arena: 'Arena profesional',
  piso_tablon: 'Tabloncillo / Piso',
  cemento: 'Cemento / Acrílico',
  grama_sintetica: 'Grama sintética',
  otro: 'Otro',
}

async function loadData() {
  loading.value = true
  try {
    const [sportsRes, courtsRes] = await Promise.all([
      request<{ sports: SportModel[] }>('/api/panel/sports'),
      request<{ courts: CourtModel[] }>('/api/panel/courts'),
    ])
    sports.value = sportsRes.sports
    courts.value = courtsRes.courts
  } finally {
    loading.value = false
  }
}

function openCreateSport() {
  editingSportId.value = null
  sportError.value = ''
  sportImageFile.value = null
  sportImagePreview.value = null
  Object.assign(sportForm, {
    name: '',
    color: '#0d9488',
    default_slot_minutes: 60,
    is_active: true,
  })
  showSportModal.value = true
}

function openEditSport(sport: any) {
  editingSportId.value = sport.id
  sportError.value = ''
  sportImageFile.value = null
  sportImagePreview.value = sport.image_url || null
  Object.assign(sportForm, {
    name: sport.name,
    color: sport.color || '#0d9488',
    default_slot_minutes: sport.default_slot_minutes,
    is_active: sport.is_active,
  })
  showSportModal.value = true
}

function onSportImageChange(e: Event) {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0] || null
  sportImageFile.value = file
  sportImagePreview.value = file ? URL.createObjectURL(file) : null
}

async function saveSport() {
  savingSport.value = true
  sportError.value = ''
  try {
    const fd = new FormData()
    fd.append('name', sportForm.name)
    fd.append('color', sportForm.color)
    fd.append('default_slot_minutes', String(sportForm.default_slot_minutes))
    fd.append('is_active', sportForm.is_active ? '1' : '0')
    if (sportImageFile.value) {
      fd.append('image', sportImageFile.value)
    }

    if (editingSportId.value) {
      await request(`/api/panel/sports/${editingSportId.value}`, {
        method: 'POST',
        body: fd,
      })
    } else {
      await request('/api/panel/sports', {
        method: 'POST',
        body: fd,
      })
    }
    showSportModal.value = false
    await loadData()
  } catch (e: any) {
    sportError.value = errorMessage(e, 'No se pudo guardar el deporte.')
  } finally {
    savingSport.value = false
  }
}

async function deleteSport(sport: SportModel) {
  if (!confirm(`¿Eliminar el deporte "${sport.name}"?`)) return
  await request(`/api/panel/sports/${sport.id}`, { method: 'DELETE' })
  await loadData()
}

function buildCourtSportsDraft(existingCourt?: CourtModel): CourtSportDraft[] {
  return sports.value.map((sport) => {
    const pivot = existingCourt?.court_sports?.find((cs) => cs.sport_id === sport.id)
    return {
      enabled: Boolean(pivot && pivot.is_active),
      sport_id: sport.id,
      sport_name: sport.name,
      price_usd: pivot ? String(pivot.price_usd) : '10.00',
      night_start_time: pivot?.night_start_time ? pivot.night_start_time.slice(0, 5) : '18:00',
      night_price_usd: pivot?.night_price_usd ? String(pivot.night_price_usd) : '',
      weekend_price_usd: pivot?.weekend_price_usd ? String(pivot.weekend_price_usd) : '',
    }
  })
}

function openCreateCourt() {
  editingCourtId.value = null
  courtError.value = ''
  Object.assign(courtForm, {
    name: '',
    surface_type: 'arena',
    description: '',
    is_indoor: false,
    has_lighting: true,
    open_time: '07:00',
    close_time: '23:00',
    slot_minutes: 60,
    is_active: true,
    sports: buildCourtSportsDraft(),
  })
  showCourtModal.value = true
}

function openEditCourt(court: CourtModel) {
  editingCourtId.value = court.id
  courtError.value = ''
  Object.assign(courtForm, {
    name: court.name,
    surface_type: court.surface_type,
    description: court.description || '',
    is_indoor: court.is_indoor,
    has_lighting: court.has_lighting,
    open_time: court.open_time.slice(0, 5),
    close_time: court.close_time.slice(0, 5),
    slot_minutes: court.slot_minutes,
    is_active: court.is_active,
    sports: buildCourtSportsDraft(court),
  })
  showCourtModal.value = true
}

async function saveCourt() {
  savingCourt.value = true
  courtError.value = ''
  const payload = {
    name: courtForm.name,
    surface_type: courtForm.surface_type,
    description: courtForm.description || null,
    is_indoor: courtForm.is_indoor,
    has_lighting: courtForm.has_lighting,
    open_time: courtForm.open_time,
    close_time: courtForm.close_time,
    slot_minutes: Number(courtForm.slot_minutes),
    is_active: courtForm.is_active,
    sports: courtForm.sports
      .filter((s) => s.enabled)
      .map((s) => ({
        sport_id: s.sport_id,
        price_usd: Number(s.price_usd || 0),
        night_start_time: s.night_price_usd ? s.night_start_time || '18:00' : null,
        night_price_usd: s.night_price_usd ? Number(s.night_price_usd) : null,
        weekend_price_usd: s.weekend_price_usd ? Number(s.weekend_price_usd) : null,
        is_active: true,
      })),
  }

  try {
    if (editingCourtId.value) {
      await request(`/api/panel/courts/${editingCourtId.value}`, {
        method: 'PUT',
        body: payload,
      })
    } else {
      await request('/api/panel/courts', {
        method: 'POST',
        body: payload,
      })
    }
    showCourtModal.value = false
    await loadData()
  } catch (e: any) {
    courtError.value = errorMessage(e, 'No se pudo guardar la cancha.')
  } finally {
    savingCourt.value = false
  }
}

async function deleteCourt(court: CourtModel) {
  if (!confirm(`¿Eliminar la cancha "${court.name}"?`)) return
  await request(`/api/panel/courts/${court.id}`, { method: 'DELETE' })
  await loadData()
}

onMounted(loadData)
</script>

<template>
  <PanelShell>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h2 class="font-display text-2xl font-bold text-slate-900">Deportes y Canchas</h2>
          <p class="text-sm text-slate-500">
            Asigna varios deportes a una misma cancha física con tarifas diurnas, nocturnas y de fin de semana.
          </p>
        </div>

        <div class="flex items-center gap-2">
          <button
            type="button"
            class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700 transition"
            @click="openCreateSport"
          >
            + Deporte
          </button>
          <button
            type="button"
            class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold transition"
            @click="openCreateCourt"
          >
            + Nueva Cancha ({{ courts.length }}/{{ tenant?.max_courts ?? 6 }})
          </button>
        </div>
      </div>

      <!-- Tabs -->
      <div class="flex items-center gap-2 border-b border-slate-200">
        <button
          type="button"
          class="px-4 py-2.5 text-sm font-semibold border-b-2 transition"
          :class="activeTab === 'courts' ? 'border-teal-600 text-teal-700' : 'border-transparent text-slate-500 hover:text-slate-800'"
          @click="activeTab = 'courts'"
        >
          Canchas físicas ({{ courts.length }})
        </button>
        <button
          type="button"
          class="px-4 py-2.5 text-sm font-semibold border-b-2 transition"
          :class="activeTab === 'sports' ? 'border-teal-600 text-teal-700' : 'border-transparent text-slate-500 hover:text-slate-800'"
          @click="activeTab = 'sports'"
        >
          Deportes ({{ sports.length }})
        </button>
      </div>

      <div v-if="loading" class="py-12 text-center text-sm text-slate-500">
        Cargando configuración deportiva...
      </div>

      <!-- Tab Canchas -->
      <div v-else-if="activeTab === 'courts'" class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div
          v-for="court in courts"
          :key="court.id"
          class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between gap-4"
        >
          <div>
            <div class="flex items-start justify-between gap-3">
              <div>
                <h3 class="font-display font-bold text-lg text-slate-900">{{ court.name }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                  {{ surfaceLabels[court.surface_type] || court.surface_type }} ·
                  {{ court.open_time.slice(0, 5) }} – {{ court.close_time.slice(0, 5) }} ·
                  Bloques de {{ court.slot_minutes }} min
                </p>
              </div>
              <span
                class="px-2.5 py-0.5 rounded-full text-xs font-semibold"
                :class="court.is_active ? 'bg-teal-100 text-teal-800' : 'bg-slate-200 text-slate-600'"
              >
                {{ court.is_active ? 'Activa' : 'Inactiva' }}
              </span>
            </div>

            <div class="mt-3 flex flex-wrap gap-1.5 text-xs">
              <span v-if="court.is_indoor" class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-medium">Techada</span>
              <span v-if="court.has_lighting" class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 font-medium">Iluminación</span>
            </div>

            <div class="mt-4 space-y-2">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                Deportes y tarifas habilitadas
              </p>
              <div v-if="court.court_sports?.length" class="space-y-1.5">
                <div
                  v-for="cs in court.court_sports"
                  :key="cs.id"
                  class="flex items-center justify-between text-xs bg-slate-50 border border-slate-100 rounded-xl px-3 py-2"
                >
                  <div class="flex items-center gap-2 font-semibold text-slate-800">
                    <span class="w-2.5 h-2.5 rounded-full" :style="{ backgroundColor: cs.sport?.color || '#0d9488' }" />
                    <span>{{ cs.sport?.name }}</span>
                  </div>
                  <div class="text-slate-600">
                    <strong class="text-slate-900">${{ cs.price_usd }}</strong>
                    <span v-if="cs.night_price_usd"> · Noche ${{ cs.night_price_usd }}</span>
                    <span v-if="cs.weekend_price_usd"> · FinSem ${{ cs.weekend_price_usd }}</span>
                  </div>
                </div>
              </div>
              <p v-else class="text-xs text-amber-600">Sin deportes asignados todavía.</p>
            </div>
          </div>

          <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-700"
              @click="openEditCourt(court)"
            >
              Editar cancha y tarifas
            </button>
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg border border-red-200 hover:bg-red-50 text-xs font-semibold text-red-600"
              @click="deleteCourt(court)"
            >
              Eliminar
            </button>
          </div>
        </div>
      </div>

      <!-- Tab Deportes -->
      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div
          v-for="sport in sports"
          :key="sport.id"
          class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm flex flex-col justify-between"
        >
          <div>
            <div v-if="(sport as any).image_url" class="h-32 bg-slate-900 overflow-hidden relative">
              <img :src="(sport as any).image_url" :alt="sport.name" class="w-full h-full object-cover">
              <span
                class="absolute top-2 right-2 text-[11px] font-semibold px-2 py-0.5 rounded-full"
                :class="sport.is_active ? 'bg-teal-100 text-teal-800' : 'bg-slate-200 text-slate-600'"
              >
                {{ sport.is_active ? 'Activo' : 'Inactivo' }}
              </span>
            </div>
            <div class="p-4">
              <div v-if="!(sport as any).image_url" class="flex items-center justify-between mb-3">
                <div
                  class="w-10 h-10 rounded-xl flex items-center justify-center text-white"
                  :style="{ backgroundColor: sport.color || '#0d9488' }"
                >
                  <Icon name="lucide:trophy" class="w-5 h-5" />
                </div>
                <span
                  class="text-xs font-semibold px-2 py-0.5 rounded-full"
                  :class="sport.is_active ? 'bg-teal-100 text-teal-800' : 'bg-slate-200 text-slate-600'"
                >
                  {{ sport.is_active ? 'Activo' : 'Inactivo' }}
                </span>
              </div>
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="{ backgroundColor: sport.color || '#0d9488' }" />
                <h3 class="font-display font-bold text-slate-900">{{ sport.name }}</h3>
              </div>
              <p class="text-xs text-slate-500 mt-1">
                Bloque sugerido: {{ sport.default_slot_minutes }} min · {{ sport.courts_count ?? 0 }} canchas
              </p>
            </div>
          </div>

          <div class="px-4 pb-4 flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50"
              @click="openEditSport(sport)"
            >
              Editar
            </button>
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg border border-red-200 text-xs font-semibold text-red-600 hover:bg-red-50"
              @click="deleteSport(sport)"
            >
              Eliminar
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Deporte -->
    <div v-if="showSportModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <h3 class="font-display text-lg font-bold text-slate-900">
          {{ editingSportId ? 'Editar deporte' : 'Nuevo deporte' }}
        </h3>

        <form class="mt-4 space-y-4" @submit.prevent="saveSport">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre *</label>
            <input v-model="sportForm.name" required type="text" placeholder="Ej. Pádel, Pickleball" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Color</label>
              <input v-model="sportForm.color" type="color" class="w-full h-10 rounded-xl border border-slate-300 px-1 py-1">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Bloque (min)</label>
              <select v-model="sportForm.default_slot_minutes" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option :value="30">30 min</option>
                <option :value="45">45 min</option>
                <option :value="60">60 min</option>
                <option :value="90">90 min</option>
                <option :value="120">120 min</option>
              </select>
            </div>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Foto / Banner del deporte</label>
            <input
              type="file"
              accept="image/*"
              class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 file:font-semibold hover:file:bg-slate-200"
              @change="onSportImageChange"
            >
            <img
              v-if="sportImagePreview"
              :src="sportImagePreview"
              alt="Vista previa"
              class="mt-2 h-24 w-full object-cover rounded-xl border border-slate-200"
            >
          </div>

          <label class="flex items-center gap-2 text-sm text-slate-700">
            <input v-model="sportForm.is_active" type="checkbox" class="rounded">
            <span>Deporte visible en la web pública</span>
          </label>

          <div v-if="sportError" class="rounded-xl bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700">
            {{ sportError }}
          </div>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" class="px-4 py-2 rounded-xl border border-slate-300 text-sm" @click="showSportModal = false">
              Cancelar
            </button>
            <button type="submit" :disabled="savingSport" class="px-4 py-2 rounded-xl bg-teal-600 text-white text-sm font-semibold">
              {{ savingSport ? 'Guardando...' : 'Guardar' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Cancha Multi-Deporte -->
    <div v-if="showCourtModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
        <h3 class="font-display text-lg font-bold text-slate-900">
          {{ editingCourtId ? 'Editar cancha física' : 'Nueva cancha física' }}
        </h3>

        <form class="mt-4 space-y-4" @submit.prevent="saveCourt">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre de la cancha *</label>
              <input v-model="courtForm.name" required type="text" placeholder="Ej. Cancha Arena 1" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Superficie *</label>
              <select v-model="courtForm.surface_type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option v-for="(label, key) in surfaceLabels" :key="key" :value="key">{{ label }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Apertura</label>
              <input v-model="courtForm.open_time" type="time" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Cierre</label>
              <input v-model="courtForm.close_time" type="time" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Duración del bloque</label>
              <select v-model="courtForm.slot_minutes" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option :value="30">30 minutos (0.5h)</option>
                <option :value="45">45 minutos</option>
                <option :value="60">60 minutos (1h)</option>
                <option :value="90">90 minutos (1.5h)</option>
                <option :value="120">120 minutos (2h)</option>
              </select>
            </div>
            <div class="flex items-center gap-4 pt-5 text-xs font-medium text-slate-700">
              <label class="flex items-center gap-1.5">
                <input v-model="courtForm.is_indoor" type="checkbox">
                <span>Techada</span>
              </label>
              <label class="flex items-center gap-1.5">
                <input v-model="courtForm.has_lighting" type="checkbox">
                <span>Iluminación</span>
              </label>
              <label class="flex items-center gap-1.5">
                <input v-model="courtForm.is_active" type="checkbox">
                <span>Activa</span>
              </label>
            </div>
          </div>

          <div class="pt-3 border-t border-slate-100 space-y-2">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">
              Deportes habilitados en esta cancha física (N:M)
            </p>
            <div
              v-for="item in courtForm.sports"
              :key="item.sport_id"
              class="rounded-xl border p-3 space-y-2"
              :class="item.enabled ? 'border-teal-300 bg-teal-50/40' : 'border-slate-200 bg-slate-50/60'"
            >
              <label class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                <input v-model="item.enabled" type="checkbox">
                <span>{{ item.sport_name }}</span>
              </label>
              <div v-if="item.enabled" class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1">
                <div>
                  <label class="block text-[11px] text-slate-600 mb-0.5">Precio / hora USD *</label>
                  <input v-model="item.price_usd" type="number" step="0.01" min="0" required class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                </div>
                <div>
                  <label class="block text-[11px] text-slate-600 mb-0.5">Inicio noche</label>
                  <input v-model="item.night_start_time" type="time" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                </div>
                <div>
                  <label class="block text-[11px] text-slate-600 mb-0.5">Precio noche USD</label>
                  <input v-model="item.night_price_usd" type="number" step="0.01" min="0" placeholder="Opcional" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                </div>
                <div>
                  <label class="block text-[11px] text-slate-600 mb-0.5">Fin semana USD</label>
                  <input v-model="item.weekend_price_usd" type="number" step="0.01" min="0" placeholder="Opcional" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                </div>
              </div>
            </div>
          </div>

          <div v-if="courtError" class="rounded-xl bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700">
            {{ courtError }}
          </div>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" class="px-4 py-2 rounded-xl border border-slate-300 text-sm" @click="showCourtModal = false">
              Cancelar
            </button>
            <button type="submit" :disabled="savingCourt" class="px-4 py-2 rounded-xl bg-teal-600 text-white text-sm font-semibold">
              {{ savingCourt ? 'Guardando...' : 'Guardar cancha' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </PanelShell>
</template>
