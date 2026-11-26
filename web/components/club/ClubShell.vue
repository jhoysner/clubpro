<script setup lang="ts">
import type { Tenant } from '~/types/clubpro'

const props = defineProps<{
  club: Tenant & { logo_url?: string | null; cover_url?: string | null }
}>()

const config = useRuntimeConfig()
const route = useRoute()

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

const initials = computed(() => {
  const parts = props.club.name.trim().split(' ').filter(Boolean)
  return parts.slice(0, 2).map((p) => p[0]?.toUpperCase() || '').join('') || 'CP'
})

const whatsappHref = computed(() => {
  if (!props.club.whatsapp) return null
  const text = encodeURIComponent(`Hola ${props.club.name}, quiero consultar horarios disponibles.`)
  return `https://wa.me/${props.club.whatsapp}?text=${text}`
})

const panelLoginUrl = computed(() => `${config.public.platformUrl}/panel/login`)
</script>

<template>
  <div
    class="min-h-screen flex flex-col bg-slate-50 text-slate-900"
    :style="{
      '--club-primary': primaryColor,
      '--club-secondary': secondaryColor,
    }"
  >
    <header
      class="sticky top-0 z-30 backdrop-blur border-b border-white/10 text-white"
      :style="{ backgroundColor: secondaryColor }"
    >
      <div class="max-w-6xl mx-auto px-4 sm:px-6 h-20 py-2 flex items-center justify-between gap-4">
        <NuxtLink to="/" class="flex items-center gap-3 min-w-0">
          <img
            v-if="club.logo_url"
            :src="club.logo_url"
            :alt="club.name"
            class="h-16 w-auto max-w-[260px] rounded-lg object-contain shrink-0"
          >
          <div
            v-else
            class="w-10 h-10 rounded-xl flex items-center justify-center font-display font-bold text-sm shrink-0 shadow-sm"
            :style="{ backgroundColor: primaryColor, color: primaryTextColor }"
          >
            {{ initials }}
          </div>
          <div v-if="!club.logo_url" class="min-w-0">
            <p class="font-display font-bold text-white truncate leading-tight">
              {{ club.name }}
            </p>
            <p v-if="club.city" class="text-xs text-slate-300 truncate">
              {{ club.city }}
            </p>
          </div>
        </NuxtLink>

        <nav class="hidden md:flex items-center gap-6 text-sm font-semibold text-white/90">
          <NuxtLink
            to="/"
            class="hover:text-white transition"
            :style="route.path === '/' ? { color: primaryColor } : undefined"
          >
            Inicio
          </NuxtLink>
          <NuxtLink
            to="/reservar"
            class="hover:text-white transition font-semibold"
            :style="route.path.startsWith('/reservar') ? { color: primaryColor } : undefined"
          >
            Horarios y Reservas
          </NuxtLink>
          <NuxtLink
            v-if="club.features?.menu_bar"
            to="/menu"
            class="hover:text-white transition"
            :style="route.path.startsWith('/menu') ? { color: primaryColor } : undefined"
          >
            Carta / Menú
          </NuxtLink>
          <NuxtLink
            v-if="club.features?.services"
            to="/servicios"
            class="hover:text-white transition"
            :style="route.path.startsWith('/servicios') ? { color: primaryColor } : undefined"
          >
            Servicios
          </NuxtLink>
        </nav>

        <div class="flex items-center gap-2">
          <NuxtLink
            to="/reservar"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-sm font-bold shadow-sm hover:opacity-95 transition"
            :style="{ backgroundColor: primaryColor, color: primaryTextColor }"
          >
            <Icon name="lucide:calendar-check" class="w-4 h-4" />
            <span>Reservar</span>
          </NuxtLink>
          <a
            :href="panelLoginUrl"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-semibold text-white/90 hover:text-white hover:bg-white/15 transition"
          >
            <Icon name="lucide:lock" class="w-4 h-4" />
            <span class="hidden sm:inline">Panel</span>
          </a>
        </div>
      </div>
    </header>

    <main class="flex-1">
      <slot />
    </main>

    <footer id="ubicacion" class="text-white/90 mt-16 border-t border-white/15" :style="{ backgroundColor: secondaryColor }">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 py-12 grid grid-cols-1 md:grid-cols-3 gap-8">
        <div>
          <img
            v-if="club.logo_url"
            :src="club.logo_url"
            :alt="club.name"
            class="h-12 w-auto object-contain mb-3 rounded-lg"
          >
          <p class="font-display font-bold text-white text-lg">{{ club.name }}</p>
          <p v-if="club.address" class="mt-2 text-sm text-white/85">{{ club.address }}</p>
          <p v-if="club.schedule_text" class="mt-2 text-sm text-white/85">{{ club.schedule_text }}</p>
        </div>

        <div>
          <p class="text-sm font-bold text-white uppercase tracking-wider">Contacto</p>
          <ul class="mt-3 space-y-2 text-sm text-white/90">
            <li v-if="club.phone">Teléfono: {{ club.phone }}</li>
            <li v-if="club.email">Correo: {{ club.email }}</li>
            <li v-if="club.maps_url">
              <a
                :href="club.maps_url"
                target="_blank"
                rel="noopener"
                class="font-bold hover:underline"
                :style="{ color: primaryColor }"
              >
                Ver en Google Maps →
              </a>
            </li>
          </ul>
        </div>

        <div>
          <p class="text-sm font-bold text-white uppercase tracking-wider">Redes y Reservas</p>
          <div class="mt-3 flex flex-wrap gap-2">
            <a
              v-if="whatsappHref"
              :href="whatsappHref"
              target="_blank"
              rel="noopener"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white/15 hover:bg-white/25 text-sm font-semibold text-white transition"
            >
              <Icon name="lucide:message-circle" class="w-4 h-4" />
              WhatsApp
            </a>
            <a
              v-if="club.social_links?.instagram"
              :href="club.social_links.instagram"
              target="_blank"
              rel="noopener"
              class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white/15 hover:bg-white/25 text-sm font-semibold text-white transition"
            >
              <Icon name="lucide:instagram" class="w-4 h-4" />
              Instagram
            </a>
          </div>
          <p class="mt-6 text-xs text-white/75">
            Impulsado por <span class="text-white font-bold">ClubPro</span>
          </p>
        </div>
      </div>
    </footer>
  </div>
</template>
