<script setup>
import HeadLogo from "@/Components/HeadLogo.vue";
import LayoutAuthenticated from "@/Layouts/LayoutAuthenticated.vue";
import SectionMain from "@/Components/SectionMain.vue";
import { ref, onMounted, onBeforeUnmount, computed } from "vue";
import { Chart, registerables } from "chart.js";
import html2canvas from "html2canvas";
import jsPDF from "jspdf";

Chart.register(...registerables);

const props = defineProps({
  articlesByDate: {
    type: Array,
    required: true,
    default: () => [],
  },
  dateRange: {
    type: Object,
    default: () => ({ start: null, end: null }),
  },
});

// Color institucional
const chartColor = "#1e40af";

// Formatear fechas para el gráfico
const chartData = computed(() => {
  return {
    labels: props.articlesByDate.map((item) => item.date),
    datasets: [
      {
        label: "Artículos postulados",
        data: props.articlesByDate.map((item) => item.total),
        backgroundColor: "rgba(30, 64, 175, 0.1)",
        borderColor: chartColor,
        borderWidth: 2,
        pointBackgroundColor: chartColor,
        pointBorderColor: "#ffffff",
        pointBorderWidth: 2,
        pointRadius: 4,
        pointHoverRadius: 6,
        tension: 0.3,
        fill: true,
      },
    ],
  };
});

const chartOptions = ref({
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { display: false },
    title: { display: false },
    tooltip: {
      backgroundColor: "rgba(21, 57, 111, 0.9)",
      padding: 10,
      cornerRadius: 8,
    },
  },
  scales: {
    x: {
      grid: { display: false, drawBorder: false },
      ticks: { color: "#6b7280" },
    },
    y: {
      beginAtZero: true,
      ticks: { stepSize: 1, precision: 0, color: "#6b7280" },
      grid: { color: "#e5e7eb", drawBorder: false },
    },
  },
});

let chartInstance = null;

onMounted(() => {
  const ctx = document.getElementById("dateChart");
  if (ctx) {
    chartInstance = new Chart(ctx, {
      type: "line",
      data: chartData.value,
      options: chartOptions.value,
    });
  }
});

onBeforeUnmount(() => {
  if (chartInstance) {
    chartInstance.destroy();
  }
});

// Función para descargar el reporte
async function downloadReport(format) {
  try {
    const element = document.getElementById("report-content");
    if (!element) return;

    const noCaptureElements = document.querySelectorAll(".no-capture");
    noCaptureElements.forEach((el) => (el.style.visibility = "hidden"));

    const canvas = await html2canvas(element, {
      backgroundColor: "#ffffff",
      scale: 2,
      logging: false,
      useCORS: true,
    });

    noCaptureElements.forEach((el) => (el.style.visibility = "visible"));

    if (format === "pdf") {
      const pdf = new jsPDF("p", "mm", "a4");
      const imgProps = pdf.getImageProperties(canvas.toDataURL("image/png"));
      const pdfWidth = pdf.internal.pageSize.getWidth();
      const pdfHeight = (imgProps.height * pdfWidth) / imgProps.width;
      pdf.addImage(canvas, "PNG", 0, 0, pdfWidth, pdfHeight);
      pdf.save("articulos_por_fecha.pdf");
    } else {
      const link = document.createElement("a");
      link.href = canvas.toDataURL(`image/${format}`);
      link.download = `articulos_por_fecha.${format}`;
      link.click();
    }
  } catch (error) {
    console.error("Error al generar el reporte:", error);
  }
}

// Variables para el Dropdown de exportación
const isDropdownOpen = ref(false);
const toggleDropdown = () => {
  isDropdownOpen.value = !isDropdownOpen.value;
};
</script>

