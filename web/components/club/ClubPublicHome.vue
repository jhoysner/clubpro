<script setup lang="ts">
import type { Tenant } from '~/types/clubpro'

const props = defineProps<{
  club: Tenant & { logo_url?: string | null; cover_url?: string | null }
}>()

const primaryColor = computed(() => props.club.primary_color || '#0d9488')
const secondaryColor = computed(() => props.club.secondary_color || '#0f172a')

function isLightHex(hex: string): boolean {
  const clean = hex.replace('#', '')
  if (clean.length !== 6) return false
  const r = parseInt(clean.slice(0, 2), 16)
  const g = parseInt(clean.slice(2, 4), 16)
  const b = parseInt(clean.slice(4, 6), 16)
  return (r * 299 + g * 587 + b * 114) / 1000 > 155
}

const primaryTextColor = computed(() => (isLightHex(primaryColor.value) ? '#0f172a' : '#ffffff'))
const liveSports = computed(() => (props.club.sports ?? []) as any[])
const featuredMenu = computed(() => ((props.club as any).featured_menu ?? []) as any[])
const highlights = computed(() => props.club.landing_config?.highlights ?? [])

const formattedRate = computed(() => {
  const num = Number(props.club.exchange_rate || 0)
  return num > 0 ? num.toFixed(2) : null
})
</script>

