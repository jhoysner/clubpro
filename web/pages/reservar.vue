<script setup lang="ts">
import type { AvailabilitySlot, PublicCourtGrid } from '~/types/clubpro'

const route = useRoute()
const { host, isPlatformHost } = useHostContext()
const apiBase = useApiBase()
const { data: clubData, error: clubError } = await usePublicClub()

const club = computed(() => clubData.value?.club ?? null)
const sports = computed(() => club.value?.sports ?? [])

useSeoMeta({
  title: () => (club.value ? `Reservar cancha — ${club.value.name}` : 'Reservar cancha — ClubPro'),
  ogTitle: () => (club.value ? `Horarios libres hoy — ${club.value.name}` : 'ClubPro'),
  description: () =>
    club.value
      ? `Consulta horarios disponibles en vivo y reserva tu cancha en ${club.value.name} directo por WhatsApp.`
      : 'Reserva tu cancha deportiva en vivo.',
})

function localDateIso(offsetDays = 0): string {
  const d = new Date()
  d.setDate(d.getDate() + offsetDays)
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${day}`
}

const selectedDate = ref(localDateIso(0))
const quickDates = computed(() => [
  { label: 'Hoy', value: localDateIso(0) },
  { label: 'Mañana', value: localDateIso(1) },
  { label: 'Pasado', value: localDateIso(2) },
])

const initialSportId = computed(() => {
  const slugParam = String(route.query.sport || '')
  if (slugParam) {
    const found = sports.value.find((s) => s.slug === slugParam)
    if (found) return found.id
  }
  return sports.value[0]?.id ?? null
})

const selectedSportId = ref<number | null>(initialSportId.value)
const courts = ref<PublicCourtGrid[]>([])
const loadingGrid = ref(false)
const gridError = ref('')

// Selección de bloques consecutivos en una misma cancha
const selectedCourtId = ref<number | null>(null)
const selectedSlotTimes = ref<string[]>([])

// Extras opcionales (cargados desde los ítems is_rental del club si existen)
const quickExtras = ref<{ menu_item_id?: number; name: string; unit_price_usd: number; quantity: number }[]>(
  club.value?.rentals?.length
    ? club.value.rentals.map((r) => ({
        menu_item_id: r.id,
        name: r.name,
        unit_price_usd: Number(r.price_usd),
        quantity: 0,
      }))
    : [
        { name: 'Alquiler de pala', unit_price_usd: 2, quantity: 0 },
        { name: 'Tubo de pelotas', unit_price_usd: 6, quantity: 0 },
      ],
)

const playerForm = reactive({
  player_name: '',
  player_phone: '',
  players_count: 4,
  notes: '',
})

const submitting = ref(false)
const submitError = ref('')
const copiedFeedback = ref(false)
const bookingConfirmation = ref<{
  code: string | null
  mode: string
  total_usd: string
  total_bs: string
  whatsapp_text: string
  whatsapp_url: string | null
  hold_expires_at: string | null
} | null>(null)

const surfaceLabels: Record<string, string> = {
  cristal_cesped: 'Cristal y césped',
  arena: 'Arena profesional',
  piso_tablon: 'Tabloncillo',
  cemento: 'Piso deportivo',
  grama_sintetica: 'Grama sintética',
  otro: 'Cancha',
}

const activeSport = computed(() => sports.value.find((s) => s.id === selectedSportId.value) ?? null)
const selectedCourt = computed(() => courts.value.find((c) => c.id === selectedCourtId.value) ?? null)

const selectedSlots = computed<AvailabilitySlot[]>(() => {
  if (!selectedCourt.value || !selectedSlotTimes.value.length) return []
  return selectedCourt.value.slots.filter((s) => selectedSlotTimes.value.includes(s.starts_time))
})

const courtSubtotalUsd = computed(() =>
  selectedSlots.value.reduce((acc, s) => acc + Number(s.price_usd || 0), 0),
)

const extrasSubtotalUsd = computed(() =>
  quickExtras.value.reduce((acc, e) => acc + e.unit_price_usd * e.quantity, 0),
)

const totalUsd = computed(() => courtSubtotalUsd.value + extrasSubtotalUsd.value)
const exchangeRate = computed(() => Number(club.value?.exchange_rate || 0))
const totalBs = computed(() => totalUsd.value * exchangeRate.value)

function clearSelection() {
  selectedCourtId.value = null
  selectedSlotTimes.value = []
  submitError.value = ''
}

async function fetchAvailability() {
  if (!selectedSportId.value || !club.value) return
  loadingGrid.value = true
  gridError.value = ''
  clearSelection()
  try {
    const res = await $fetch<{ courts: PublicCourtGrid[] }>('/api/public/availability', {
      baseURL: apiBase,
      headers: {
        Accept: 'application/json',
        'X-Tenant-Host': host,
      },
      query: {
        sport_id: selectedSportId.value,
        date: selectedDate.value,
      },
    })
    courts.value = res.courts
  } catch (e: any) {
    gridError.value = errorMessage(e, 'No pudimos cargar la disponibilidad.')
  } finally {
    loadingGrid.value = false
  }
}

function isSlotPast(slot: AvailabilitySlot): boolean {
  const today = localDateIso(0)
  if (selectedDate.value < today) return true
  if (selectedDate.value > today) return false
  const now = new Date()
  const hh = String(now.getHours()).padStart(2, '0')
  const mm = String(now.getMinutes()).padStart(2, '0')
  return slot.starts_time <= `${hh}:${mm}`
}

function toggleSlot(court: PublicCourtGrid, slot: AvailabilitySlot) {
  if (slot.status !== 'available' || isSlotPast(slot)) return
  bookingConfirmation.value = null
  submitError.value = ''

  if (selectedCourtId.value !== court.id) {
    selectedCourtId.value = court.id
    selectedSlotTimes.value = [slot.starts_time]
    return
  }

  const times = [...selectedSlotTimes.value]
  const idx = times.indexOf(slot.starts_time)

  if (idx !== -1) {
    // Si quita el primero o último, recorta; si quita del medio, reinicia
    if (idx === 0 || idx === times.length - 1) {
      times.splice(idx, 1)
      selectedSlotTimes.value = times
      if (!times.length) selectedCourtId.value = null
    } else {
      selectedSlotTimes.value = [slot.starts_time]
    }
    return
  }

  // Verificar si es consecutivo al primero o al último bloque seleccionado
  const courtSlots = court.slots
  const selectedIndices = times
    .map((t) => courtSlots.findIndex((s) => s.starts_time === t))
    .sort((a, b) => a - b)
  const clickedIndex = courtSlots.findIndex((s) => s.starts_time === slot.starts_time)

  if (
    selectedIndices.length > 0 &&
    (clickedIndex === selectedIndices[0] - 1 ||
      clickedIndex === selectedIndices[selectedIndices.length - 1] + 1)
  ) {
    const merged = [...selectedIndices, clickedIndex].sort((a, b) => a - b)
    selectedSlotTimes.value = merged.map((i) => courtSlots[i].starts_time)
  } else {
    selectedSlotTimes.value = [slot.starts_time]
  }
}

function isSlotSelected(courtId: number, startsTime: string): boolean {
  return selectedCourtId.value === courtId && selectedSlotTimes.value.includes(startsTime)
}

function buildLocalSummaryText(): string {
  if (!club.value || !selectedCourt.value || !activeSport.value || !selectedSlots.value.length) return ''
  const first = selectedSlots.value[0]
  const last = selectedSlots.value[selectedSlots.value.length - 1]
  const lines = [
    `🎾 *Consulta de reserva — ${club.value.name}*`,
    `🏆 Deporte: *${activeSport.value.name}*`,
    `🏟️ Cancha: *${selectedCourt.value.name}*`,
    `📅 Fecha: *${selectedDate.value}*`,
    `⏰ Horario: *${first.starts_time} – ${last.ends_time}*`,
    `💵 Total: *$${totalUsd.value.toFixed(2)} USD*${exchangeRate.value > 0 ? ` (Bs. ${totalBs.value.toFixed(2)})` : ''}`,
  ]
  if (playerForm.player_name.trim()) {
    lines.push(`👤 Jugador: ${playerForm.player_name.trim()} (${playerForm.players_count} jugadores)`)
  }
  return lines.join('\n')
}

async function copyText(text: string) {
  if (!text || typeof navigator === 'undefined' || !navigator.clipboard) return
  await navigator.clipboard.writeText(text)
  copiedFeedback.value = true
  setTimeout(() => {
    copiedFeedback.value = false
  }, 2500)
}

async function submitBooking() {
  if (!selectedCourt.value || !selectedSportId.value || !selectedSlots.value.length) return
  if (!playerForm.player_name.trim()) {
    submitError.value = 'Ingresa tu nombre para continuar.'
    return
  }

  submitting.value = true
  submitError.value = ''
  const first = selectedSlots.value[0]
  const last = selectedSlots.value[selectedSlots.value.length - 1]
  const extras = quickExtras.value
    .filter((e) => e.quantity > 0)
    .map((e) => ({
      menu_item_id: e.menu_item_id,
      name: e.name,
      quantity: e.quantity,
      unit_price_usd: e.unit_price_usd,
    }))

  try {
    const res = await $fetch<any>('/api/public/bookings', {
      baseURL: apiBase,
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'X-Tenant-Host': host,
      },
      body: {
        court_id: selectedCourt.value.id,
        sport_id: selectedSportId.value,
        date: selectedDate.value,
        starts_time: first.starts_time,
        ends_time: last.ends_time,
        player_name: playerForm.player_name.trim(),
        player_phone: playerForm.player_phone.trim() || null,
        players_count: Number(playerForm.players_count || 4),
        notes: playerForm.notes.trim() || null,
        extras,
      },
    })

    bookingConfirmation.value = {
      code: res.booking?.code ?? null,
      mode: res.mode,
      total_usd: res.pricing.total_usd,
      total_bs: res.pricing.total_bs,
      whatsapp_text: res.whatsapp_text,
      whatsapp_url: res.whatsapp_url,
      hold_expires_at: res.booking?.hold_expires_at ?? null,
    }

    await fetchAvailability()

    if (res.whatsapp_url && import.meta.client) {
      window.open(res.whatsapp_url, '_blank', 'noopener')
    }
  } catch (e: any) {
    submitError.value = errorMessage(e, 'No pudimos completar tu reserva. Intenta con otro bloque.')
  } finally {
    submitting.value = false
  }
}

watch([selectedSportId, selectedDate], () => {
  if (import.meta.client) {
    fetchAvailability()
  }
})

onMounted(() => {
  if (!selectedSportId.value && sports.value.length) {
    selectedSportId.value = sports.value[0].id
  }
  fetchAvailability()
})
</script>

<template>
  <ClubShell v-if="club && !isPlatformHost" :club="club">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
          <p class="text-xs font-bold uppercase tracking-wider text-teal-700">Disponibilidad en vivo</p>
          <h1 class="mt-1 font-display text-2xl sm:text-3xl font-extrabold text-slate-900">
            Consultar horarios y reservar
          </h1>
        </div>
        <div
          v-if="exchangeRate > 0"
          class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-teal-50 text-teal-800 border border-teal-200 text-xs font-semibold self-start sm:self-auto"
        >
          <Icon name="lucide:banknote" class="w-4 h-4" />
          <span>Tasa BCV: Bs. {{ exchangeRate.toFixed(2) }} / USD</span>
        </div>
      </div>

      <!-- Selectores Deporte y Fecha -->
      <div class="mt-6 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4">
        <div>
          <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">1. Elige el deporte</p>
          <div class="flex flex-wrap gap-2">
            <button
              v-for="sport in sports"
              :key="sport.id"
              type="button"
              class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold border transition"
              :class="
                selectedSportId === sport.id
                  ? 'bg-slate-900 text-white border-slate-900 shadow-sm'
                  : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300'
              "
              @click="selectedSportId = sport.id"
            >
              <span
                class="w-2.5 h-2.5 rounded-full"
                :style="{ backgroundColor: sport.color || '#0d9488' }"
              />
              <span>{{ sport.name }}</span>
              <span v-if="sport.min_price_usd" class="text-xs opacity-75">
                (${{ sport.min_price_usd }})
              </span>
            </button>
          </div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
          <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mr-2">2. Fecha:</p>
          <button
            v-for="qd in quickDates"
            :key="qd.value"
            type="button"
            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold border transition"
            :class="
              selectedDate === qd.value
                ? 'bg-teal-600 text-white border-teal-600'
                : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'
            "
            @click="selectedDate = qd.value"
          >
            {{ qd.label }}
          </button>
          <input
            v-model="selectedDate"
            type="date"
            class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700"
          >
        </div>
      </div>

      <!-- Confirmación de reserva -->
      <div
        v-if="bookingConfirmation"
        class="mt-6 rounded-2xl bg-teal-50 border border-teal-200 p-6 shadow-sm space-y-4"
      >
        <div class="flex items-start justify-between gap-4">
          <div>
            <p class="text-xs font-bold uppercase tracking-wider text-teal-700">
              {{ bookingConfirmation.code ? `Pre-reserva ${bookingConfirmation.code}` : 'Resumen listo para WhatsApp' }}
            </p>
            <h2 class="mt-1 font-display text-xl font-bold text-slate-900">
              ¡Tu solicitud está lista! Envía el mensaje por WhatsApp al club
            </h2>
            <p class="mt-1 text-sm text-slate-600">
              Total: <strong>${{ bookingConfirmation.total_usd }} USD</strong>
              <span v-if="exchangeRate > 0"> (Bs. {{ bookingConfirmation.total_bs }})</span>
            </p>
          </div>
          <button type="button" class="text-slate-400 hover:text-slate-600" @click="bookingConfirmation = null">
            <Icon name="lucide:x" class="w-5 h-5" />
          </button>
        </div>

        <pre class="whitespace-pre-wrap text-xs bg-white border border-teal-200 rounded-xl p-4 text-slate-700 font-sans">{{ bookingConfirmation.whatsapp_text }}</pre>

        <div class="flex flex-wrap gap-3">
          <a
            v-if="bookingConfirmation.whatsapp_url"
            :href="bookingConfirmation.whatsapp_url"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition"
          >
            <Icon name="lucide:message-circle" class="w-4 h-4" />
            <span>Abrir WhatsApp ahora</span>
          </a>
          <button
            type="button"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-700 text-sm font-semibold hover:bg-slate-50 transition"
            @click="copyText(bookingConfirmation.whatsapp_text)"
          >
            <Icon name="lucide:copy" class="w-4 h-4" />
            <span>{{ copiedFeedback ? '¡Copiado!' : 'Copiar mensaje' }}</span>
          </button>
        </div>
      </div>

      <!-- Banner visual del deporte seleccionado -->
      <div
        v-if="activeSport && (activeSport as any).image_url"
        class="mt-5 relative rounded-2xl overflow-hidden h-36 sm:h-44 shadow-sm border border-slate-200 bg-slate-900"
      >
        <img
          :src="(activeSport as any).image_url"
          :alt="activeSport.name"
          class="absolute inset-0 w-full h-full object-cover opacity-55"
        >
        <div class="absolute inset-0 bg-gradient-to-r from-slate-950/90 via-slate-950/60 to-transparent" />
        <div class="relative h-full px-6 flex flex-col justify-center text-white">
          <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider">
            <span
              class="w-2.5 h-2.5 rounded-full"
              :style="{ backgroundColor: activeSport.color || '#84cc16' }"
            />
            <span class="text-slate-200">Disciplina seleccionada</span>
          </div>
          <h2 class="mt-1 font-display text-2xl sm:text-3xl font-extrabold tracking-tight">
            {{ activeSport.name }}
          </h2>
          <p class="mt-0.5 text-xs sm:text-sm text-slate-200">
            {{ courts.length }} {{ courts.length === 1 ? 'cancha disponible' : 'canchas disponibles' }} para el {{ selectedDate }}
          </p>
        </div>
      </div>

      <!-- Contenido principal: Grilla + Resumen lateral -->
      <div class="mt-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Grilla de canchas -->
        <div class="lg:col-span-8 space-y-5">
          <div v-if="loadingGrid" class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
            Consultando horarios disponibles...
          </div>

          <div v-else-if="gridError" class="bg-red-50 rounded-2xl border border-red-200 p-6 text-sm text-red-700">
            {{ gridError }}
          </div>

          <div v-else-if="!courts.length" class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
            No hay canchas habilitadas para este deporte en este momento.
          </div>

          <div
            v-for="court in courts"
            :key="court.id"
            class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm"
          >
            <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-100">
              <div>
                <h3 class="font-display font-bold text-lg text-slate-900">{{ court.name }}</h3>
                <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                  <span>{{ surfaceLabels[court.surface_type] || court.surface_type }}</span>
                  <span v-if="court.is_indoor" class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-medium">Techada</span>
                  <span v-if="court.has_lighting" class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-medium">Iluminación LED</span>
                </div>
              </div>
              <div class="text-right">
                <p class="text-sm font-bold text-slate-900">${{ court.price_usd }} / hora</p>
                <p v-if="court.night_price_usd && court.night_start_time" class="text-xs text-slate-500">
                  Nocturna desde {{ court.night_start_time }}: ${{ court.night_price_usd }}
                </p>
              </div>
            </div>

            <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-2.5">
              <button
                v-for="slot in court.slots"
                :key="slot.starts_time"
                type="button"
                :disabled="slot.status !== 'available' || isSlotPast(slot)"
                class="rounded-xl border p-2.5 text-left transition"
                :class="
                  isSlotSelected(court.id, slot.starts_time)
                    ? 'bg-teal-600 text-white border-teal-600 shadow-sm ring-2 ring-teal-300'
                    : slot.status === 'available' && !isSlotPast(slot)
                      ? 'bg-white hover:bg-teal-50 hover:border-teal-300 border-slate-200 text-slate-800'
                      : slot.status === 'blocked'
                        ? 'bg-amber-50/70 border-amber-200 text-amber-800 opacity-75 cursor-not-allowed'
                        : 'bg-slate-100 border-slate-200 text-slate-400 cursor-not-allowed'
                "
                @click="toggleSlot(court, slot)"
              >
                <div class="flex items-center justify-between gap-1">
                  <span class="text-xs font-bold">{{ slot.starts_time }} – {{ slot.ends_time }}</span>
                  <Icon
                    v-if="slot.is_night && slot.status === 'available' && !isSlotPast(slot)"
                    name="lucide:moon"
                    class="w-3 h-3 opacity-75"
                  />
                </div>
                <p class="mt-1 text-[11px] font-medium truncate">
                  <template v-if="slot.status === 'available' && isSlotPast(slot)">
                    Pasado
                  </template>
                  <template v-else-if="slot.status === 'available'">
                    ${{ slot.price_usd }}
                  </template>
                  <template v-else-if="slot.status === 'blocked'">
                    {{ slot.block?.title || 'Bloqueado' }}
                  </template>
                  <template v-else>
                    Ocupado
                  </template>
                </p>
              </button>
            </div>
          </div>
        </div>

        <!-- Panel lateral de resumen y reserva -->
        <div class="lg:col-span-4 lg:sticky lg:top-20">
          <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <h2 class="font-display font-bold text-lg text-slate-900">Tu selección</h2>

            <div v-if="!selectedSlots.length" class="mt-4 py-6 text-center text-sm text-slate-500 border border-dashed border-slate-200 rounded-xl px-4">
              Toca uno o varios bloques consecutivos en cualquier cancha para calcular el precio y reservar.
            </div>

            <div v-else class="mt-4 space-y-4">
              <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-sm space-y-1">
                <p class="font-bold text-slate-900">{{ selectedCourt?.name }}</p>
                <p class="text-xs text-slate-600">
                  {{ activeSport?.name }} · {{ selectedDate }}
                </p>
                <p class="text-xs font-semibold text-teal-700">
                  Horario: {{ selectedSlots[0].starts_time }} – {{ selectedSlots[selectedSlots.length - 1].ends_time }}
                  ({{ selectedSlots.length }} {{ selectedSlots.length === 1 ? 'bloque' : 'bloques' }})
                </p>
              </div>

              <!-- Extras opcionales -->
              <div class="space-y-2">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Extras opcionales</p>
                <div
                  v-for="extra in quickExtras"
                  :key="extra.name"
                  class="flex items-center justify-between text-xs border border-slate-200 rounded-xl px-3 py-2"
                >
                  <div>
                    <p class="font-semibold text-slate-800">{{ extra.name }}</p>
                    <p class="text-slate-500">${{ extra.unit_price_usd.toFixed(2) }} c/u</p>
                  </div>
                  <div class="flex items-center gap-2">
                    <button
                      type="button"
                      class="w-6 h-6 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold"
                      @click="extra.quantity = Math.max(0, extra.quantity - 1)"
                    >
                      -
                    </button>
                    <span class="w-4 text-center font-bold">{{ extra.quantity }}</span>
                    <button
                      type="button"
                      class="w-6 h-6 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold"
                      @click="extra.quantity = Math.min(10, extra.quantity + 1)"
                    >
                      +
                    </button>
                  </div>
                </div>
              </div>

              <!-- Totales USD / Bs -->
              <div class="pt-3 border-t border-slate-100 space-y-1 text-sm">
                <div class="flex justify-between text-slate-600">
                  <span>Cancha</span>
                  <span>${{ courtSubtotalUsd.toFixed(2) }}</span>
                </div>
                <div v-if="extrasSubtotalUsd > 0" class="flex justify-between text-slate-600">
                  <span>Extras</span>
                  <span>${{ extrasSubtotalUsd.toFixed(2) }}</span>
                </div>
                <div class="flex justify-between font-display font-bold text-base text-slate-900 pt-1">
                  <span>Total USD</span>
                  <span>${{ totalUsd.toFixed(2) }}</span>
                </div>
                <div v-if="exchangeRate > 0" class="flex justify-between text-xs font-semibold text-teal-700">
                  <span>Equivalente Bs (BCV)</span>
                  <span>Bs. {{ totalBs.toFixed(2) }}</span>
                </div>
              </div>

              <!-- Datos del jugador -->
              <form class="space-y-3 pt-3 border-t border-slate-100" @submit.prevent="submitBooking">
                <div>
                  <label class="block text-xs font-semibold text-slate-700 mb-1">Tu nombre *</label>
                  <input
                    v-model="playerForm.player_name"
                    required
                    type="text"
                    placeholder="Ej. Carlos Pérez"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                  >
                </div>
                <div class="grid grid-cols-2 gap-2">
                  <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Teléfono</label>
                    <input
                      v-model="playerForm.player_phone"
                      type="text"
                      placeholder="0424-..."
                      class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                    >
                  </div>
                  <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jugadores</label>
                    <input
                      v-model="playerForm.players_count"
                      type="number"
                      min="1"
                      max="24"
                      class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                    >
                  </div>
                </div>

                <div v-if="submitError" class="rounded-xl bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700">
                  {{ submitError }}
                </div>

                <button
                  type="submit"
                  :disabled="submitting"
                  class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white font-bold text-sm transition shadow-sm"
                >
                  <Icon name="lucide:message-circle" class="w-4 h-4" />
                  <span>{{ submitting ? 'Procesando...' : 'Reservar por WhatsApp' }}</span>
                </button>

                <button
                  type="button"
                  class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold text-xs transition"
                  @click="copyText(buildLocalSummaryText())"
                >
                  <Icon name="lucide:copy" class="w-3.5 h-3.5" />
                  <span>{{ copiedFeedback ? '¡Bloque copiado!' : 'Copiar bloque' }}</span>
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </ClubShell>

  <div v-else class="min-h-screen flex items-center justify-center bg-slate-50 px-4">
    <div class="max-w-md w-full bg-white rounded-2xl border border-slate-200 p-8 text-center">
      <h1 class="font-display text-xl font-bold text-slate-900">
        {{ (clubError as any)?.statusCode === 403 ? 'Club suspendido temporalmente' : 'Abre esta página desde el subdominio de un club' }}
      </h1>
      <p class="mt-2 text-sm text-slate-600">
        Ejemplo local: <code>http://arenaspalas.localhost:4004/reservar</code>
      </p>
    </div>
  </div>
</template>
