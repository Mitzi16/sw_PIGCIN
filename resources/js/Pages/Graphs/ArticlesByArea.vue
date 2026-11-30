<script setup>
import HeadLogo from "@/Components/HeadLogo.vue";
import LayoutAuthenticated from "@/Layouts/LayoutAuthenticated.vue";
import SectionMain from "@/Components/SectionMain.vue";
import { ref, onMounted, onBeforeUnmount } from 'vue';
import { Chart, registerables } from 'chart.js';
import html2canvas from "html2canvas";
import jsPDF from "jspdf";

const props = defineProps({
  chartData: { type: Array, required: true, default: () => [] }
});

Chart.register(...registerables);

const chartColor = '#1e40af';

const chartDataConfig = ref({
  labels: props.chartData.map(area => area.name),
  datasets: [{
    label: 'Artículos por Área',
    data: props.chartData.map(area => area.total),
    backgroundColor: chartColor,
    borderColor: chartColor,
    borderWidth: 1,
    barPercentage: 0.8,
  }]
});

const chartOptions = ref({
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { display: false },
    title: { display: false },
    tooltip: {
      backgroundColor: 'rgba(21, 57, 111, 0.9)',
      padding: 10,
      cornerRadius: 8,
      callbacks: {
        label: function(context) {
          const area = props.chartData[context.dataIndex];
          return [` Área: ${area.name}`, ` Programa: ${area.program}`, ` Artículos: ${context.raw}`];
        }
      }
    }
  },
  scales: {
    y: { 
      beginAtZero: true, 
      ticks: { stepSize: 1, precision: 0, color: '#6b7280' },
      grid: { color: '#e5e7eb', drawBorder: false },
      title: { display: true, text: 'Cantidad de Artículos', color: '#4b5563', font: { size: 12, weight: 'bold' } }
    },
    x: {
      grid: { display: false, drawBorder: false },
      ticks: { color: '#6b7280' },
      title: { display: true, text: 'Áreas Prioritarias', color: '#4b5563', font: { size: 12, weight: 'bold' } }
    }
  }
});

let myChart = null;

onMounted(() => {
  const ctx = document.getElementById('articlesChart');
  if (ctx) { myChart = new Chart(ctx, { type: 'bar', data: chartDataConfig.value, options: chartOptions.value }); }
});

onBeforeUnmount(() => { if (myChart) { myChart.destroy(); myChart = null; } });

async function downloadChartsAs(format = "pdf") {
  try {
    const element = document.getElementById("charts-pdf-content");
    if (!element) return;
    const noCaptureElements = document.querySelectorAll(".no-capture");
    noCaptureElements.forEach((el) => (el.style.visibility = "hidden"));
    const canvas = await html2canvas(element, { backgroundColor: "#ffffff", scale: 2, logging: false, useCORS: true });
    noCaptureElements.forEach((el) => (el.style.visibility = "visible"));
    const imgData = canvas.toDataURL(`image/${format === 'pdf' ? 'png' : format}`);
    if (format === "pdf") {
      const pdf = new jsPDF("p", "mm", "a4");
      const imgProps = pdf.getImageProperties(imgData);
      const pdfWidth = pdf.internal.pageSize.getWidth();
      const pdfHeight = (imgProps.height * pdfWidth) / imgProps.width;
      pdf.addImage(imgData, "PNG", 0, 0, pdfWidth, pdfHeight);
      pdf.save("articulos_por_area.pdf");
    } else {
      const link = document.createElement("a");
      link.href = imgData;
      link.download = `articulos_por_area.${format}`;
      link.click();
    }
  } catch (error) { console.error("Error:", error); }
}

const isDropdownOpen = ref(false);
const toggleDropdown = () => { isDropdownOpen.value = !isDropdownOpen.value; };
</script>

