<script setup>
import { Head } from "@inertiajs/vue3";
import { ref, onMounted, onBeforeUnmount, computed, watch } from "vue";
import { router } from "@inertiajs/vue3";
import {
  mdiBookEducation, mdiChartTimelineVariant, mdiBullhorn, mdiCalendar,
  mdiFileDocument, mdiAccountGroup, mdiDownload, mdiOpenInNew,
} from "@mdi/js";
import SectionMain from "@/Components/SectionMain.vue";
// 👇 CAMBIO 1: Importamos LayoutMain en lugar de AuthenticatedLayout
import LayoutMain from "@/Layouts/LayoutMain.vue"; 
import HeadLogo from "@/Components/HeadLogo.vue";
import BaseIcon from "@/Components/BaseIcon.vue"; 
import { Chart, registerables } from "chart.js";
import { debounce } from "lodash";

const props = defineProps({
  data: { type: Object, default: null },
  role: { type: String, required: true },
  isSuperAdmin: { type: Boolean, default: false },
  programs: { type: Array, required: true },
  areas: { type: Array, required: true },
  articleTypes: { type: Array, required: true },
  filters: { type: Object, default: () => ({}) },
  totalFilteredArticles: { type: Number, default: 0 },
  articleCountsByType: { type: Array, default: () => [] },
  userCalls: { type: Array, default: () => [] },
});

// --- LÓGICA DEL MODAL PDF ---
const showPdfModal = ref(false);
const selectedPdfUrl = ref('');
const selectedCallTitle = ref('');

const openPdfModal = (call) => {
    selectedCallTitle.value = call.title;
    
    if (call.file && call.file.path) {
        selectedPdfUrl.value = `/storage/${call.file.path}`;
    } 
    else if (call.files && call.files.length > 0) {
        const pdfFile = call.files.find(f => f.mime_type === 'application/pdf' || f.name.endsWith('.pdf'));
        selectedPdfUrl.value = pdfFile ? `/storage/${pdfFile.path}` : '';
    } 
    else {
        selectedPdfUrl.value = '';
    }

    showPdfModal.value = true;
};

const closePdfModal = () => {
    showPdfModal.value = false;
    selectedPdfUrl.value = '';
    selectedCallTitle.value = '';
};

// --- PLANTILLAS ---
const allTemplates = [
  {
    title: "Artículo Congreso",
    description: "Resultados de desarrollos, innovatec, verano científico o estadías. Sugerido para licenciatura. Máx. 6 autores.",
    downloads: [
      { label: "Word", link: "/download/ArtículoCongreso(4-6 hojas).docx", filename: "ArtículoCongreso(4-6 hojas).docx", type: "file" },
      { label: "LaTeX", link: "/download/plantilla_latex_4to_CITCA.zip", filename: "plantilla_latex_4to_CITCA.zip", type: "file" },
    ],
  },
  {
    title: "Artículo Revista",
    description: "Investigación científica con rigor teórico y matemático. Sugerido para investigadores y posgrado. Más de 6 págs.",
    downloads: [
      { label: "Word", link: "/download/office_2-0.zip", filename: "office_2-0.zip", type: "file" },
      { label: "LaTeX", link: "/download/latex-1.4.zip", filename: "latex-1.4.zip", type: "file" },
    ],
  },
  {
    title: "Póster Científico",
    description: "Presentación clara y visual de resultados o avances de una investigación científica para audiencia especializada.",
    downloads: [
      { label: "PPT", link: "/download/poster_cientifico_4to_CITCA.pptx", filename: "poster_cientifico_4to_CITCA.pptx", type: "file" },
      { label: "Canva", link: "https://www.canva.com/design/DAGfAJcZYcc/BS61YSpbSKpfPUdlMPByMg/view", type: "link" },
    ],
  },
  {
    title: "Póster Divulgación",
    description: "Comunicación de información científica de manera accesible para público no especializado. Busca educar e informar.",
    downloads: [
      { label: "PPT", link: "/download/poster_divulgacion_4to_CITCA.pptx", filename: "poster_divulgacion_4to_CITCA.pptx", type: "file" },
      { label: "Canva", link: "https://www.canva.com/design/DAGe_2PZq_Y/HHOFJMDlgM7DYr_Jrq3eww/view", type: "link" },
    ],
  },
];

