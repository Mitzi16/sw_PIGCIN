<script setup>
import HeadLogo from "@/Components/HeadLogo.vue";
import LayoutAuthenticated from "@/Layouts/LayoutAuthenticated.vue";
import { ref, onMounted, onBeforeUnmount } from "vue";
import { Chart, registerables } from "chart.js";
import html2canvas from "html2canvas";
import jsPDF from "jspdf";
import { mdiChartBar, mdiFileDocumentOutline, mdiCog } from "@mdi/js"; // Iconos para el nuevo diseño

const props = defineProps({
  institutions: {
    type: Array,
    required: true,
    default: () => [],
  },
});

// Registra todos los componentes de Chart.js
Chart.register(...registerables);

// Color institucional para las barras
const barColor = "#1e40af"; // Azul similar al de la imagen (Tailwind blue-800)

// Preparar datos para el gráfico
const chartData = ref({
  labels: props.institutions.map((inst) => inst.name),
  datasets: [
    {
      label: "Artículos por Institución",
      data: props.institutions.map((inst) => inst.articles_count),
      backgroundColor: barColor,
      borderColor: barColor,
      borderWidth: 1,
      barPercentage: 0.8, // Ajusta el ancho de las barras
    },
  ],
});

const chartOptions = ref({
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      position: "top",
      labels: {
        usePointStyle: true,
        boxWidth: 15,
        font: { size: 12, family: "sans-serif" },
      },
    },
    title: {
      display: false, // Ocultamos el título interno porque ya tenemos el encabezado azul
    },
    tooltip: {
      backgroundColor: "rgba(21, 57, 111, 0.9)",
      titleFont: { size: 13 },
      bodyFont: { size: 13 },
      padding: 10,
      cornerRadius: 8,
      callbacks: {
        label: function (context) {
          return ` ${context.dataset.label}: ${context.raw}`;
        },
      },
    },
  },
  scales: {
    y: {
      beginAtZero: true,
      ticks: {
        stepSize: 1,
        precision: 0,
        color: "#6b7280",
      },
      grid: {
        color: "#e5e7eb",
        drawBorder: false,
      },
      title: {
        display: true,
        text: "Cantidad de Artículos",
        color: "#4b5563",
        font: { size: 12, weight: "bold" },
      },
    },
    x: {
      grid: {
        display: false,
        drawBorder: false,
      },
      ticks: {
        color: "#6b7280",
      },
      title: {
        display: true,
        text: "Instituciones",
        color: "#4b5563",
        font: { size: 12, weight: "bold" },
      },
    },
  },
});

let myChart = null;

onMounted(() => {
  const ctx = document.getElementById("articlesChart");
  if (ctx) {
    myChart = new Chart(ctx, {
      type: "bar",
      data: chartData.value,
      options: chartOptions.value,
    });
  }
});

onBeforeUnmount(() => {
  if (myChart) {
    myChart.destroy();
    myChart = null;
  }
});

// Función para descargar gráfica y tabla
async function downloadChartsAs(format = "pdf") {
  try {
    const element = document.getElementById("charts-pdf-content");
    if (!element) return;

    // Ocultar elementos que no queremos en la captura (como el botón de opciones)
    const noCaptureElements = document.querySelectorAll(".no-capture");
    noCaptureElements.forEach((el) => (el.style.visibility = "hidden"));

    const canvas = await html2canvas(element, {
      backgroundColor: "#ffffff",
      scale: 2,
      logging: false,
      useCORS: true,
    });

    noCaptureElements.forEach((el) => (el.style.visibility = "visible"));

    const imgData = canvas.toDataURL(
      `image/${format === "pdf" ? "png" : format}`
    );

    if (format === "pdf") {
      const pdf = new jsPDF("p", "mm", "a4");
      const imgProps = pdf.getImageProperties(imgData);
      const pdfWidth = pdf.internal.pageSize.getWidth();
      const pdfHeight = (imgProps.height * pdfWidth) / imgProps.width;
      pdf.addImage(imgData, "PNG", 0, 0, pdfWidth, pdfHeight);
      pdf.save("articulos_por_institucion.pdf");
    } else {
      const link = document.createElement("a");
      link.href = imgData;
      link.download = `articulos_por_institucion.${format}`;
      link.click();
    }
  } catch (error) {
    console.error("Error al generar el documento:", error);
  }
}

// Función para manejar el dropdown manualmente
const isDropdownOpen = ref(false);
const toggleDropdown = () => {
  isDropdownOpen.value = !isDropdownOpen.value;
};
</script>

