<script setup lang="ts">
import type { AvailabilitySlot, CourtBlockModel, SportModel } from '~/types/clubpro'

definePageMeta({
  middleware: 'auth-panel',
})

const { request } = useApi()

function todayIso(offset = 0): string {
  const d = new Date()
  d.setDate(d.getDate() + offset)
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${day}`
}

const selectedDate = ref(todayIso(0))
const selectedSportFilter = ref<string>('')
const loading = ref(true)
const sports = ref<SportModel[]>([])
const agendaCourts = ref<any[]>([])
const shareText = ref('')
const copiedShare = ref(false)

// Modal nueva reserva
const showBookingModal = ref(false)
const savingBooking = ref(false)
const bookingError = ref('')
const bookingForm = reactive({
  court_id: '' as string | number,
  sport_id: '' as string | number,
  date: todayIso(0),
  starts_time: '18:00',
  ends_time: '19:00',
  player_name: '',
  player_phone: '',
  players_count: 4,
  status: 'confirmed',
  paid_usd: '',
  notes: '',
})

// Modal bloqueos fijos
const showBlocksModal = ref(false)
const blocks = ref<CourtBlockModel[]>([])
const savingBlock = ref(false)
const blockError = ref('')
const blockForm = reactive({
  court_id: '' as string | number,
  title: '',
  block_type: 'academy' as CourtBlockModel['block_type'],
  recurrence: 'weekly' as 'weekly' | 'once',
  day_of_week: 2,
  specific_date: todayIso(0),
  starts_time: '16:00',
  ends_time: '18:00',
})

const dayNames = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado']

const statusLabels: Record<string, string> = {
  pending_payment: 'Pre-reserva',
  confirmed: 'Confirmada',
  checked_in: 'En cancha',
  completed: 'Completada',
  cancelled: 'Cancelada',
  no_show: 'No asistió',
}

const selectedBookingCourt = computed(() =>
  agendaCourts.value.find((c) => Number(c.id) === Number(bookingForm.court_id)) ?? null,
)

async function loadAgenda() {
  loading.value = true
  try {
    const [agendaRes, sportsRes] = await Promise.all([
      request<any>('/api/panel/agenda', {
        query: {
          date: selectedDate.value,
          sport_id: selectedSportFilter.value || undefined,
        },
      }),
      request<{ sports: SportModel[] }>('/api/panel/sports'),
    ])
    agendaCourts.value = agendaRes.courts
    shareText.value = agendaRes.share_text || ''
    sports.value = sportsRes.sports
  } finally {
    loading.value = false
  }
}

async function copyFreeSlots() {
  if (!shareText.value || typeof navigator === 'undefined' || !navigator.clipboard) return
  await navigator.clipboard.writeText(shareText.value)
  copiedShare.value = true
  setTimeout(() => {
    copiedShare.value = false
  }, 2500)
}

function openNewBooking(court?: any, slot?: AvailabilitySlot) {
  bookingError.value = ''
  const targetCourt = court || agendaCourts.value[0]
  bookingForm.court_id = targetCourt?.id ?? ''
  bookingForm.sport_id = targetCourt?.sports?.[0]?.id ?? ''
  bookingForm.date = selectedDate.value
  bookingForm.starts_time = slot?.starts_time || '18:00'
  bookingForm.ends_time = slot?.ends_time || '19:00'
  bookingForm.player_name = ''
  bookingForm.player_phone = ''
  bookingForm.players_count = 4
  bookingForm.status = 'confirmed'
  bookingForm.paid_usd = ''
  bookingForm.notes = ''
  showBookingModal.value = true
}

async function createBooking() {
  savingBooking.value = true
  bookingError.value = ''
  try {
    await request('/api/panel/bookings', {
      method: 'POST',
      body: {
        court_id: Number(bookingForm.court_id),
        sport_id: Number(bookingForm.sport_id),
        date: bookingForm.date,
        starts_time: bookingForm.starts_time,
        ends_time: bookingForm.ends_time,
        player_name: bookingForm.player_name,
        player_phone: bookingForm.player_phone || null,
        players_count: Number(bookingForm.players_count || 4),
        status: bookingForm.status,
        paid_usd: bookingForm.paid_usd !== '' ? Number(bookingForm.paid_usd) : 0,
        notes: bookingForm.notes || null,
      },
    })
    showBookingModal.value = false
    await loadAgenda()
  } catch (e: any) {
    bookingError.value = errorMessage(e, 'No se pudo crear la reserva.')
  } finally {
    savingBooking.value = false
  }
}

async function updateBookingQuick(bookingId: number, payload: Record<string, unknown>) {
  await request(`/api/panel/bookings/${bookingId}`, {
    method: 'PATCH',
    body: payload,
  })
  await loadAgenda()
}

async function openBlocksManager() {
  showBlocksModal.value = true
  blockError.value = ''
  if (!blockForm.court_id && agendaCourts.value.length) {
    blockForm.court_id = agendaCourts.value[0].id
  }
  const res = await request<{ blocks: CourtBlockModel[] }>('/api/panel/court-blocks')
  blocks.value = res.blocks
}

async function createBlock() {
  savingBlock.value = true
  blockError.value = ''
  try {
    await request('/api/panel/court-blocks', {
      method: 'POST',
      body: {
        court_id: Number(blockForm.court_id),
        title: blockForm.title,
        block_type: blockForm.block_type,
        day_of_week: blockForm.recurrence === 'weekly' ? Number(blockForm.day_of_week) : null,
        specific_date: blockForm.recurrence === 'once' ? blockForm.specific_date : null,
        starts_time: blockForm.starts_time,
        ends_time: blockForm.ends_time,
      },
    })
    blockForm.title = ''
    const res = await request<{ blocks: CourtBlockModel[] }>('/api/panel/court-blocks')
    blocks.value = res.blocks
    await loadAgenda()
  } catch (e: any) {
    blockError.value = errorMessage(e, 'No se pudo crear el bloqueo.')
  } finally {
    savingBlock.value = false
  }
}

async function deleteBlock(id: number) {
  await request(`/api/panel/court-blocks/${id}`, { method: 'DELETE' })
  blocks.value = blocks.value.filter((b) => b.id !== id)
  await loadAgenda()
}

watch([selectedDate, selectedSportFilter], loadAgenda)
onMounted(loadAgenda)
</script>

<template>
  <PanelShell>
    <div class="space-y-6">
      <!-- Toolbar -->
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
          <h2 class="font-display text-2xl font-bold text-slate-900">Agenda de Canchas</h2>
          <p class="text-sm text-slate-500">
            Toca cualquier bloque libre para reservar o gestiona las reservas activas del día.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <button
            type="button"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition"
            @click="copyFreeSlots"
          >
            <Icon name="lucide:copy" class="w-4 h-4" />
            <span>{{ copiedShare ? '¡Horarios copiados!' : 'Copiar horarios libres de hoy' }}</span>
          </button>
          <button
            type="button"
            class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold transition"
            @click="openBlocksManager"
          >
            <Icon name="lucide:ban" class="w-4 h-4" />
            <span>Bloqueos fijos</span>
          </button>
          <button
            type="button"
            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold transition"
            @click="openNewBooking()"
          >
            <Icon name="lucide:plus" class="w-4 h-4" />
            <span>Nueva reserva</span>
          </button>
        </div>
      </div>

      <!-- Filtros -->
      <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center gap-3">
        <button
          type="button"
          class="px-3 py-1.5 rounded-lg text-xs font-semibold border"
          :class="selectedDate === todayIso(0) ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-700 border-slate-200'"
          @click="selectedDate = todayIso(0)"
        >
          Hoy
        </button>
        <button
          type="button"
          class="px-3 py-1.5 rounded-lg text-xs font-semibold border"
          :class="selectedDate === todayIso(1) ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-700 border-slate-200'"
          @click="selectedDate = todayIso(1)"
        >
          Mañana
        </button>
        <input
          v-model="selectedDate"
          type="date"
          class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium"
        >
        <select
          v-model="selectedSportFilter"
          class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium"
        >
          <option value="">Todos los deportes</option>
          <option v-for="s in sports" :key="s.id" :value="String(s.id)">{{ s.name }}</option>
        </select>
      </div>

      <!-- Grilla diaria por cancha -->
      <div v-if="loading" class="py-12 text-center text-sm text-slate-500">
        Cargando agenda del día...
      </div>

      <div v-else-if="!agendaCourts.length" class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
        No hay canchas activas configuradas.
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 items-start">
        <div
          v-for="court in agendaCourts"
          :key="court.id"
          class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm"
        >
          <div class="p-4 bg-slate-900 text-white">
            <h3 class="font-display font-bold text-base truncate">{{ court.name }}</h3>
            <p class="text-xs text-slate-300 truncate mt-0.5">
              {{ court.sports.map((s: any) => s.name).join(' · ') || 'Sin deportes' }}
            </p>
          </div>

          <div class="p-3 space-y-2">
            <div
              v-for="slot in court.slots"
              :key="slot.starts_time"
              class="rounded-xl border p-2.5 text-xs transition"
              :class="
                slot.status === 'available'
                  ? 'border-slate-200 hover:border-teal-400 hover:bg-teal-50/40 cursor-pointer'
                  : slot.status === 'blocked'
                    ? 'border-amber-200 bg-amber-50/70'
                    : slot.booking?.status === 'pending_payment'
                      ? 'border-amber-300 bg-amber-50'
                      : 'border-teal-200 bg-teal-50/60'
              "
              @click="slot.status === 'available' ? openNewBooking(court, slot) : null"
            >
              <div class="flex items-center justify-between gap-2">
                <span class="font-bold text-slate-800">{{ slot.starts_time }} – {{ slot.ends_time }}</span>
                <span
                  v-if="slot.status === 'available'"
                  class="text-[11px] font-semibold text-teal-700"
                >
                  Libre · ${{ slot.price_usd }}
                </span>
                <span
                  v-else-if="slot.status === 'blocked'"
                  class="text-[11px] font-semibold text-amber-800"
                >
                  Bloqueado
                </span>
                <span
                  v-else
                  class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                  :class="
                    slot.booking?.status === 'pending_payment'
                      ? 'bg-amber-200 text-amber-900'
                      : 'bg-teal-600 text-white'
                  "
                >
                  {{ statusLabels[slot.booking?.status || ''] || slot.booking?.status }}
                </span>
              </div>

              <div v-if="slot.status === 'blocked'" class="mt-1 text-amber-900 font-medium">
                {{ slot.block?.title }}
              </div>

              <div v-if="slot.booking" class="mt-2 space-y-1.5">
                <div class="flex items-center justify-between">
                  <p class="font-bold text-slate-900 truncate">{{ slot.booking.player_name }}</p>
                  <span class="text-[11px] text-slate-500">{{ slot.booking.code }}</span>
                </div>
                <p class="text-[11px] text-slate-600">
                  {{ slot.booking.sport_name }} · ${{ slot.booking.total_usd }}
                  ({{ slot.booking.payment_status === 'paid' ? 'Pagado' : 'Por cobrar' }})
                </p>

                <div class="flex flex-wrap gap-1 pt-1">
                  <button
                    v-if="slot.booking.status === 'pending_payment'"
                    type="button"
                    class="px-2 py-1 rounded-md bg-teal-600 hover:bg-teal-700 text-white text-[10px] font-semibold"
                    @click.stop="updateBookingQuick(slot.booking.id, { status: 'confirmed' })"
                  >
                    Confirmar
                  </button>
                  <button
                    v-if="slot.booking.status === 'confirmed'"
                    type="button"
                    class="px-2 py-1 rounded-md bg-blue-600 hover:bg-blue-700 text-white text-[10px] font-semibold"
                    @click.stop="updateBookingQuick(slot.booking.id, { status: 'checked_in' })"
                  >
                    Check-in
                  </button>
                  <button
                    v-if="slot.booking.payment_status !== 'paid'"
                    type="button"
                    class="px-2 py-1 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-semibold"
                    @click.stop="updateBookingQuick(slot.booking.id, { paid_usd: Number(slot.booking.total_usd), status: 'confirmed' })"
                  >
                    Marcar pagada
                  </button>
                  <button
                    type="button"
                    class="px-2 py-1 rounded-md bg-white border border-red-200 hover:bg-red-50 text-red-600 text-[10px] font-semibold"
                    @click.stop="updateBookingQuick(slot.booking.id, { status: 'cancelled' })"
                  >
                    Cancelar
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Nueva Reserva -->
    <div v-if="showBookingModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl">
        <h3 class="font-display text-lg font-bold text-slate-900">Nueva reserva en agenda</h3>

        <form class="mt-4 space-y-3" @submit.prevent="createBooking">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Cancha *</label>
              <select v-model="bookingForm.court_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option v-for="c in agendaCourts" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Deporte *</label>
              <select v-model="bookingForm.sport_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option
                  v-for="s in (selectedBookingCourt?.sports || sports)"
                  :key="s.id"
                  :value="s.id"
                >
                  {{ s.name }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha *</label>
              <input v-model="bookingForm.date" type="date" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Inicio</label>
                <input v-model="bookingForm.starts_time" type="time" required class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Fin</label>
                <input v-model="bookingForm.ends_time" type="time" required class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-sm">
              </div>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Jugador *</label>
              <input v-model="bookingForm.player_name" required type="text" placeholder="Nombre del jugador" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Teléfono</label>
              <input v-model="bookingForm.player_phone" type="text" placeholder="0424-..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Estado</label>
              <select v-model="bookingForm.status" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="confirmed">Confirmada</option>
                <option value="pending_payment">Pre-reserva pendiente</option>
                <option value="checked_in">En cancha</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Abonado USD (opcional)</label>
              <input v-model="bookingForm.paid_usd" type="number" step="0.01" min="0" placeholder="0.00" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
          </div>

          <div v-if="bookingError" class="rounded-xl bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700">
            {{ bookingError }}
          </div>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" class="px-4 py-2 rounded-xl border border-slate-300 text-sm" @click="showBookingModal = false">
              Cancelar
            </button>
            <button type="submit" :disabled="savingBooking" class="px-4 py-2 rounded-xl bg-teal-600 text-white text-sm font-semibold">
              {{ savingBooking ? 'Guardando...' : 'Guardar reserva' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Bloqueos Fijos / Recurrentes -->
    <div v-if="showBlocksModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto space-y-5">
        <div class="flex items-center justify-between">
          <h3 class="font-display text-lg font-bold text-slate-900">Bloqueos fijos y recurrentes</h3>
          <button type="button" class="text-slate-400 hover:text-slate-600" @click="showBlocksModal = false">
            <Icon name="lucide:x" class="w-5 h-5" />
          </button>
        </div>

        <form class="bg-slate-50 rounded-xl border border-slate-200 p-4 space-y-3" @submit.prevent="createBlock">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Cancha *</label>
              <select v-model="blockForm.court_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option v-for="c in agendaCourts" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Motivo / Título *</label>
              <input v-model="blockForm.title" required type="text" placeholder="Ej. Academia Juvenil" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Tipo</label>
              <select v-model="blockForm.block_type" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="academy">Academia / Clases</option>
                <option value="fixed_booking">Cliente fijo semanal</option>
                <option value="tournament">Torneo / Liga</option>
                <option value="maintenance">Mantenimiento</option>
                <option value="other">Otro</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Frecuencia</label>
              <select v-model="blockForm.recurrence" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="weekly">Semanal (recurrente)</option>
                <option value="once">Fecha puntual</option>
              </select>
            </div>
            <div v-if="blockForm.recurrence === 'weekly'">
              <label class="block text-xs font-semibold text-slate-700 mb-1">Día de la semana</label>
              <select v-model="blockForm.day_of_week" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option v-for="(name, idx) in dayNames" :key="idx" :value="idx">{{ name }}</option>
              </select>
            </div>
            <div v-else>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha puntual</label>
              <input v-model="blockForm.specific_date" type="date" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Desde</label>
                <input v-model="blockForm.starts_time" type="time" required class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-sm">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Hasta</label>
                <input v-model="blockForm.ends_time" type="time" required class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-sm">
              </div>
            </div>
          </div>

          <div v-if="blockError" class="text-xs text-red-600">{{ blockError }}</div>

          <button type="submit" :disabled="savingBlock" class="px-4 py-2 rounded-xl bg-teal-600 text-white text-xs font-semibold">
            {{ savingBlock ? 'Creando...' : 'Agregar bloqueo' }}
          </button>
        </form>

        <div class="space-y-2">
          <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Bloqueos activos ({{ blocks.length }})</p>
          <div
            v-for="b in blocks"
            :key="b.id"
            class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200 text-xs"
          >
            <div>
              <p class="font-bold text-slate-900">{{ b.title }} · {{ b.court?.name }}</p>
              <p class="text-slate-500">
                {{ b.specific_date ? `Fecha ${b.specific_date}` : `Todos los ${dayNames[b.day_of_week ?? 0]}` }} ·
                {{ b.starts_time.slice(0, 5) }} – {{ b.ends_time.slice(0, 5) }}
              </p>
            </div>
            <button
              type="button"
              class="px-2.5 py-1 rounded-lg border border-red-200 text-red-600 hover:bg-red-50 font-semibold"
              @click="deleteBlock(b.id)"
            >
              Eliminar
            </button>
          </div>
        </div>
      </div>
    </div>
  </PanelShell>
</template>
