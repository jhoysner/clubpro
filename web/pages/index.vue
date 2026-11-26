<script setup lang="ts">
const { isPlatformHost } = useHostContext()
const { data, error } = await usePublicClub()

const club = computed(() => data.value?.club ?? null)
const errorStatus = computed(() => (error.value as any)?.statusCode ?? (error.value as any)?.status ?? null)
const isSuspended = computed(() => errorStatus.value === 403)

useSeoMeta({
  title: () => (club.value ? `${club.value.name} — Reservas y Horarios` : 'ClubPro — Sistema Integral para Clubes Deportivos'),
  ogTitle: () => (club.value ? `${club.value.name} — Reservas y Horarios` : 'ClubPro'),
  description: () =>
    club.value?.landing_config?.tagline ||
    'Consulta horarios libres en vivo y reserva tu cancha al instante por WhatsApp.',
  ogDescription: () =>
    club.value?.landing_config?.tagline ||
    'Consulta horarios libres en vivo y reserva tu cancha al instante por WhatsApp.',
})
</script>

<template>
  <PlatformLanding v-if="isPlatformHost" />

  <ClubShell v-else-if="club" :club="club">
    <ClubPublicHome :club="club" />
  </ClubShell>

  <div v-else class="min-h-screen flex items-center justify-center bg-slate-50 px-4">
    <div class="max-w-md w-full bg-white rounded-2xl border border-slate-200 p-8 text-center shadow-sm">
      <div
        class="w-14 h-14 mx-auto rounded-2xl flex items-center justify-center"
        :class="isSuspended ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600'"
      >
        <Icon :name="isSuspended ? 'lucide:shield-alert' : 'lucide:search-x'" class="w-7 h-7" />
      </div>
      <h1 class="mt-4 font-display text-xl font-bold text-slate-900">
        {{ isSuspended ? 'Club suspendido temporalmente' : 'Club no encontrado' }}
      </h1>
      <p class="mt-2 text-sm text-slate-600">
        {{
          isSuspended
            ? 'Este club deportivo se encuentra temporalmente inactivo. Si eres administrador, contacta al soporte de ClubPro.'
            : 'No encontramos un club registrado en esta dirección. Verifica el enlace o intenta nuevamente.'
        }}
      </p>
    </div>
  </div>
</template>
