<script setup lang="ts">
import type { Tenant } from '~/types/clubpro'

const props = defineProps<{
  club: Tenant
}>()

const config = useRuntimeConfig()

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
      '--club-primary': club.primary_color || '#0d9488',
      '--club-secondary': club.secondary_color || '#f59e0b',
    }"
  >
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <NuxtLink to="/" class="flex items-center gap-3 min-w-0">
          <div
            class="w-10 h-10 rounded-xl flex items-center justify-center text-white font-display font-bold text-sm shrink-0 shadow-sm"
            :style="{ backgroundColor: club.primary_color || '#0d9488' }"
          >
            {{ initials }}
          </div>
          <div class="min-w-0">
            <p class="font-display font-bold text-slate-900 truncate leading-tight">
              {{ club.name }}
            </p>
            <p v-if="club.city" class="text-xs text-slate-500 truncate">
              {{ club.city }}
            </p>
          </div>
        </NuxtLink>

        <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600">
          <NuxtLink to="/" class="hover:text-slate-900 transition">Inicio</NuxtLink>
          <NuxtLink to="/reservar" class="hover:text-slate-900 transition font-semibold text-teal-700">
            Horarios y Reservas
          </NuxtLink>
          <NuxtLink v-if="club.features?.menu_bar" to="/menu" class="hover:text-slate-900 transition">
            Carta / Menú
          </NuxtLink>
          <NuxtLink v-if="club.features?.services" to="/servicios" class="hover:text-slate-900 transition">
            Servicios
          </NuxtLink>
        </nav>

        <div class="flex items-center gap-2">
          <NuxtLink
            to="/reservar"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-sm font-semibold text-white shadow-sm hover:opacity-95 transition"
            :style="{ backgroundColor: club.primary_color || '#0d9488' }"
          >
            <Icon name="lucide:calendar-check" class="w-4 h-4" />
            <span>Reservar</span>
          </NuxtLink>
          <a
            :href="panelLoginUrl"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition"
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

    <footer id="ubicacion" class="bg-slate-900 text-slate-300 mt-16">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 py-12 grid grid-cols-1 md:grid-cols-3 gap-8">
        <div>
          <p class="font-display font-bold text-white text-lg">{{ club.name }}</p>
          <p v-if="club.address" class="mt-2 text-sm text-slate-400">{{ club.address }}</p>
          <p v-if="club.schedule_text" class="mt-2 text-sm text-slate-400">{{ club.schedule_text }}</p>
        </div>

        <div>
          <p class="text-sm font-semibold text-white uppercase tracking-wider">Contacto</p>
          <ul class="mt-3 space-y-2 text-sm">
            <li v-if="club.phone">Teléfono: {{ club.phone }}</li>
            <li v-if="club.email">Correo: {{ club.email }}</li>
            <li v-if="club.maps_url">
              <a :href="club.maps_url" target="_blank" rel="noopener" class="text-teal-400 hover:underline">
                Ver en Google Maps →
              </a>
            </li>
          </ul>
        </div>

        <div>
          <p class="text-sm font-semibold text-white uppercase tracking-wider">Redes y Reservas</p>
          <div class="mt-3 flex flex-wrap gap-2">
            <a
              v-if="whatsappHref"
              :href="whatsappHref"
              target="_blank"
              rel="noopener"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-sm text-white transition"
            >
              <Icon name="lucide:message-circle" class="w-4 h-4" />
              WhatsApp
            </a>
            <a
              v-if="club.social_links?.instagram"
              :href="club.social_links.instagram"
              target="_blank"
              rel="noopener"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-sm text-white transition"
            >
              <Icon name="lucide:instagram" class="w-4 h-4" />
              Instagram
            </a>
          </div>
          <p class="mt-6 text-xs text-slate-500">
            Impulsado por <span class="text-slate-300 font-medium">ClubPro</span>
          </p>
        </div>
      </div>
    </footer>
  </div>
</template>