const isAdmin = computed(() => {
  return props.isSuperAdmin;
});

const selectedType = ref(props.filters.type ?? "all");
const dateStart = ref(props.filters.date_start ?? "");
const dateEnd = ref(props.filters.date_end ?? "");
const programsType = ref(props.filters.program_id ?? "all");
const areasType = ref(props.filters.area_id ?? "all");
const isLoading = ref(false);

const filteredAreas = computed(() => {
  if (programsType.value === "all") return props.areas;
  return props.areas.filter((area) => area.program_id == programsType.value);
});

Chart.register(...registerables);
let myChart = null;

const hasFilters = computed(() => {
  return (
    programsType.value !== "all" ||
    areasType.value !== "all" ||
    selectedType.value !== "all" ||
    dateStart.value !== "" ||
    dateEnd.value !== ""
  );
});

const chartConfig = computed(() => {
  if (!hasFilters.value) {
    return {
      type: "pie",
      data: {
        labels: props.articleTypes.map((type) => type.name),
        datasets: [
          {
            data: props.articleTypes.map((type) => {
              const countData = props.articleCountsByType.find(
                (item) => item.article_type_id === type.id
              );
              return countData ? countData.count : 0;
            }),
            backgroundColor: ["#15396F", "#10b981", "#f59e0b", "#06b6d4", "rgba(153, 102, 255, 0.7)", "rgba(255, 159, 64, 0.7)"],
            borderColor: ["#15396F", "#10b981", "#f59e0b", "#06b6d4", "#8b5cf6", "#f97316"],
            borderWidth: 1,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function (context) {
                let label = context.label || "";
                if (label) label += ": ";
                if (context.parsed !== null) {
                  const total = context.dataset.data.reduce((acc, value) => acc + value, 0);
                  const value = context.parsed;
                  const percentage = total > 0 ? ((value / total) * 100).toFixed(2) : 0;
                  label += `${value} (${percentage}%)`;
                }
                return label;
              },
            },
          },
        },
      },
    };
  } else {
    return {
      type: "bar",
      data: {
        labels: ["Artículos filtrados"],
        datasets: [
          {
            label: "Cantidad",
            data: [props.totalFilteredArticles],
            backgroundColor: ["#15396F"],
            borderColor: ["#0f2853"],
            borderWidth: 1,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
      },
    };
  }
});

const initChart = () => {
  const ctx = document.getElementById("articlesChart");
  if (ctx) {
    if (myChart) myChart.destroy();
    myChart = new Chart(ctx, chartConfig.value);
  }
};

const applyFilters = () => {
  isLoading.value = true;
  router.get(
    route("dashboard"),
    {
      program_id: programsType.value,
      area_id: areasType.value,
      type: selectedType.value,
      date_start: dateStart.value,
      date_end: dateEnd.value,
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
      only: ["totalFilteredArticles", "filters", "articleCountsByType"],
      onFinish: () => {
        isLoading.value = false;
      },
    }
  );
};

const debouncedApplyFilters = debounce(applyFilters, 500);

watch(chartConfig, () => {
  initChart();
});
watch([selectedType, dateStart, dateEnd, programsType, areasType], () => {
  debouncedApplyFilters();
});
watch(programsType, () => {
  areasType.value = "all";
});

onMounted(() => {
  if (isAdmin.value) initChart();
});

onBeforeUnmount(() => {
  if (myChart) myChart.destroy();
  debouncedApplyFilters.cancel();
});

const validateDates = () => {
  if (dateStart.value && dateEnd.value && dateStart.value > dateEnd.value) {
    const temp = dateStart.value;
    dateStart.value = dateEnd.value;
    dateEnd.value = temp;
  }
};
watch([dateStart, dateEnd], validateDates);
</script>

<template>
  <Head title="Dashboard" />
  <HeadLogo title="Inicio" />
  
  <!-- 👇 CAMBIO 2: Usamos LayoutMain -->
  <LayoutMain>
    <SectionMain>
      
      <!-- VISTA 1: PANEL PRINCIPAL (ADMIN Y SUPER ADMIN) -->
      <div v-if="isAdmin">
        <!-- Banner Principal -->
        <div class="relative bg-[#15396F] rounded-xl overflow-hidden mb-6 min-h-[160px] shadow-sm flex items-center">
          <div class="absolute inset-0 bg-cover bg-right bg-no-repeat opacity-60 dark:opacity-40" :style="{ backgroundImage: `url('/img/fondo2.png')` }"></div>
          <div class="absolute inset-0 bg-gradient-to-r from-[#15396F] via-[#15396F]/90 to-transparent"></div>
          <div class="relative z-10 p-6 md:p-8">
            <h1 class="text-3xl md:text-4xl font-bold text-white mb-2 tracking-wide">Panel Principal</h1>
            <p class="text-blue-100 text-lg">Bienvenido al Sistema PIGCIN</p>
          </div>
        </div>

        <!-- Tarjetas de Resumen -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
          <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-100 dark:border-slate-700 p-4 flex items-center justify-between">
            <div class="flex items-center gap-4">
              <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center text-blue-600">
                <BaseIcon :path="mdiAccountGroup" size="24" />
              </div>
              <div><p class="text-sm text-gray-500 font-medium">Usuarios</p><p class="text-2xl font-bold text-gray-800">{{ data?.postulants || 0 }}</p></div>
            </div>
          </div>
          <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-100 dark:border-slate-700 p-4 flex items-center justify-between">
            <div class="flex items-center gap-4">
              <div class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center text-green-600">
                <BaseIcon :path="mdiFileDocument" size="24" />
              </div>
              <div><p class="text-sm text-gray-500 font-medium">Artículos</p><p class="text-2xl font-bold text-gray-800">{{ data?.articles || 0 }}</p></div>
            </div>
          </div>
          <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-100 dark:border-slate-700 p-4 flex items-center justify-between">
            <div class="flex items-center gap-4">
              <div class="w-12 h-12 rounded-full bg-orange-100 flex items-center justify-center text-orange-500">
                <BaseIcon :path="mdiCalendar" size="24" />
              </div>
              <div><p class="text-sm text-gray-500 font-medium">Convocatorias</p><p class="text-2xl font-bold text-gray-800">{{ data?.calls || 0 }}</p></div>
            </div>
          </div>
          <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-100 dark:border-slate-700 p-4 flex items-center justify-between">
            <div class="flex items-center gap-4">
              <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center text-purple-600">
                <BaseIcon :path="mdiBullhorn" size="24" />
              </div>
              <div><p class="text-sm text-gray-500 font-medium">Avisos</p><p class="text-2xl font-bold text-gray-800">3</p></div>
            </div>
          </div>
        </div>

        <!-- Accesos Rápidos -->
        <div class="mb-6">
          <div class="bg-[#15396F] text-white px-4 py-2 rounded-t-lg flex items-center gap-2 w-48 font-semibold text-sm">
            <BaseIcon :path="mdiChartTimelineVariant" size="16" /> Accesos Rápidos
          </div>
          <div class="bg-white dark:bg-slate-800 p-4 rounded-b-lg rounded-tr-lg shadow-sm border border-gray-100 dark:border-slate-700">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
              <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                <label class="flex items-center gap-2 text-xs font-bold text-[#15396F] mb-2 uppercase">Áreas Prioritarias</label>
                <select v-model="programsType" class="w-full bg-transparent border-none p-0 text-sm text-gray-600 focus:ring-0 cursor-pointer" @change="areasType = 'all'">
                  <option value="all">Seleccione un programa</option>
                  <option v-for="program in props.programs" :key="program.id" :value="program.id">{{ program.name }}</option>
                </select>
              </div>
              <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                <label class="flex items-center gap-2 text-xs font-bold text-[#15396F] mb-2 uppercase">Tipo de Artículo</label>
                <select v-model="selectedType" class="w-full bg-transparent border-none p-0 text-sm text-gray-600 focus:ring-0 cursor-pointer">
                  <option value="all">Todos los tipos</option>
                  <option v-for="type in props.articleTypes" :key="type.id" :value="type.id">{{ type.name }}</option>
                </select>
              </div>
              <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                <label class="flex items-center gap-2 text-xs font-bold text-[#15396F] mb-2 uppercase">Fecha Inicio</label>
                <input type="date" v-model="dateStart" class="w-full bg-transparent border-none p-0 text-sm text-gray-600 focus:ring-0 cursor-pointer">
              </div>
              <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                <label class="flex items-center gap-2 text-xs font-bold text-[#15396F] mb-2 uppercase">Fecha Fin</label>
                <input type="date" v-model="dateEnd" class="w-full bg-transparent border-none p-0 text-sm text-gray-600 focus:ring-0 cursor-pointer">
              </div>
            </div>
          </div>
        </div>

        <!-- Resumen de Actividad -->
        <div class="mb-8">
          <div class="bg-[#15396F] text-white px-4 py-2 rounded-t-lg flex justify-between items-center w-full font-semibold text-sm">
            <div class="flex items-center gap-2"><BaseIcon :path="mdiChartTimelineVariant" size="16" /> Resumen de Actividad</div>
          </div>
          <div class="bg-white dark:bg-slate-800 p-6 rounded-b-lg shadow-sm border border-gray-100 dark:border-slate-700 relative">
            <div v-if="isLoading" class="absolute inset-0 bg-white/80 flex items-center justify-center z-10 rounded-b-lg">
              <div class="animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-[#15396F]"></div>
            </div>
            <div class="chart-container" style="position: relative; height:300px; width:100%">
              <canvas id="articlesChart"></canvas>
            </div>
          </div>
        </div>
      </div>

      <!-- VISTA 2: DASHBOARD DE USUARIO (OTROS ROLES) -->
      <div v-else>
        <div class="relative bg-[#15396F] rounded-xl overflow-hidden mb-6 min-h-[160px] shadow-sm flex items-center">
          <div class="absolute inset-0 bg-cover bg-right bg-no-repeat opacity-40" :style="{ backgroundImage: `url('/img/fondo2.png')` }"></div>
          <div class="absolute inset-0 bg-gradient-to-r from-[#15396F] via-[#15396F]/90 to-transparent"></div>
          <div class="relative z-10 p-6 md:p-8">
            <h1 class="text-3xl md:text-4xl font-bold text-white mb-2 tracking-wide">¡Bienvenido a PIGCIN!</h1>
            <p class="text-blue-100 text-sm md:text-base max-w-2xl">Plataforma Inteligente de Gestión de Congresos Internacionales y Nacionales.</p>
          </div>
        </div>

        <div class="mb-8">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-bold text-gray-800 dark:text-white flex items-center gap-2">
              <BaseIcon :path="mdiBookEducation" size="24" class="text-[#15396F] dark:text-blue-400" />
              Plantillas para Contribuciones
            </h2>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div v-for="(template, index) in allTemplates" :key="index" class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-100 dark:border-slate-700 p-4 flex flex-col justify-between hover:shadow-md transition-shadow">
              <div>
                <h3 class="text-sm font-bold text-[#15396F] dark:text-blue-300 mb-2">{{ template.title }}</h3>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-4 leading-tight">{{ template.description }}</p>
              </div>
              <div class="flex flex-wrap gap-2 mt-auto">
                <template v-for="(dl, i) in template.downloads" :key="i">
                  <a v-if="dl.type === 'file'" :href="dl.link" :download="dl.filename" class="flex items-center gap-1 px-2 py-1.5 rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold transition">
                    <BaseIcon :path="mdiDownload" size="12" /> {{ dl.label }}
                  </a>
                  <a v-else :href="dl.link" target="_blank" class="flex items-center gap-1 px-2 py-1.5 rounded-md bg-green-50 text-green-700 hover:bg-green-100 text-xs font-semibold transition">
                    <BaseIcon :path="mdiOpenInNew" size="12" /> {{ dl.label }}
                  </a>
                </template>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-gray-100 dark:border-slate-700 mb-8">
          <div class="bg-[#15396F] text-white px-4 py-2.5 rounded-t-xl flex justify-between items-center font-semibold text-sm">
            <div class="flex items-center gap-2"><BaseIcon :path="mdiFileDocument" size="16" /> Mis Convocatorias Registradas</div>
          </div>
          <div class="p-0 overflow-x-auto">
            <table class="w-full text-left border-collapse">
              <thead>
                <tr class="bg-gray-50 dark:bg-slate-700/50 text-gray-600 dark:text-gray-300 text-xs uppercase tracking-wider border-b border-gray-200 dark:border-slate-700">
                  <th class="px-6 py-3 font-semibold">Convocatoria</th>
                  <th class="px-6 py-3 font-semibold">Fecha de Registro</th>
                  <th class="px-6 py-3 font-semibold">Estado</th>
                  <th class="px-6 py-3 font-semibold text-right">Acciones</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 dark:divide-slate-700">
                <tr v-for="call in userCalls" :key="call.id" class="hover:bg-gray-50 dark:hover:bg-slate-700/30 transition-colors">
                  <td class="px-6 py-4 text-sm text-gray-800 dark:text-white font-medium">{{ call.title || 'Convocatoria sin nombre' }}</td>
                  <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">{{ call.pivot?.created_at ? new Date(call.pivot.created_at).toLocaleDateString() : 'N/A' }}</td>
                  <td class="px-6 py-4 text-sm">
                    <span class="px-2 py-1 rounded-full text-xs font-bold"
                      :class="{
                        'bg-yellow-100 text-yellow-700': (call.pivot?.status || 'pendiente') === 'pendiente',
                        'bg-green-100 text-green-700': call.pivot?.status === 'aprobado',
                        'bg-red-100 text-red-700': call.pivot?.status === 'rechazado'
                      }">
                      {{ (call.pivot?.status || 'Pendiente').toUpperCase() }}
                    </span>
                  </td>
                  <td class="px-6 py-4 text-sm text-right">
                    <button 
                        @click="openPdfModal(call)" 
                        class="text-blue-600 hover:text-blue-800 dark:text-blue-400 font-semibold transition"
                    >
                        Ver detalles
                    </button>
                  </td>
                </tr>
                <tr v-if="userCalls.length === 0">
                  <td colspan="4" class="px-6 py-8 text-center text-gray-500 dark:text-gray-400 text-sm">Aún no te has registrado a ninguna convocatoria.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </SectionMain>
  </LayoutMain>

  <!-- MODAL FLOTANTE PARA EL PDF -->
  <Teleport to="body">
    <div v-if="showPdfModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 sm:p-6 bg-black/60 backdrop-blur-sm transition-opacity">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-5xl h-[85vh] flex flex-col overflow-hidden animate-fade-in">
            
            <!-- Header del Modal -->
            <div class="flex justify-between items-center px-6 py-4 border-b border-gray-200 bg-gray-50">
                <div>
                    <h3 class="text-lg font-bold text-[#15396F]">Detalles de la Convocatoria</h3>
                    <p class="text-sm text-gray-500 font-medium">{{ selectedCallTitle }}</p>
                </div>
                <!-- Botón Cerrar -->
                <button @click="closePdfModal" class="text-gray-400 hover:text-red-500 hover:bg-red-50 p-2 rounded-full transition-colors focus:outline-none">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Visor del PDF -->
            <div class="flex-1 bg-gray-200 relative">
                <iframe 
                    v-if="selectedPdfUrl" 
                    :src="selectedPdfUrl" 
                    class="w-full h-full border-none"
                    title="PDF de la Convocatoria"
                ></iframe>
                
                <div v-else class="flex flex-col items-center justify-center h-full text-gray-500">
                    <svg class="w-16 h-16 mb-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <p class="text-lg font-medium text-gray-600">No hay documento PDF disponible</p>
                    <p class="text-sm mt-1">Esta convocatoria no tiene un archivo adjunto.</p>
                </div>
            </div>
        </div>
    </div>
  </Teleport>
</template>

<style scoped>
.chart-container { min-height: 300px; }
select:disabled { opacity: 0.7; cursor: not-allowed; }
select {
  -webkit-appearance: none; -moz-appearance: none; appearance: none;
  background-image: url("data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%23333%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13-5.4H18.4c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8%200-5-1.9-9.2-5.5-12.8z%22%2F%3E%3C%2Fsvg%3E");
  background-repeat: no-repeat; background-position: right 0.5rem center; background-size: 0.65em auto; padding-right: 1.5rem;
}
</style>