<template>
  <ClubThemeArenaPro v-if="club.theme === 'club_arena_pro'" :club="club" />
  <ClubThemeBoutique v-else-if="club.theme === 'club_boutique'" :club="club" />
  <div v-else>
    <!-- Hero con portada real y colores de marca -->
    <section
      class="relative overflow-hidden text-white"
      :style="{ backgroundColor: secondaryColor }"
    >
      <img
        v-if="club.cover_url"
        :src="club.cover_url"
        :alt="club.name"
        class="absolute inset-0 w-full h-full object-cover opacity-35"
      >
      <div
        class="absolute inset-0"
        :style="{
          background: `linear-gradient(125deg, ${secondaryColor}ee 15%, ${secondaryColor}bb 60%, ${primaryColor}55 100%)`,
        }"
      />

      <div class="relative max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-24">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
          <div class="lg:col-span-8">
            <div
              class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold tracking-wide uppercase"
              :style="{ backgroundColor: primaryColor, color: primaryTextColor }"
            >
              <Icon name="lucide:map-pin" class="w-3.5 h-3.5" />
              <span>{{ club.city || 'Club Deportivo' }}</span>
              <span v-if="formattedRate" class="opacity-85">· Tasa BCV: Bs. {{ formattedRate }}</span>
            </div>

            <h1 class="mt-5 font-display text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight">
              {{ club.name }}
            </h1>

            <p class="mt-4 text-lg sm:text-xl text-white/95 font-medium">
              {{ club.landing_config?.tagline || 'Reserva tu cancha al instante sin descargar aplicaciones.' }}
            </p>

            <p v-if="club.landing_config?.description" class="mt-3 text-sm sm:text-base text-slate-200/85 leading-relaxed max-w-2xl">
              {{ club.landing_config.description }}
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-3">
              <NuxtLink
                to="/reservar"
                class="inline-flex items-center gap-2 px-6 py-3 rounded-xl font-bold shadow-lg hover:opacity-95 transition"
                :style="{ backgroundColor: primaryColor, color: primaryTextColor }"
              >
                <Icon name="lucide:calendar-check" class="w-5 h-5" />
                <span>Consultar horarios y reservar</span>
              </NuxtLink>

              <NuxtLink
                v-if="club.features?.menu_bar"
                to="/menu"
                class="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-semibold bg-white/15 hover:bg-white/25 text-white backdrop-blur-sm transition"
              >
                <Icon name="lucide:utensils" class="w-4 h-4" />
                <span>Ver Carta / Bar</span>
              </NuxtLink>

              <NuxtLink
                v-if="club.features?.services"
                to="/servicios"
                class="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-semibold bg-white/10 hover:bg-white/20 text-white backdrop-blur-sm transition"
              >
                <Icon name="lucide:sparkles" class="w-4 h-4" />
                <span>Servicios y Academia</span>
              </NuxtLink>
            </div>

            <p v-if="club.schedule_text" class="mt-6 text-sm text-slate-200 flex items-center gap-2">
              <Icon name="lucide:clock" class="w-4 h-4" :style="{ color: primaryColor }" />
              <span>{{ club.schedule_text }}</span>
            </p>
          </div>

          <!-- Tarjeta visual destacada con logo/portada -->
          <div v-if="club.cover_url" class="hidden lg:block lg:col-span-4">
            <div class="rounded-3xl overflow-hidden border-2 shadow-2xl" :style="{ borderColor: primaryColor }">
              <img
                :src="club.cover_url"
                :alt="club.name"
                class="w-full h-80 object-cover"
              >
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Deportes en vivo -->
    <section id="deportes" class="max-w-6xl mx-auto px-4 sm:px-6 py-14">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
          <p class="text-xs font-bold uppercase tracking-wider" :style="{ color: secondaryColor }">
            Horarios en vivo
          </p>
          <h2 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-slate-900">
            Elige tu deporte y reserva en segundos
          </h2>
        </div>
        <NuxtLink
          to="/reservar"
          class="inline-flex items-center gap-1.5 text-sm font-bold text-slate-900 hover:opacity-80"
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
          class="group bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-lg transition flex flex-col justify-between"
        >
          <div>
            <div v-if="sport.image_url" class="relative h-36 bg-slate-900 overflow-hidden">
              <img
                :src="sport.image_url"
                :alt="sport.name"
                class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
              >
              <span
                class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold shadow-sm"
                :style="{ backgroundColor: sport.color || primaryColor, color: isLightHex(sport.color || primaryColor) ? '#0f172a' : '#ffffff' }"
              >
                {{ sport.courts_count }} {{ sport.courts_count === 1 ? 'cancha' : 'canchas' }}
              </span>
            </div>
            <div v-else class="px-5 pt-5">
              <div
                class="w-11 h-11 rounded-xl flex items-center justify-center font-bold shadow-sm"
                :style="{ backgroundColor: sport.color || primaryColor, color: isLightHex(sport.color || primaryColor) ? '#0f172a' : '#ffffff' }"
              >
                <Icon name="lucide:trophy" class="w-5 h-5" />
              </div>
            </div>
            <div class="p-4">
              <h3 class="font-display font-bold text-lg text-slate-900 transition">
                {{ sport.name }}
              </h3>
              <p class="mt-0.5 text-xs text-slate-500">
                {{ sport.courts_count }} {{ sport.courts_count === 1 ? 'cancha disponible' : 'canchas disponibles' }}
              </p>
            </div>
          </div>
          <div class="px-4 pb-4 pt-3 border-t border-slate-100 flex items-center justify-between">
            <span v-if="sport.min_price_usd" class="text-sm font-bold text-slate-900">
              Desde ${{ sport.min_price_usd }} / hora
            </span>
            <span v-else class="text-xs text-slate-400">Consultar tarifa</span>
            <Icon name="lucide:chevron-right" class="w-4 h-4 text-slate-400 group-hover:text-slate-900 transition" />
          </div>
        </NuxtLink>
      </div>
      <div v-else class="mt-6 bg-white rounded-2xl border border-slate-200 p-6 text-sm text-slate-500">
        Este club aún está configurando sus disciplinas deportivas.
      </div>
    </section>

    <!-- Vista previa de Carta QR / Resto Bar -->
    <section v-if="club.features?.menu_bar && featuredMenu.length" class="max-w-6xl mx-auto px-4 sm:px-6 pb-14">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
          <p class="text-xs font-bold uppercase tracking-wider" :style="{ color: secondaryColor }">
            Resto Bar &amp; Pro Shop
          </p>
          <h2 class="mt-1 font-display text-2xl sm:text-3xl font-bold text-slate-900">
            Lo favorito de nuestra Carta Digital
          </h2>
        </div>
        <NuxtLink
          to="/menu"
          class="inline-flex items-center gap-1.5 text-sm font-bold text-slate-900 hover:opacity-80"
        >
          <span>Ver carta completa</span>
          <Icon name="lucide:arrow-right" class="w-4 h-4" />
        </NuxtLink>
      </div>

      <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <NuxtLink
          v-for="item in featuredMenu"
          :key="item.id"
          to="/menu"
          class="group bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col justify-between"
        >
          <div>
            <div class="h-40 bg-slate-100 overflow-hidden">
              <img
                :src="item.image_url"
                :alt="item.name"
                class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
              >
            </div>
            <div class="p-4">
              <p v-if="item.category_name" class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                {{ item.category_name }}
              </p>
              <h3 class="mt-0.5 font-display font-bold text-slate-900 text-sm">{{ item.name }}</h3>
              <p v-if="item.description" class="mt-1 text-xs text-slate-500 line-clamp-2">{{ item.description }}</p>
            </div>
          </div>
          <div class="px-4 pb-4 flex items-baseline justify-between">
            <span class="font-display font-extrabold text-base text-slate-900">${{ item.price_usd }}</span>
            <span v-if="formattedRate" class="text-[11px] text-slate-500">
              Bs. {{ (Number(item.price_usd) * Number(formattedRate)).toFixed(2) }}
            </span>
          </div>
        </NuxtLink>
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
            <span
              class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 mt-0.5"
              :style="{ backgroundColor: primaryColor, color: primaryTextColor }"
            >
              <Icon name="lucide:check" class="w-3.5 h-3.5" />
            </span>
            <span class="text-sm font-medium text-slate-700">{{ item }}</span>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
