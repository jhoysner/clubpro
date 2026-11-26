<script setup lang="ts">
import type { Tenant } from '~/types/clubpro'

const props = defineProps<{
  club: Tenant
}>()

const liveSports = computed(() => props.club.sports ?? [])
const highlights = computed(() => props.club.landing_config?.highlights ?? [])

const formattedRate = computed(() => {
  const num = Number(props.club.exchange_rate || 0)
  return num > 0 ? num.toFixed(2) : null
})

const whatsappHref = computed(() => {
  if (!props.club.whatsapp) return null
  const text = encodeURIComponent(`Hola ${props.club.name}, quiero consultar horarios disponibles.`)
  return `https://wa.me/${props.club.whatsapp}?text=${text}`
})
</script>

<template>
  <div>
    <!-- Hero -->
    <section
      class="relative overflow-hidden text-white"
      :style="{
        background: `linear-gradient(135deg, ${club.primary_color || '#0d9488'} 0%, #0f172a 100%)`,
      }"
    >
      <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-24">
        <div class="max-w-3xl">
          <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-xs font-semibold tracking-wide uppercase backdrop-blur-sm">
            <Icon name="lucide:map-pin" class="w-3.5 h-3.5" />
            <span>{{ club.city || 'Club Deportivo' }}</span>
            <span v-if="formattedRate" class="opacity-80">· Tasa BCV: Bs. {{ formattedRate }}</span>
          </div>

          <h1 class="mt-5 font-display text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight">
            {{ club.name }}
          </h1>

          <p class="mt-4 text-lg sm:text-xl text-white/90 font-medium">
            {{ club.landing_config?.tagline || 'Reserva tu cancha al instante sin descargar aplicaciones.' }}
          </p>

          <p v-if="club.landing_config?.description" class="mt-3 text-sm sm:text-base text-white/75 leading-relaxed">
            {{ club.landing_config.description }}
          </p>

          <div class="mt-8 flex flex-wrap items-center gap-3">
            <NuxtLink
              to="/reservar"
              class="inline-flex items-center gap-2 px-6 py-3 rounded-xl font-bold text-slate-900 shadow-lg hover:opacity-95 transition"
              :style="{ backgroundColor: club.secondary_color || '#f59e0b' }"
            >
              <Icon name="lucide:calendar-check" class="w-5 h-5" />
              <span>Consultar horarios y reservar</span>
            </NuxtLink>

            <NuxtLink
              v-if="club.features?.menu_bar"
              to="/menu"
              class="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-semibold bg-white/15 hover:bg-white/25 text-white transition"
            >
              <Icon name="lucide:utensils" class="w-4 h-4" />
              <span>Ver Carta / Bar</span>
            </NuxtLink>

            <NuxtLink
              v-if="club.features?.services"
              to="/servicios"
              class="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-semibold bg-white/10 hover:bg-white/20 text-white transition"
            >
              <Icon name="lucide:sparkles" class="w-4 h-4" />
              <span>Servicios y Academia</span>
            </NuxtLink>
          </div>

          <p v-if="club.schedule_text" class="mt-6 text-sm text-white/75 flex items-center gap-2">
            <Icon name="lucide:clock" class="w-4 h-4" />
            <span>{{ club.schedule_text }}</span>
          </p>
        </div>
      </div>
    </section>

    <!-- Deportes en vivo -->
    <section id="deportes" class="max-w-6xl mx-auto px-4 sm:px-6 py-14">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
          <p class="text-xs font-bold uppercase tracking-wider text-teal-700">Horarios en vivo</p>
          <h2 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-slate-900">
            Elige tu deporte y reserva en segundos
          </h2>
        </div>
        <NuxtLink
          to="/reservar"
          class="inline-flex items-center gap-1.5 text-sm font-semibold text-teal-700 hover:text-teal-800"
        >
          <span>Ver disponibilidad completa</span>
          <Icon name="lucide:arrow-right" class="w-4 h-4" />
        </NuxtLink>
      </div>

      <div v-if="liveSports.length" class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <NuxtLink
          v-for="sport in liveSports"
          :key="sport.id"
          :to="`/reservar?sport=${sport.slug}`"
          class="group bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md hover:border-teal-300 transition flex flex-col justify-between"
        >
          <div>
            <div
              class="w-11 h-11 rounded-xl flex items-center justify-center text-white font-bold shadow-sm"
              :style="{ backgroundColor: sport.color || club.primary_color || '#0d9488' }"
            >
              <Icon name="lucide:trophy" class="w-5 h-5" />
            </div>
            <h3 class="mt-4 font-display font-bold text-lg text-slate-900 group-hover:text-teal-700 transition">
              {{ sport.name }}
            </h3>
            <p class="mt-1 text-xs text-slate-500">
              {{ sport.courts_count }} {{ sport.courts_count === 1 ? 'cancha disponible' : 'canchas disponibles' }}
            </p>
          </div>
          <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
            <span v-if="sport.min_price_usd" class="text-sm font-bold text-slate-900">
              Desde ${{ sport.min_price_usd }} / bloque
            </span>
            <span v-else class="text-xs text-slate-400">Consultar tarifa</span>
            <Icon name="lucide:chevron-right" class="w-4 h-4 text-slate-400 group-hover:text-teal-600 transition" />
          </div>
        </NuxtLink>
      </div>
      <div v-else class="mt-6 bg-white rounded-2xl border border-slate-200 p-6 text-sm text-slate-500">
        Este club aún está configurando sus disciplinas deportivas.
      </div>
    </section>

    <!-- Beneficios / Servicios -->
    <section v-if="highlights.length" id="beneficios" class="max-w-6xl mx-auto px-4 sm:px-6 pb-8">
      <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <h2 class="font-display text-xl sm:text-2xl font-bold text-slate-900">
          Todo lo que disfrutas en {{ club.name }}
        </h2>
        <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div
            v-for="item in highlights"
            :key="item"
            class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-100"
          >
            <Icon name="lucide:check-circle-2" class="w-5 h-5 text-teal-600 shrink-0 mt-0.5" />
            <span class="text-sm font-medium text-slate-700">{{ item }}</span>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
