<script setup>
import LayoutMain from "@/Layouts/LayoutMain.vue";
import NotificationBar from "@/Components/NotificationBar.vue";
import { router, Head, Link } from "@inertiajs/vue3";
import { ref, computed, watch, onMounted, onUnmounted } from "vue";
import Loading from "vue-loading-overlay";
import "vue-loading-overlay/dist/css/index.css";
import { limitText } from "@/Hooks/useFormato";

const title = "Mis Ponencias";

const props = defineProps({
    speakers: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search || "");
const filterType = ref(props.filters.type || "all");
const isLoading = ref(false);
const isFilterOpen = ref(false);
const filterDropdownRef = ref(null);

let searchTimeout;
watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 300);
});

watch(filterType, () => applyFilters());

const applyFilters = () => {
    isLoading.value = true;
    router.get(
        route('speakers.index'),
        { search: search.value, type: filterType.value },
        {
            preserveState: true,
            replace: true,
            onFinish: () => (isLoading.value = false),
        }
    );
};

const cleanFilters = () => {
    search.value = "";
    filterType.value = "all";
};

const filterOptions = [
    { value: "all", label: "Todos" },
    { value: "workshop", label: "Tallerista" },
    { value: "lecturer", label: "Conferencista" },
];

const currentFilterLabel = computed(() => {
    const found = filterOptions.find(opt => opt.value === filterType.value);
    return found ? found.label : "Filtro";
});

const selectFilter = (value) => {
    filterType.value = value;
    isFilterOpen.value = false;
};

const handleClickOutside = (event) => {
    if (filterDropdownRef.value && !filterDropdownRef.value.contains(event.target)) {
        isFilterOpen.value = false;
    }
};

onMounted(() => document.addEventListener("click", handleClickOutside));
onUnmounted(() => document.removeEventListener("click", handleClickOutside));

const deleteSpeaker = (id) => {
    if (confirm("¿Estás seguro de que deseas eliminar esta ponencia?")) {
        router.delete(route('speakers.destroy', id), { preserveScroll: true });
    }
};

const getPaginatorLabel = (label) => {
    if (label.includes("Previous") || label.includes("Anterior") || label.includes("&laquo;")) {
        return '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>';
    }
    if (label.includes("Next") || label.includes("Siguiente") || label.includes("&raquo;")) {
        return '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>';
    }
    return label;
};
</script>

