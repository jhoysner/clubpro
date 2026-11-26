<script setup lang="ts">
definePageMeta({
  middleware: 'auth-panel',
})

const { request } = useApi()

const loading = ref(true)
const services = ref<any[]>([])
const showModal = ref(false)
const editingId = ref<number | null>(null)
const saving = ref(false)
const formError = ref('')
const imageFile = ref<File | null>(null)

const form = reactive({
  category: 'academy',
  title: '',
  subtitle: '',
  description: '',
  schedule_text: '',
  price_label: '',
  whatsapp_message: '',
  is_published: true,
})

const categoryLabels: Record<string, string> = {
  academy: 'Academia / Clases',
  tournament: 'Torneos y Ligas',
  kids_zone: 'Parque Infantil',
  events: 'Eventos / Cumpleaños',
  shop: 'Tienda / Pro Shop',
  other: 'Otro servicio',
}

async function loadServices() {
  loading.value = true
  try {
    const res = await request<{ services: any[] }>('/api/panel/services')
    services.value = res.services
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editingId.value = null
  imageFile.value = null
  formError.value = ''
  Object.assign(form, {
    category: 'academy',
    title: '',
    subtitle: '',
    description: '',
    schedule_text: '',
    price_label: '',
    whatsapp_message: '',
    is_published: true,
  })
  showModal.value = true
}

function openEdit(svc: any) {
  editingId.value = svc.id
  imageFile.value = null
  formError.value = ''
  Object.assign(form, {
    category: svc.category,
    title: svc.title,
    subtitle: svc.subtitle || '',
    description: svc.description || '',
    schedule_text: svc.schedule_text || '',
    price_label: svc.price_label || '',
    whatsapp_message: svc.whatsapp_message || '',
    is_published: Boolean(svc.is_published),
  })
  showModal.value = true
}

function onFileChange(e: Event) {
  const input = e.target as HTMLInputElement
  imageFile.value = input.files?.[0] ?? null
}

async function saveService() {
  saving.value = true
  formError.value = ''
  try {
    const fd = new FormData()
    fd.append('category', form.category)
    fd.append('title', form.title)
    if (form.subtitle) fd.append('subtitle', form.subtitle)
    if (form.description) fd.append('description', form.description)
    if (form.schedule_text) fd.append('schedule_text', form.schedule_text)
    if (form.price_label) fd.append('price_label', form.price_label)
    if (form.whatsapp_message) fd.append('whatsapp_message', form.whatsapp_message)
    fd.append('is_published', form.is_published ? '1' : '0')
    if (imageFile.value) fd.append('image', imageFile.value)

    if (editingId.value) {
      await request(`/api/panel/services/${editingId.value}`, { method: 'POST', body: fd })
    } else {
      await request('/api/panel/services', { method: 'POST', body: fd })
    }
    showModal.value = false
    await loadServices()
  } catch (e: any) {
    formError.value = errorMessage(e, 'No se pudo guardar el servicio.')
  } finally {
    saving.value = false
  }
}

async function deleteService(svc: any) {
  if (!confirm(`¿Eliminar "${svc.title}"?`)) return
  await request(`/api/panel/services/${svc.id}`, { method: 'DELETE' })
  await loadServices()
}

onMounted(loadServices)
</script>

<template>
  <PanelShell>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h2 class="font-display text-2xl font-bold text-slate-900">Servicios del Club</h2>
          <p class="text-sm text-slate-500">
            Academia, torneos, parque infantil, eventos privados y servicios visibles en tu web pública.
          </p>
        </div>
        <button
          type="button"
          class="px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold transition"
          @click="openCreate"
        >
          + Nuevo servicio
        </button>
      </div>

      <div v-if="loading" class="py-12 text-center text-sm text-slate-500">Cargando servicios...</div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div
          v-for="svc in services"
          :key="svc.id"
          class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm flex flex-col justify-between"
        >
          <div>
            <img v-if="svc.image_url" :src="svc.image_url" :alt="svc.title" class="w-full h-40 object-cover bg-slate-100">
            <div class="p-5">
              <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-teal-50 text-teal-800">
                  {{ categoryLabels[svc.category] || svc.category }}
                </span>
                <span
                  class="text-xs font-semibold px-2 py-0.5 rounded-full"
                  :class="svc.is_published ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'"
                >
                  {{ svc.is_published ? 'Publicado' : 'Oculto' }}
                </span>
              </div>
              <h3 class="mt-3 font-display font-bold text-lg text-slate-900">{{ svc.title }}</h3>
              <p v-if="svc.subtitle" class="text-xs text-slate-500 mt-0.5">{{ svc.subtitle }}</p>
              <p v-if="svc.description" class="text-xs text-slate-600 mt-2 line-clamp-3">{{ svc.description }}</p>
              <p v-if="svc.price_label" class="text-xs font-bold text-slate-800 mt-3">{{ svc.price_label }}</p>
            </div>
          </div>

          <div class="px-5 py-3 border-t border-slate-100 flex justify-end gap-2">
            <button type="button" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50" @click="openEdit(svc)">
              Editar
            </button>
            <button type="button" class="px-3 py-1.5 rounded-lg border border-red-200 text-xs font-semibold text-red-600 hover:bg-red-50" @click="deleteService(svc)">
              Eliminar
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
        <h3 class="font-display text-lg font-bold text-slate-900">
          {{ editingId ? 'Editar servicio' : 'Nuevo servicio del club' }}
        </h3>

        <form class="mt-4 space-y-3" @submit.prevent="saveService">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Categoría</label>
              <select v-model="form.category" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option v-for="(label, key) in categoryLabels" :key="key" :value="key">{{ label }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Precio orientativo</label>
              <input v-model="form.price_label" type="text" placeholder="Ej. Desde $35 / mes" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Título *</label>
            <input v-model="form.title" required type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Subtítulo</label>
            <input v-model="form.subtitle" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Descripción</label>
            <textarea v-model="form.description" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Horario</label>
            <input v-model="form.schedule_text" type="text" placeholder="Martes y Jueves · 4:00 pm" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Mensaje prellenado WhatsApp</label>
            <input v-model="form.whatsapp_message" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Foto (se optimiza a WebP)</label>
            <input type="file" accept="image/*" class="text-xs" @change="onFileChange">
          </div>

          <label class="flex items-center gap-2 text-sm text-slate-700">
            <input v-model="form.is_published" type="checkbox">
            <span>Publicado en la web pública</span>
          </label>

          <div v-if="formError" class="text-xs text-red-600">{{ formError }}</div>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" class="px-4 py-2 rounded-xl border border-slate-300 text-sm" @click="showModal = false">
              Cancelar
            </button>
            <button type="submit" :disabled="saving" class="px-4 py-2 rounded-xl bg-teal-600 text-white text-sm font-semibold">
              {{ saving ? 'Guardando...' : 'Guardar' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </PanelShell>
</template>