<template>
  <HeadLogo title="Artículos por institución" />
  <LayoutAuthenticated>
    <div class="p-4 sm:p-6 lg:p-8 bg-[#f3f4f6] min-h-screen">
      <!-- Encabezado Principal -->
      <div class="flex items-center gap-4 mb-6">
        <div
          class="w-12 h-12 bg-white rounded-full flex items-center justify-center shadow-sm border border-gray-200"
        >
          <svg
            class="w-6 h-6 text-[#15396F]"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"
            />
          </svg>
        </div>
        <h1 class="text-2xl font-bold text-[#15396F]">
          Artículos Por Institución
        </h1>
        <div class="flex-1 h-px bg-gray-300 ml-4"></div>
      </div>

      <!-- Contenedor Principal (Para Captura) -->
      <div
        id="charts-pdf-content"
        class="bg-white rounded-xl shadow-sm border border-gray-200 relative overflow-hidden"
      >
        <!-- Barra de Título del Gráfico -->
        <div
          class="bg-[#15396F] text-white px-4 py-3 flex justify-between items-center no-capture relative z-20"
        >
          <div class="flex items-center gap-2 font-semibold">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
              <path d="M5 9.2h3V19H5zM10.6 5h2.8v14h-2.8zm5.6 8H19v6h-2.8z" />
            </svg>
            Distribución de Artículos por Institución
          </div>

          <!-- Dropdown de Opciones -->
          <div class="relative">
            <button
              @click="toggleDropdown"
              class="bg-white text-[#15396F] hover:bg-gray-100 px-3 py-1.5 rounded-md text-sm font-semibold flex items-center gap-2 transition-colors shadow-sm"
            >
              <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                <path
                  d="M19.14,12.94c0.04-0.3,0.06-0.61,0.06-0.94c0-0.32-0.02-0.64-0.06-0.94l2.03-1.58c0.18-0.14,0.23-0.41,0.12-0.61 l-1.92-3.32c-0.12-0.22-0.37-0.29-0.59-0.22l-2.39,0.96c-0.5-0.38-1.03-0.7-1.62-0.94L14.4,2.81c-0.04-0.24-0.24-0.41-0.48-0.41 h-3.84c-0.24,0-0.43,0.17-0.47,0.41L9.25,5.35C8.66,5.59,8.12,5.92,7.63,6.29L5.24,5.33c-0.22-0.08-0.47,0-0.59,0.22L2.73,8.87 C2.62,9.08,2.66,9.34,2.86,9.48l2.03,1.58C4.84,11.36,4.8,11.69,4.8,12s0.02,0.64,0.06,0.94l-2.03,1.58 c-0.18,0.14-0.23,0.41-0.12,0.61l1.92,3.32c0.12,0.22,0.37,0.29,0.59,0.22l2.39-0.96c0.5,0.38,1.03,0.7,1.62,0.94l0.36,2.54 c0.05,0.24,0.24,0.41,0.48,0.41h3.84c0.24,0,0.44-0.17,0.47-0.41l0.36-2.54c0.59-0.24,1.13-0.56,1.62-0.94l2.39,0.96 c0.22,0.08,0.47,0,0.59-0.22l1.92-3.32c0.12-0.22,0.07-0.49-0.12-0.61L19.14,12.94z M12,15.6c-1.98,0-3.6-1.62-3.6-3.6 s1.62-3.6,3.6-3.6s3.6,1.62,3.6,3.6S13.98,15.6,12,15.6z"
                />
              </svg>
              Opciones
              <svg
                class="w-4 h-4 ml-1"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M19 9l-7 7-7-7"
                />
              </svg>
            </button>

            <!-- Menú Desplegable -->
            <div
              v-if="isDropdownOpen"
              class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg z-30 border border-gray-200"
            >
              <ul class="py-1">
                <li>
                  <button
                    @click="
                      downloadChartsAs('png');
                      isDropdownOpen = false;
                    "
                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center gap-2"
                  >
                    <svg
                      class="w-4 h-4"
                      fill="none"
                      stroke="currentColor"
                      viewBox="0 0 24 24"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"
                      />
                    </svg>
                    Descargar PNG
                  </button>
                </li>
                <li>
                  <button
                    @click="
                      downloadChartsAs('jpg');
                      isDropdownOpen = false;
                    "
                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center gap-2"
                  >
                    <svg
                      class="w-4 h-4"
                      fill="none"
                      stroke="currentColor"
                      viewBox="0 0 24 24"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"
                      />
                    </svg>
                    Descargar JPG
                  </button>
                </li>
                <li>
                  <button
                    @click="
                      downloadChartsAs('pdf');
                      isDropdownOpen = false;
                    "
                    class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center gap-2"
                  >
                    <svg
                      class="w-4 h-4"
                      fill="none"
                      stroke="currentColor"
                      viewBox="0 0 24 24"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"
                      />
                    </svg>
                    Descargar PDF
                  </button>
                </li>
              </ul>
            </div>
          </div>
        </div>

        <!-- Área de la Gráfica -->
        <div class="p-6 bg-white">
          <div
            class="chart-container"
            style="position: relative; height: 400px; width: 100%"
          >
            <canvas id="articlesChart"></canvas>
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
          Datos detallados
        </div>

        <!-- Tabla de Datos -->
        <div class="p-0 overflow-x-auto bg-white relative z-10">
          <table class="w-full text-sm text-left text-gray-500">
            <thead
              class="text-xs text-[#15396F] uppercase bg-[#e6f0fa] border-b border-gray-200"
            >
              <tr>
                <th scope="col" class="px-6 py-4 font-bold">Institución</th>
                <th scope="col" class="px-6 py-4 font-bold text-center w-48">
                  Artículos
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(institution, index) in institutions"
                :key="institution.id"
                :class="{
                  'bg-[#e6f0fa]': index % 2 === 0,
                  'bg-white': index % 2 !== 0,
                }"
              >
                <td class="px-6 py-4 text-gray-700 font-medium">
                  {{ institution.name }}
                </td>
                <td class="px-6 py-4 text-gray-700 text-center">
                  {{ institution.articles_count }}
                </td>
              </tr>

              <!-- FILA DE TOTAL MODIFICADA -->
              <tr class="bg-[#2c3e50] text-white">
                <td
                  class="px-6 py-4 font-bold uppercase tracking-wider text-sm"
                >
                  Total
                </td>
                <td class="px-6 py-4 font-bold text-center text-lg">
                  {{
                    institutions.reduce(
                      (sum, inst) => sum + inst.articles_count,
                      0
                    )
                  }}
                </td>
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
    </div>
  </LayoutAuthenticated>
</template>

<style scoped>
.chart-container {
  min-height: 400px;
}
</style>