<template>
  <HeadLogo title="Artículos por área prioritaria" />
  <LayoutAuthenticated>
    <SectionMain>
      <!-- Tarjeta de Exportación Compacta -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-3 sm:p-4 mb-4">
        <div class="border border-gray-200 rounded-lg p-3 flex items-center justify-between no-capture relative bg-white">
          <div class="flex items-center gap-3">
            <div class="w-8 h-8 bg-[#f0f7ff] rounded-md flex items-center justify-center">
              <svg class="w-4 h-4 text-[#15396F]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
            </div>
            <div>
              <h4 class="text-sm font-bold text-gray-800">Exportar información</h4>
              <p class="text-xs text-gray-500">Descarga el reporte de áreas</p>
            </div>
          </div>
          <div class="relative">
            <button @click="toggleDropdown" class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-gray-100 transition-colors">
              <svg class="w-4 h-4 text-[#15396F]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
            </button>
            <div v-if="isDropdownOpen" class="absolute right-0 bottom-full mb-2 w-44 bg-white rounded-lg shadow-lg z-30 border border-gray-200">
              <ul class="py-1">
                <li><button @click="downloadChartsAs('png'); isDropdownOpen = false" class="w-full text-left px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100">Descargar PNG</button></li>
                <li><button @click="downloadChartsAs('jpg'); isDropdownOpen = false" class="w-full text-left px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100">Descargar JPG</button></li>
                <li><button @click="downloadChartsAs('pdf'); isDropdownOpen = false" class="w-full text-left px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100">Descargar PDF</button></li>
              </ul>
            </div>
          </div>
        </div>
      </div>

      <!-- Contenedor Principal -->
      <div id="charts-pdf-content" class="bg-white rounded-xl shadow-sm border border-gray-200 relative overflow-hidden mb-6">
        <div class="bg-[#15396F] text-white px-4 py-3 flex items-center gap-2 font-semibold no-capture">
          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M5 9.2h3V19H5zM10.6 5h2.8v14h-2.8zm5.6 8H19v6h-2.8z"/></svg>
          Distribución de Artículos por Áreas Prioritarias
        </div>
        <div class="p-6 bg-white">
          <div class="chart-container" style="position: relative; height:400px; width:100%">
            <canvas id="articlesChart"></canvas>
          </div>
        </div>
        <div class="bg-[#15396F] text-white px-4 py-3 flex items-center gap-2 font-semibold no-capture">
          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg>
          Datos detallados
        </div>
        <div class="p-0 overflow-x-auto bg-white relative z-10">
          <table class="w-full text-sm text-left text-gray-500">
            <thead class="text-xs text-[#15396F] uppercase bg-[#e6f0fa] border-b border-gray-200">
              <tr>
                <th scope="col" class="px-6 py-4 font-bold">Área Prioritaria</th>
                <th scope="col" class="px-6 py-4 font-bold">Programa</th>
                <th scope="col" class="px-6 py-4 font-bold text-center w-32">Artículos</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(area, index) in chartData" :key="area.id" :class="{'bg-[#e6f0fa]': index % 2 === 0, 'bg-white': index % 2 !== 0}">
                <td class="px-6 py-4 text-gray-700 font-medium">{{ area.name }}</td>
                <td class="px-6 py-4 text-gray-600">{{ area.program }}</td>
                <td class="px-6 py-4 text-gray-700 text-center">{{ area.total }}</td>
              </tr>
              <tr class="bg-[#2c3e50] text-white">
                <td class="px-6 py-4 font-bold uppercase tracking-wider text-sm">Total</td>
                <td class="px-6 py-4 font-bold text-center">-</td>
                <td class="px-6 py-4 font-bold text-center text-lg">{{ chartData.reduce((sum, area) => sum + area.total, 0) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <svg class="absolute bottom-0 left-0 w-32 h-16 pointer-events-none z-0" viewBox="0 0 100 50" preserveAspectRatio="none"><polygon points="0,50 100,50 0,10" fill="#9ca3af" opacity="0.5" /><polygon points="0,10 100,50 0,4" fill="#15396F" /></svg>
        <svg class="absolute bottom-0 right-0 w-32 h-16 pointer-events-none z-0" viewBox="0 0 100 50" preserveAspectRatio="none"><polygon points="100,50 0,50 100,10" fill="#9ca3af" opacity="0.5" /><polygon points="100,10 0,50 100,4" fill="#15396F" /></svg>
      </div>
    </SectionMain>
  </LayoutAuthenticated>
</template>
<style scoped>.chart-container { min-height: 400px; }</style>