<template>
  <div>
    <Head :title="title" />
    <!-- AQUÍ ESTÁ LA MAGIA: LayoutMain en lugar de AuthenticatedLayout -->
    <LayoutMain>
      
      <!-- BANNER SUPERIOR -->
      <div class="relative bg-white border border-gray-200 rounded-xl overflow-hidden mb-5 shadow-sm flex items-center min-h-[85px] w-full">
        <div class="absolute inset-y-0 right-0 w-[50%] overflow-hidden pointer-events-none hidden md:block z-0">
          <img src="/img/azul.png" alt="TecNM" class="absolute right-6 top-1/2 -translate-y-1/2 h-20 w-auto opacity-30 grayscale object-contain" />
          <div class="absolute -top-10 -bottom-10 right-[25%] w-10 bg-[#15396F] -skew-x-12"></div>
          <div class="absolute -top-10 -bottom-10 right-[36%] w-2.5 bg-[#7cb0f7] -skew-x-12"></div>
        </div>
        <div class="relative z-10 px-6 py-4 flex items-center w-full md:w-3/4">
          <div class="w-11 h-11 rounded-full bg-[#15396F] flex items-center justify-center text-white shadow-sm flex-shrink-0">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 14c1.66 0 2.99-1.34 2.99-3L15 5c0-1.66-1.34-3-3-3S9 3.34 9 5v6c0 1.66 1.34 3 3 3zm5.3-3c0 3-2.54 5.1-5.3 5.1S6.7 14 6.7 11H5c0 3.41 2.72 6.23 6 6.72V21h2v-3.28c3.28-.48 6-3.3 6-6.72h-1.7z"/></svg>
          </div>
          <div class="h-8 w-[2px] bg-[#15396F] mx-4 flex-shrink-0"></div>
          <div>
            <h1 class="text-xl md:text-2xl font-bold text-[#15396F] tracking-wide">{{ title }}</h1>
            <p class="text-xs md:text-sm text-gray-500 mt-0.5">Consulta y administra tus participaciones como tallerista o conferencista</p>
          </div>
        </div>
      </div>

      <div class="mb-4 space-y-2">
        <NotificationBar v-if="$page.props.flash?.success" color="success" outline="false">{{ $page.props.flash.success }}</NotificationBar>
      </div>

      <!-- BARRA DE FILTROS -->
      <div class="flex flex-col xl:flex-row justify-between items-start xl:items-center gap-4 mb-6">
        <div class="flex flex-col md:flex-row w-full xl:w-auto items-start md:items-center gap-3">
          
          <div class="relative w-full sm:w-[300px] lg:w-[350px]">
            <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
              <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <input type="search" v-model="search" class="bg-white border border-gray-300 text-gray-900 text-sm rounded-full focus:ring-[#15396F] focus:border-[#15396F] block w-full pl-11 p-2.5 shadow-sm" placeholder="Buscar por tema o especialidad..." />
          </div>

          <div class="relative w-full md:w-auto" ref="filterDropdownRef">
            <button type="button" @click="isFilterOpen = !isFilterOpen" class="w-full md:w-auto flex items-center justify-between gap-2 px-5 py-2.5 bg-white border border-[#15396F] text-[#15396F] rounded-full text-sm font-medium hover:bg-blue-50 transition-colors shadow-sm">
              <div class="flex items-center gap-2">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M10 18h4v-2h-4v2zM3 6v2h18V6H3zm3 7h12v-2H6v2z" /></svg>
                <span>{{ currentFilterLabel }}</span>
              </div>
              <svg class="w-3 h-3 transition-transform duration-200" :class="{ 'rotate-180': isFilterOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
            </button>

            <div v-if="isFilterOpen" class="absolute z-20 left-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-gray-100 py-1 overflow-hidden">
              <button v-for="option in filterOptions" :key="option.value" @click="selectFilter(option.value)" type="button" class="w-full text-left px-4 py-3 text-sm flex items-center gap-3 transition-colors" :class="filterType === option.value ? 'bg-blue-50 text-[#15396F] font-semibold' : 'text-gray-700 hover:bg-gray-50'">
                {{ option.label }}
              </button>
            </div>
          </div>

          <button @click="cleanFilters" type="button" class="p-2.5 text-gray-500 bg-white hover:bg-gray-100 rounded-lg border border-gray-300 shadow-sm transition-colors flex-shrink-0" title="Limpiar filtros">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M19 4h-3.5l-1-1h-5l-1 1H5v2h14V4zM6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM8 9h8v10H8V9z"/></svg>
          </button>
        </div>

        <div class="flex flex-row flex-wrap gap-3 w-full xl:w-auto mt-4 xl:mt-0 justify-start xl:justify-end">
          <Link :href="route('speakers.create')" class="flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-medium text-white bg-[#15396F] hover:bg-[#0f2853] rounded-full transition-colors shadow-sm cursor-pointer z-10 relative">
            <svg class="w-4 h-4 pointer-events-none" fill="currentColor" viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z" /></svg>
            Nueva Ponencia
          </Link>
        </div>
      </div>

      <!-- TABLA -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-4">
        <div class="overflow-x-auto">
          <table class="w-full text-sm text-left text-gray-500">
            <thead class="text-xs text-white uppercase bg-[#15396F]">
              <tr>
                <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50">Tema</th>
                <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50 w-32">Tipo</th>
                <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50">Horas</th>
                <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50">Especialidad</th>
                <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50">Convocatoria</th>
                <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50">Institución</th>
                <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50 w-24">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <template v-if="speakers && speakers.data && speakers.data.length > 0">
                <tr v-for="item in speakers.data" :key="item.id" class="bg-white border-b border-gray-100 hover:bg-gray-50 transition-colors">
                  <td class="px-4 py-4 text-gray-800 font-medium border-l border-gray-100">{{ limitText(item.topic_name, 50) }}</td>
                  <td class="px-4 py-4 text-center border-l border-gray-100">
                    <span v-if="item.type === 'workshop'" class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-bold bg-blue-100 text-blue-700">Tallerista</span>
                    <span v-else class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-bold bg-purple-100 text-purple-700">Conferencista</span>
                  </td>
                  <td class="px-4 py-4 text-gray-700 text-center whitespace-nowrap border-l border-gray-100">{{ item.hours }}</td>
                  <td class="px-4 py-4 text-gray-600 border-l border-gray-100">{{ item.specialty }}</td>
                  <td class="px-4 py-4 text-gray-600 border-l border-gray-100">{{ item.call?.name || '—' }}</td>
                  <td class="px-4 py-4 text-gray-500 text-xs border-l border-gray-100">{{ item.institution_provenance }}</td>
                  <td class="px-4 py-4 border-l border-gray-100">
                    <div class="flex justify-center gap-2">
                      <Link :href="route('speakers.edit', item.id)" class="bg-[#0d6efd] hover:bg-blue-700 text-white p-2 rounded-lg shadow-sm transition-colors" title="Editar">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                      </Link>
                      <button @click="deleteSpeaker(item.id)" class="bg-[#dc3545] hover:bg-red-700 text-white shadow-sm p-2 rounded-lg transition-colors" title="Eliminar">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                      </button>
                    </div>
                  </td>
                </tr>
              </template>
              <tr v-else>
                <td colspan="7" class="px-4 py-8 text-center text-gray-500">No se encontraron ponencias registradas.</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- PAGINACIÓN -->
        <div v-if="speakers && speakers.links" class="relative pb-12">
          <div class="flex items-center justify-center gap-4 w-full mt-6 mb-6 px-4 md:px-8 relative z-10">
            <div class="h-px bg-gray-200 flex-1"></div>
            <svg class="w-7 h-7 text-[#15396F] bg-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            <div class="h-px bg-gray-200 flex-1"></div>
          </div>
          <div class="flex flex-col lg:flex-row justify-between items-center gap-6 px-4 md:px-8 mb-4 relative z-10">
            <div class="flex items-center gap-3 bg-[#f4f7f9] border border-gray-200 px-4 py-2.5 rounded-xl shadow-sm w-full lg:w-auto flex-shrink-0">
              <div class="w-7 h-7 rounded-full bg-[#15396F] flex items-center justify-center flex-shrink-0 shadow-sm"><span class="text-white text-sm font-serif font-bold italic">i</span></div>
              <div class="text-[13px] text-gray-500 leading-tight">
                Mostrando registros del <span class="font-bold text-[#15396F]">{{ speakers.from || 0 }}</span> al <span class="font-bold text-[#15396F]">{{ speakers.to || 0 }}</span><br />
                de un total de <span class="font-bold text-[#15396F]">{{ speakers.total || 0 }}</span> registros
              </div>
            </div>
            <div class="flex flex-wrap items-center justify-center lg:justify-end gap-2 w-full lg:max-w-[500px]">
              <template v-for="(link, k) in speakers.links" :key="k">
                <Link v-if="link.url" :href="link.url" class="w-10 h-10 flex items-center justify-center rounded-md border text-sm font-semibold transition-all duration-200 shadow-sm" :class="link.active ? 'bg-[#15396F] text-white border-[#15396F]' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50 hover:border-gray-400'">
                  <span v-html="getPaginatorLabel(link.label)"></span>
                </Link>
                <span v-else class="w-10 h-10 flex items-center justify-center rounded-md border border-gray-300 bg-white text-gray-400 text-sm font-semibold cursor-not-allowed shadow-sm" v-html="getPaginatorLabel(link.label)"></span>
              </template>
            </div>
          </div>
          <svg class="absolute bottom-0 left-0 w-48 h-16 pointer-events-none z-0" viewBox="0 0 100 50" preserveAspectRatio="none"><polygon points="0,50 100,50 0,10" fill="#807E82" /><polygon points="0,10 100,50 0,4" fill="#15396F" /></svg>
          <svg class="absolute bottom-0 right-0 w-48 h-16 pointer-events-none z-0" viewBox="0 0 100 50" preserveAspectRatio="none"><polygon points="100,50 0,50 100,10" fill="#807E82" /><polygon points="100,10 0,50 100,4" fill="#15396F" /></svg>
        </div>
      </div>

      <div class="vl-parent">
        <loading v-model:active="isLoading" :can-cancel="false" :is-full-page="true" />
      </div>
    </LayoutMain>
  </div>
</template>