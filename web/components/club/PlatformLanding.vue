<script setup lang="ts">
const config = useRuntimeConfig()
const demoClubUrl = computed(() => `http://arenaspalas.${config.public.baseDomain}:4004`)
</script>

<template>
  <div class="min-h-screen bg-slate-950 text-white flex flex-col">
    <header class="border-b border-white/10">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-teal-500 text-slate-950 font-display font-extrabold flex items-center justify-center">
            CP
          </div>
          <span class="font-display font-bold text-lg tracking-tight">ClubPro</span>
        </div>

        <div class="flex items-center gap-3">
          <NuxtLink
            to="/panel/login"
            class="px-4 py-2 rounded-lg text-sm font-semibold bg-white/10 hover:bg-white/20 transition"
          >
            Iniciar sesión
          </NuxtLink>
          <NuxtLink
            to="/admin"
            class="px-4 py-2 rounded-lg text-sm font-semibold bg-teal-500 hover:bg-teal-400 text-slate-950 transition"
          >
            Plataforma
          </NuxtLink>
        </div>
      </div>
    </header>

    <main class="flex-1 flex items-center">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-24 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
        <div class="lg:col-span-7">
          <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-teal-500/15 text-teal-300 text-xs font-semibold border border-teal-500/30">
            SaaS Multi-Tenant · Venezuela y Latam
          </span>
          <h1 class="mt-5 font-display text-4xl sm:text-5xl font-extrabold tracking-tight leading-tight">
            El sistema integral para clubes de pádel, beach tennis, pickleball y canchas deportivas.
          </h1>
          <p class="mt-5 text-base sm:text-lg text-slate-300 leading-relaxed">
            Web instantánea sin descargas para tus jugadores, reservas por WhatsApp con tasa BCV, carta digital QR para tu Resto Bar y POS integrado con caja, gastos y nómina.
          </p>

          <div class="mt-8 flex flex-wrap gap-3">
            <a
              :href="demoClubUrl"
              class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-teal-500 hover:bg-teal-400 text-slate-950 font-bold text-sm transition"
            >
              <Icon name="lucide:external-link" class="w-4 h-4" />
              <span>Ver club demo (Arenas Palas)</span>
            </a>
            <NuxtLink
              to="/panel/login"
              class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white/10 hover:bg-white/20 text-white font-semibold text-sm transition"
            >
              <Icon name="lucide:layout-dashboard" class="w-4 h-4" />
              <span>Entrar al Panel del Club</span>
            </NuxtLink>
          </div>
        </div>

        <div class="lg:col-span-5">
          <div class="rounded-2xl bg-slate-900 border border-white/10 p-6 space-y-4 shadow-2xl">
            <p class="text-xs font-semibold uppercase tracking-wider text-teal-400">
              Accesos de desarrollo (Fase 0)
            </p>
            <div class="space-y-3 text-sm">
              <div class="p-3.5 rounded-xl bg-white/5 border border-white/10">
                <p class="font-semibold text-white">Web Pública del Club Demo</p>
                <p class="text-slate-400 text-xs mt-1">{{ demoClubUrl }}</p>
              </div>
              <div class="p-3.5 rounded-xl bg-white/5 border border-white/10">
                <p class="font-semibold text-white">Panel del Club (/panel)</p>
                <p class="text-slate-400 text-xs mt-1">dueno@arenaspalas.com · password</p>
              </div>
              <div class="p-3.5 rounded-xl bg-white/5 border border-white/10">
                <p class="font-semibold text-white">Super Admin Plataforma (/admin)</p>
                <p class="text-slate-400 text-xs mt-1">admin@clubpro.app · password</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>
