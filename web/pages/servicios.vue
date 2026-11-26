<script setup lang="ts">
const { host, isPlatformHost } = useHostContext()
const apiBase = useApiBase()
const { data: clubData, error: clubError } = await usePublicClub()

const club = computed(() => clubData.value?.club ?? null)

const { data: servicesData } = await useAsyncData(
  `public-services-${host}`,
  async () => {
    if (isPlatformHost || !club.value) return { services: [] }
    return await $fetch<{ services: any[] }>('/api/public/services', {
      baseURL: apiBase,
      headers: { Accept: 'application/json', 'X-Tenant-Host': host },
    })
  },
  { server: true },
)

const services = computed(() => servicesData.value?.services ?? [])

const categoryLabels: Record<string, string> = {
  academy: 'Academia y Clases',
  tournament: 'Torneos y Ligas',
  kids_zone: 'Parque Infantil',
  events: 'Eventos y Cumpleaños',
  shop: 'Tienda / Pro Shop',
  other: 'Servicios del Club',
}

useSeoMeta({
  title: () => (club.value ? `Servicios — ${club.value.name}` : 'Servicios — ClubPro'),
  ogTitle: () => (club.value ? `Servicios y Academia — ${club.value.name}` : 'ClubPro'),
  description: () =>
    club.value
      ? `Conoce la academia, torneos, parque infantil y eventos privados de ${club.value.name}.`
      : 'Servicios del club deportivo.',
})
</script>

<template>
  <ClubShell v-if="club && !isPlatformHost" :club="club">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-10">
      <div class="max-w-2xl">
        <p class="text-xs font-bold uppercase tracking-wider text-teal-700">Servicios del Club</p>
        <h1 class="mt-1 font-display text-3xl font-extrabold text-slate-900">
          Más que canchas: vive la experiencia completa en {{ club.name }}
        </h1>
        <p class="mt-2 text-sm text-slate-600">
          Escríbenos directo por WhatsApp para inscribirte en la academia, reservar un evento o consultar próximos torneos.
        </p>
      </div>

      <div v-if="!services.length" class="mt-8 bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
        Este club aún no ha publicado servicios adicionales.
      </div>

      <div v-else class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6">
        <article
          v-for="svc in services"
          :key="svc.id"
          class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col justify-between"
        >
          <div>
            <div v-if="svc.image_url" class="h-48 w-full bg-slate-100 overflow-hidden">
              <img :src="svc.image_url" :alt="svc.title" class="w-full h-full object-cover">
            </div>
            <div class="p-6">
              <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-teal-50 text-teal-800 border border-teal-200">
                {{ categoryLabels[svc.category] || svc.category }}
              </span>
              <h2 class="mt-3 font-display text-xl font-bold text-slate-900">{{ svc.title }}</h2>
              <p v-if="svc.subtitle" class="mt-1 text-sm font-medium text-slate-600">{{ svc.subtitle }}</p>
              <p v-if="svc.description" class="mt-3 text-sm text-slate-600 leading-relaxed">{{ svc.description }}</p>

              <div class="mt-4 flex flex-wrap gap-3 text-xs text-slate-500">
                <span v-if="svc.schedule_text" class="inline-flex items-center gap-1.5">
                  <Icon name="lucide:clock" class="w-3.5 h-3.5 text-teal-600" />
                  {{ svc.schedule_text }}
                </span>
                <span v-if="svc.price_label" class="inline-flex items-center gap-1.5 font-semibold text-slate-800">
                  <Icon name="lucide:tag" class="w-3.5 h-3.5 text-amber-600" />
                  {{ svc.price_label }}
                </span>
              </div>
            </div>
          </div>

          <div class="px-6 pb-6">
            <a
              v-if="svc.whatsapp_url"
              :href="svc.whatsapp_url"
              target="_blank"
              rel="noopener"
              class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition"
            >
              <Icon name="lucide:message-circle" class="w-4 h-4" />
              <span>Consultar por WhatsApp</span>
            </a>
          </div>
        </article>
      </div>
    </div>
  </ClubShell>

  <div v-else class="min-h-screen flex items-center justify-center bg-slate-50 px-4">
    <div class="max-w-md w-full bg-white rounded-2xl border border-slate-200 p-8 text-center">
      <h1 class="font-display text-xl font-bold text-slate-900">
        {{ (clubError as any)?.statusCode === 403 ? 'Club suspendido temporalmente' : 'Abre esta página desde el subdominio de un club' }}
      </h1>
    </div>
  </div>
</template>
