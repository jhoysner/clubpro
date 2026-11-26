<script setup lang="ts">
import type { Tenant } from '~/types/clubpro'

const props = defineProps<{
  club: Tenant & { logo_url?: string | null; cover_url?: string | null }
}>()

const primaryColor = computed(() => props.club.primary_color || '#d9ea1a')
const secondaryColor = computed(() => props.club.secondary_color || '#1438ff')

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
  <div class="bg-white text-slate-900">
    <!-- Hero Editorial Luminoso (Asimétrico sobre fondo blanco) -->
    <section class="max-w-6xl mx-auto px-4 sm:px-6 pt-12 pb-16 sm:pt-16 sm:pb-20">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-6 space-y-6">
          <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-extrabold uppercase tracking-wider text-white" :style="{ backgroundColor: secondaryColor }">
            <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: primaryColor }" />
            <span>{{ club.city || 'Barinas' }} · Club Oficial de Pádel</span>
          </div>

          <h1 class="font-display text-4xl sm:text-5xl lg:text-6xl font-black tracking-tight leading-[1.05] text-slate-950">
            Vive el pádel en
            <span :style="{ color: secondaryColor }">{{ club.name }}</span>
          </h1>

          <p class="text-base sm:text-lg text-slate-600 leading-relaxed">
            {{ club.landing_config?.tagline || 'Pistas panorámicas techadas, academia mensual y ambiente social.' }}
          </p>

          <div class="flex flex-wrap items-center gap-3 pt-1">
            <NuxtLink
              to="/reservar"
              class="inline-flex items-center gap-2 px-6 py-3.5 rounded-2xl text-sm font-extrabold text-white shadow-lg hover:opacity-95 transition"
              :style="{ backgroundColor: secondaryColor }"
            >
              <Icon name="lucide:calendar-check" class="w-5 h-5" />
              <span>Ver horarios y reservar</span>
            </NuxtLink>
            <NuxtLink
              v-if="club.features?.services"
              to="/servicios"
              class="inline-flex items-center gap-2 px-5 py-3.5 rounded-2xl text-sm font-bold border-2 text-slate-900 hover:bg-slate-50 transition"
              :style="{ borderColor: secondaryColor }"
            >
              <span>Academia y Torneos</span>
            </NuxtLink>
          </div>

          <div class="pt-3 flex flex-wrap items-center gap-4 text-xs font-semibold text-slate-500">
            <span v-if="club.schedule_text" class="inline-flex items-center gap-1.5">
              <Icon name="lucide:clock" class="w-4 h-4" :style="{ color: secondaryColor }" />
              {{ club.schedule_text }}
            </span>
            <span v-if="formattedRate" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700">
              BCV: Bs. {{ formattedRate }}
            </span>
          </div>
        </div>

        <!-- Composición fotográfica derecha con tarjeta flotante -->
        <div class="lg:col-span-6 relative">
          <div class="rounded-3xl overflow-hidden shadow-2xl border-4" :style="{ borderColor: secondaryColor }">
            <img
              v-if="club.cover_url"
              :src="club.cover_url"
              :alt="club.name"
              class="w-full h-[360px] sm:h-[420px] object-cover"
            >
          </div>
          <div
            class="mt-4 sm:mt-0 sm:absolute sm:-bottom-5 sm:-left-5 rounded-2xl px-5 py-4 shadow-xl max-w-xs"
            :style="{ backgroundColor: primaryColor, color: primaryTextColor }"
          >
            <p class="text-[11px] font-black uppercase tracking-wider opacity-80">Academia Mensual</p>
            <p class="font-display font-extrabold text-base leading-tight mt-0.5">
              Grupos de 4 · 12 clases al mes para adultos y niños
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- Bloque Destacado Azul Eléctrico: Reserva tu Pista -->
    <section class="py-16 text-white" :style="{ backgroundColor: secondaryColor }">
      <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
          <div>
            <p class="text-xs font-black uppercase tracking-widest" :style="{ color: primaryColor }">
              Disponibilidad en vivo
            </p>
            <h2 class="mt-1 font-display text-3xl sm:text-4xl font-black">
              Reserva tu pista sin descargar apps
            </h2>
          </div>
          <NuxtLink
            to="/reservar"
            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-extrabold uppercase tracking-wide self-start md:self-auto"
            :style="{ backgroundColor: primaryColor, color: primaryTextColor }"
          >
            <span>Abrir grilla de horarios</span>
            <Icon name="lucide:arrow-right" class="w-4 h-4" />
          </NuxtLink>
        </div>

        <!-- Si es club mono-deporte (1 disciplina): tarjeta panorámica a ancho completo -->
        <div v-if="liveSports.length === 1" class="mt-8">
          <NuxtLink
            v-for="sport in liveSports"
            :key="sport.id"
            :to="`/reservar?sport=${sport.slug}`"
            class="group rounded-3xl bg-white text-slate-900 overflow-hidden shadow-2xl grid grid-cols-1 lg:grid-cols-12 items-stretch hover:-translate-y-0.5 transition"
          >
            <div class="lg:col-span-6 relative min-h-[240px] lg:min-h-[280px] overflow-hidden bg-slate-900">
              <img
                v-if="sport.image_url"
                :src="sport.image_url"
                :alt="sport.name"
                class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition duration-500"
              >
              <span
                class="absolute top-4 left-4 px-3.5 py-1.5 rounded-full text-xs font-extrabold shadow"
                :style="{ backgroundColor: primaryColor, color: primaryTextColor }"
              >
                {{ sport.courts_count }} {{ sport.courts_count === 1 ? 'pista techada' : 'pistas techadas' }}
              </span>
            </div>

            <div class="lg:col-span-6 p-6 sm:p-8 flex flex-col justify-between gap-5">
              <div>
                <p class="text-xs font-extrabold uppercase tracking-wider" :style="{ color: secondaryColor }">
                  Reserva Online · Bloques en Vivo
                </p>
                <h3 class="mt-1 font-display font-black text-3xl text-slate-950">{{ sport.name }}</h3>
                <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                  Consulta disponibilidad real en nuestras {{ sport.courts_count }} pistas panorámicas techadas, elige tu horario consecutivo y reserva directo por WhatsApp con cálculo automático en USD y Bs.
                </p>
                <div class="mt-4 flex flex-wrap gap-2 text-xs font-semibold text-slate-700">
                  <span class="px-3 py-1 rounded-full bg-slate-100">Cristal panorámico</span>
                  <span class="px-3 py-1 rounded-full bg-slate-100">Techadas</span>
                  <span class="px-3 py-1 rounded-full bg-slate-100">Iluminación LED</span>
                </div>
              </div>

              <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                  <p class="text-[11px] font-semibold uppercase text-slate-400">Tarifa por hora</p>
                  <p v-if="sport.min_price_usd" class="font-display font-black text-2xl" :style="{ color: secondaryColor }">
                    Desde ${{ sport.min_price_usd }} USD
                  </p>
                </div>
                <span
                  class="inline-flex items-center gap-2 px-6 py-3 rounded-2xl text-sm font-extrabold text-white shadow-md"
                  :style="{ backgroundColor: secondaryColor }"
                >
                  <span>Elegir horario</span>
                  <Icon name="lucide:arrow-right" class="w-4 h-4" />
                </span>
              </div>
            </div>
          </NuxtLink>
        </div>

        <!-- Multi-deporte (2 o más disciplinas) -->
        <div
          v-else
          class="mt-8 grid grid-cols-1 gap-5"
          :class="liveSports.length === 2 ? 'md:grid-cols-2' : 'md:grid-cols-2 lg:grid-cols-3'"
        >
          <NuxtLink
            v-for="sport in liveSports"
            :key="sport.id"
            :to="`/reservar?sport=${sport.slug}`"
            class="group rounded-2xl bg-white text-slate-900 overflow-hidden shadow-xl hover:-translate-y-1 transition flex flex-col justify-between"
          >
            <div>
              <div v-if="sport.image_url" class="h-44 overflow-hidden relative">
                <img :src="sport.image_url" :alt="sport.name" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                <span
                  class="absolute bottom-3 left-3 px-3 py-1 rounded-full text-xs font-extrabold shadow"
                  :style="{ backgroundColor: primaryColor, color: primaryTextColor }"
                >
                  {{ sport.courts_count }} {{ sport.courts_count === 1 ? 'pista' : 'pistas' }}
                </span>
              </div>
              <div class="p-5">
                <h3 class="font-display font-black text-xl text-slate-950">{{ sport.name }}</h3>
                <p class="mt-1 text-xs text-slate-500">Bloques horarios en vivo con cálculo automático USD y Bs.</p>
              </div>
            </div>
            <div class="px-5 pb-5 pt-3 border-t border-slate-100 flex items-center justify-between">
              <span v-if="sport.min_price_usd" class="font-display font-extrabold text-lg" :style="{ color: secondaryColor }">
                Desde ${{ sport.min_price_usd }} / hora
              </span>
              <span class="text-xs font-bold text-slate-600 group-hover:text-slate-950">Reservar →</span>
            </div>
          </NuxtLink>
        </div>
      </div>
    </section>

    <!-- Sección Dividida 50/50: Beneficios / Academia + Drink Padel -->
    <section class="max-w-6xl mx-auto px-4 sm:px-6 py-16">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <!-- Izquierda: Beneficios y Club -->
        <div class="lg:col-span-5 space-y-5">
          <div>
            <p class="text-xs font-black uppercase tracking-widest" :style="{ color: secondaryColor }">
              Comunidad BPC
            </p>
            <h2 class="mt-1 font-display text-2xl sm:text-3xl font-black text-slate-950">
              Mucho más que canchas de pádel
            </h2>
            <p v-if="club.landing_config?.description" class="mt-3 text-sm text-slate-600 leading-relaxed">
              {{ club.landing_config.description }}
            </p>
          </div>

          <div class="space-y-2.5">
            <div
              v-for="item in highlights"
              :key="item"
              class="flex items-center gap-3 p-3.5 rounded-2xl bg-slate-50 border border-slate-200"
            >
              <span
                class="w-6 h-6 rounded-full flex items-center justify-center shrink-0"
                :style="{ backgroundColor: secondaryColor, color: primaryColor }"
              >
                <Icon name="lucide:check" class="w-3.5 h-3.5" />
              </span>
              <span class="text-sm font-semibold text-slate-800">{{ item }}</span>
            </div>
          </div>
        </div>

        <!-- Derecha: Drink Padel / Carta 2x2 -->
        <div v-if="club.features?.menu_bar && featuredMenu.length" class="lg:col-span-7">
          <div class="flex items-end justify-between mb-5">
            <div>
              <p class="text-xs font-black uppercase tracking-widest" :style="{ color: secondaryColor }">
                Drink Padel &amp; Pro Shop
              </p>
              <h3 class="font-display text-2xl font-black text-slate-950">Destacados de nuestra carta</h3>
            </div>
            <NuxtLink to="/menu" class="text-xs font-extrabold hover:underline" :style="{ color: secondaryColor }">
              Ver carta completa →
            </NuxtLink>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <NuxtLink
              v-for="item in featuredMenu"
              :key="item.id"
              to="/menu"
              class="group rounded-2xl border border-slate-200 overflow-hidden bg-white hover:shadow-md transition"
            >
              <div class="h-36 overflow-hidden bg-slate-100">
                <img :src="item.image_url" :alt="item.name" class="w-full h-full object-cover group-hover:scale-105 transition">
              </div>
              <div class="p-4 flex items-center justify-between gap-2">
                <div class="min-w-0">
                  <p class="font-display font-bold text-sm text-slate-900 truncate">{{ item.name }}</p>
                  <p v-if="item.category_name" class="text-[11px] text-slate-500">{{ item.category_name }}</p>
                </div>
                <div class="text-right shrink-0">
                  <p class="font-display font-black text-base" :style="{ color: secondaryColor }">${{ item.price_usd }}</p>
                </div>
              </div>
            </NuxtLink>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