<template>
  <HeadLogo title="Artículos por Fecha de Postulación" />
  <LayoutAuthenticated>
    <SectionMain>
      <!-- Contenedor de Tarjetas y Exportación (Estilo de la imagen - Más compacto) -->
      <div
        class="bg-white rounded-xl shadow-sm border border-gray-200 p-3 sm:p-4 mb-4"
      >
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-3">
          <!-- Tarjeta 1: Total Artículos -->
          <div
            class="bg-[#f0f7ff] rounded-lg p-3 relative border border-blue-50"
          >
            <div class="flex justify-between items-start mb-2">
              <svg
                class="w-5 h-5 text-[#15396F]"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"
                />
              </svg>
              <span
                class="bg-blue-100 text-blue-700 text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wide"
                >Total</span
              >
            </div>
            <h3 class="text-xl font-bold text-[#15396F] mb-0.5">
              {{
                String(
                  articlesByDate.reduce((sum, item) => sum + item.total, 0)
                ).padStart(2, "0")
              }}
            </h3>
            <p
              class="text-[10px] font-bold text-[#15396F]/70 uppercase tracking-wider"
            >
              Total Artículos
            </p>
          </div>

          <!-- Tarjeta 2: Período Analizado -->
          <div
            class="bg-[#f9fafb] rounded-lg p-3 relative border border-gray-200"
          >
            <div class="flex justify-between items-start mb-2">
              <svg
                class="w-5 h-5 text-[#15396F]"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                />
              </svg>
              <span
                class="bg-gray-200 text-gray-700 text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wide"
                >Periodo</span
              >
            </div>
            <h3 class="text-lg font-bold text-[#15396F] mb-0.5 uppercase">
              {{
                dateRange.end
                  ? new Date(dateRange.end).toLocaleDateString("es-ES", {
                      day: "2-digit",
                      month: "short",
                    })
                  : "N/A"
              }}
            </h3>
            <p
              class="text-[10px] font-bold text-[#15396F]/70 uppercase tracking-wider mb-1"
            >
              Período Analizado
            </p>
            <p class="text-xs text-gray-500">
              {{ dateRange.start }} – {{ dateRange.end }}
            </p>
          </div>

          <!-- Tarjeta 3: Días con Datos -->
          <div
            class="bg-[#f0f7ff] rounded-lg p-3 relative border border-blue-50"
          >
            <div class="flex justify-between items-start mb-2">
              <svg
                class="w-5 h-5 text-[#15396F]"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                />
              </svg>
              <span
                class="bg-green-100 text-green-700 text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wide"
                >Activo</span
              >
            </div>
            <h3 class="text-xl font-bold text-[#15396F] mb-0.5">
              {{ String(articlesByDate.length).padStart(2, "0") }}
            </h3>
            <p
              class="text-[10px] font-bold text-[#15396F]/70 uppercase tracking-wider"
            >
              Días con Datos
            </p>
          </div>
        </div>

        <!-- Botón de Exportar (Estilo ancho con flecha - Más compacto) -->
        <div
          class="border border-gray-200 rounded-lg p-3 flex items-center justify-between no-capture relative bg-white"
        >
          <div class="flex items-center gap-3">
            <div
              class="w-8 h-8 bg-[#f0f7ff] rounded-md flex items-center justify-center"
            >
              <svg
                class="w-4 h-4 text-[#15396F]"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                />
              </svg>
            </div>
            <div>
              <h4 class="text-sm font-bold text-gray-800">
                Exportar información
              </h4>
              <p class="text-xs text-gray-500">
                Descarga el reporte de postulaciones
              </p>
            </div>
          </div>

          <div class="relative">
            <button
              @click="toggleDropdown"
              class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-gray-100 transition-colors"
            >
              <svg
                class="w-4 h-4 text-[#15396F]"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M14 5l7 7m0 0l-7 7m7-7H3"
                />
              </svg>
            </button>

            <!-- Menú Desplegable -->
            <div
              v-if="isDropdownOpen"
              class="absolute right-0 bottom-full mb-2 w-44 bg-white rounded-lg shadow-lg z-30 border border-gray-200"
            >
              <ul class="py-1">
                <li>
                  <button
                    @click="
                      downloadReport('png');
                      isDropdownOpen = false;
                    "
                    class="w-full text-left px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100"
                  >
                    Descargar PNG
                  </button>
                </li>
                <li>
                  <button
                    @click="
                      downloadReport('jpg');
                      isDropdownOpen = false;
                    "
                    class="w-full text-left px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100"
                  >
                    Descargar JPG
                  </button>
                </li>
                <li>
                  <button
                    @click="
                      downloadReport('pdf');
                      isDropdownOpen = false;
                    "
                    class="w-full text-left px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100"
                  >
                    Descargar PDF
                  </button>
                </li>
              </ul>
            </div>
          </div>
        </div>

        <p class="text-[10px] text-gray-400 mt-2">
          Ejemplo conceptual de distribución y estilo.
        </p>
      </div>

      <!-- Contenedor Principal (Para Captura) -->
      <div
        id="report-content"
        class="bg-white rounded-xl shadow-sm border border-gray-200 relative overflow-hidden mb-6"
      >
        <!-- Barra de Título del Gráfico -->
        <div
          class="bg-[#15396F] text-white px-4 py-3 flex items-center gap-2 font-semibold no-capture"
        >
          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
            <path d="M5 9.2h3V19H5zM10.6 5h2.8v14h-2.8zm5.6 8H19v6h-2.8z" />
          </svg>
          Tendencia de Postulaciones
        </div>

        <!-- Área de la Gráfica -->
        <div class="p-6 bg-white">
          <div
            class="chart-container"
            style="position: relative; height: 400px; width: 100%"
          >
            <canvas id="dateChart"></canvas>
          </div>
        </div>

        <!-- Barra de Título de la Tabla -->
        <div
          class="bg-[#15396F] text-white px-4 py-3 flex items-center gap-2 font-semibold no-capture"
        >
          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"
            />
          </svg>
          Detalle por Fecha
        </div>

        <!-- Tabla de Datos -->
        <div class="p-0 overflow-x-auto bg-white relative z-10">
          <table class="w-full text-sm text-left text-gray-500">
            <thead
              class="text-xs text-[#15396F] uppercase bg-[#e6f0fa] border-b border-gray-200"
            >
              <tr>
                <th scope="col" class="px-6 py-4 font-bold">Fecha</th>
                <th scope="col" class="px-6 py-4 font-bold text-center w-48">
                  Artículos
                </th>
                <th scope="col" class="px-6 py-4 font-bold text-center w-48">
                  Porcentaje
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(item, index) in articlesByDate"
                :key="index"
                :class="{
                  'bg-[#e6f0fa]': index % 2 === 0,
                  'bg-white': index % 2 !== 0,
                }"
              >
                <td class="px-6 py-4 text-gray-700 font-medium">
                  {{ item.date }}
                </td>
                <td class="px-6 py-4 text-gray-700 text-center">
                  {{ item.total }}
                </td>
                <td class="px-6 py-4 text-gray-700 text-center">
                  {{
                    (
                      (item.total /
                        articlesByDate.reduce((sum, i) => sum + i.total, 0)) *
                      100
                    ).toFixed(2)
                  }}%
                </td>
              </tr>

              <!-- FILA DE TOTAL -->
              <tr class="bg-[#2c3e50] text-white">
                <td
                  class="px-6 py-4 font-bold uppercase tracking-wider text-sm"
                >
                  Total
                </td>
                <td class="px-6 py-4 font-bold text-center text-lg">
                  {{
                    articlesByDate.reduce((sum, item) => sum + item.total, 0)
                  }}
                </td>
                <td class="px-6 py-4 font-bold text-center text-lg">100%</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Decoraciones Grises Oficiales (Esquinas inferiores) -->
        <svg
          class="absolute bottom-0 left-0 w-32 h-16 pointer-events-none z-0"
          viewBox="0 0 100 50"
          preserveAspectRatio="none"
        >
          <polygon points="0,50 100,50 0,10" fill="#9ca3af" opacity="0.5" />
          <polygon points="0,10 100,50 0,4" fill="#15396F" />
        </svg>
        <svg
          class="absolute bottom-0 right-0 w-32 h-16 pointer-events-none z-0"
          viewBox="0 0 100 50"
          preserveAspectRatio="none"
        >
          <polygon points="100,50 0,50 100,10" fill="#9ca3af" opacity="0.5" />
          <polygon points="100,10 0,50 100,4" fill="#15396F" />
        </svg>
      </div>
    </SectionMain>
  </LayoutAuthenticated>
</template>

<style scoped>
.chart-container {
  position: relative;
}
</style>