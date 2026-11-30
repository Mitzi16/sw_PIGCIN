<script setup>
import { Head, router, usePage } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import {
  mdiAccountGroup,
  mdiFileDocumentMultipleOutline,
  mdiMagnify,
  mdiDownload,
} from "@mdi/js";
import BaseIcon from "@/Components/BaseIcon.vue";
import LayoutMain from "@/Layouts/LayoutMain.vue";

const page = usePage();

const props = defineProps({
  records: { type: Object, required: true },
  availableCalls: { type: Array, required: true },
  availableRoles: { type: Array, required: true },
  filters: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search || "");
const role = ref(props.filters.role || "");
const callId = ref(props.filters.call_id || "");
const isLoading = ref(false);

let searchTimeout;
watch(search, () => {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => {
    applyFilters();
  }, 300);
});

watch([role, callId], () => {
  applyFilters();
});

const applyFilters = () => {
  isLoading.value = true;
  router.get(
    route("records.index"),
    {
      search: search.value,
      role: role.value,
      call_id: callId.value,
    },
    {
      preserveState: true,
      replace: true,
      onFinish: () => (isLoading.value = false),
    }
  );
};

const exportReport = () => {
  const params = new URLSearchParams({
    search: search.value,
    role: role.value,
    call_id: callId.value,
  });
  window.location.href = route("records.export") + "?" + params.toString();
};
</script>

<template>
  <div>
    <Head title="Records" />
    <LayoutMain>
      <!-- Banner Superior -->
      <div
        class="relative bg-white border border-gray-200 rounded-xl overflow-hidden mb-5 shadow-sm flex items-center min-h-[85px] w-full"
      >
        <div
          class="absolute inset-y-0 right-0 w-[50%] overflow-hidden pointer-events-none hidden md:block z-0"
        >
          <img
            src="/img/azul.png"
            alt="TecNM"
            class="absolute right-6 top-1/2 -translate-y-1/2 h-20 w-auto opacity-30 grayscale object-contain"
          />
          <div
            class="absolute -top-10 -bottom-10 right-[25%] w-10 bg-[#15396F] -skew-x-12"
          ></div>
          <div
            class="absolute -top-10 -bottom-10 right-[36%] w-2.5 bg-[#7cb0f7] -skew-x-12"
          ></div>
        </div>
        <div class="relative z-10 px-6 py-4 flex items-center w-full md:w-3/4">
          <div
            class="w-11 h-11 rounded-full bg-[#15396F] flex items-center justify-center text-white shadow-sm flex-shrink-0"
          >
            <BaseIcon :path="mdiAccountGroup" size="24" />
          </div>
          <div class="h-8 w-[2px] bg-[#15396F] mx-4 flex-shrink-0"></div>
          <div>
            <h1
              class="text-xl md:text-2xl font-bold text-[#15396F] tracking-wide"
            >
              Records
            </h1>
            <p class="text-xs md:text-sm text-gray-500 mt-0.5">
              Usuarios registrados en las convocatorias
            </p>
          </div>
        </div>
      </div>

      <!-- Barra de Filtros -->
      <div
        class="flex flex-col xl:flex-row justify-between items-start xl:items-center gap-4 mb-6"
      >
        <div
          class="flex w-full xl:w-auto items-center gap-2 flex-wrap md:flex-nowrap"
        >
          <div class="relative w-full sm:w-[350px]">
            <div
              class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none"
            >
              <BaseIcon :path="mdiMagnify" size="20" class="text-gray-400" />
            </div>
            <input
              v-model="search"
              type="text"
              placeholder="Buscar por nombre o correo..."
              class="bg-white border border-gray-300 text-gray-900 text-sm rounded-full focus:ring-[#15396F] focus:border-[#15396F] block w-full pl-11 p-2.5 shadow-sm"
            />
          </div>

          <select
            v-model="role"
            class="bg-white border border-gray-300 text-gray-900 text-sm rounded-full focus:ring-[#15396F] focus:border-[#15396F] block p-2.5 shadow-sm"
          >
            <option value="">Todos los Roles</option>
            <option v-for="r in availableRoles" :key="r.name" :value="r.name">
              {{ r.name }}
            </option>
          </select>

          <select
            v-model="callId"
            class="bg-white border border-gray-300 text-gray-900 text-sm rounded-full focus:ring-[#15396F] focus:border-[#15396F] block p-2.5 shadow-sm"
          >
            <option value="">Todas las Convocatorias</option>
            <option v-for="c in availableCalls" :key="c.id" :value="c.id">
              {{ c.title }}
            </option>
          </select>
        </div>

        <div
          class="flex flex-row flex-wrap gap-3 w-full xl:w-auto mt-4 xl:mt-0 justify-start xl:justify-end"
        >
          <button
            @click="exportReport"
            class="flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-medium text-white bg-[#15396F] hover:bg-[#0f2853] rounded-full transition-colors shadow-sm cursor-pointer z-10 relative"
          >
            <BaseIcon :path="mdiDownload" size="20" />
            Descargar Reporte Excel
          </button>
        </div>
      </div>

      <!-- Tabla -->
      <div
        class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-4"
      >
        <div class="overflow-x-auto">
          <table class="w-full text-sm text-left text-gray-500">
            <thead class="text-xs text-white uppercase bg-[#15396F]">
              <tr>
                <th
                  class="px-6 py-4 font-semibold text-center border-l border-blue-800/50"
                >
                  Fecha de Reg.
                </th>
                <th
                  class="px-6 py-4 font-semibold text-center border-l border-blue-800/50"
                >
                  Usuario
                </th>
                <th
                  class="px-6 py-4 font-semibold text-center border-l border-blue-800/50"
                >
                  Rol
                </th>
                <th
                  class="px-6 py-4 font-semibold text-center border-l border-blue-800/50"
                >
                  Institución
                </th>
                <th
                  class="px-6 py-4 font-semibold text-center border-l border-blue-800/50"
                >
                  Convocatoria Registrada
                </th>
              </tr>
            </thead>
            <tbody>
              <!-- Doble v-for por si un usuario tiene varias convocatorias -->
              <template v-for="user in records.data" :key="user.id">
                <tr
                  v-for="(call, index) in user.calls.length
                    ? user.calls
                    : [null]"
                  :key="user.id + '-' + index"
                  class="bg-white border-b border-gray-100 hover:bg-gray-50 transition-colors"
                >
                  <!-- Fecha de Registro -->
                  <td
                    class="px-6 py-4 text-center border-l border-gray-100 text-xs"
                  >
                    <span
                      v-if="call && call.pivot"
                      class="font-medium text-gray-700"
                    >
                      {{ new Date(call.pivot.created_at).toLocaleDateString() }}
                    </span>
                    <span v-else class="text-gray-400">-</span>
                  </td>

                  <!-- Usuario -->
                  <td class="px-6 py-4 border-l border-gray-100">
                    <div class="flex items-center gap-3">
                      <div
                        class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-xs flex-shrink-0"
                      >
                        {{ user.name.charAt(0).toUpperCase() }}
                      </div>
                      <div>
                        <p class="font-bold text-gray-800">{{ user.name }}</p>
                        <p class="text-xs text-gray-500">{{ user.email }}</p>
                      </div>
                    </div>
                  </td>

                  <!-- Rol -->
                  <td class="px-6 py-4 text-center border-l border-gray-100">
                    <div class="flex flex-wrap gap-1 justify-center">
                      <span
                        v-for="r in user.roles"
                        :key="r.id"
                        class="inline-flex px-2 py-1 rounded-md text-xs font-medium bg-gray-100 text-gray-700"
                      >
                        {{ r.name }}
                      </span>
                    </div>
                  </td>

                  <!-- Institución -->
                  <td class="px-6 py-4 text-center border-l border-gray-100">
                    <span class="font-medium text-gray-700 text-xs">
                      {{ user.institution?.name ?? "Sin institución" }}
                    </span>
                  </td>

                  <!-- Convocatoria -->
                  <td class="px-6 py-4 text-center border-l border-gray-100">
                    <div
                      v-if="call"
                      class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200"
                    >
                      <BaseIcon
                        :path="mdiFileDocumentMultipleOutline"
                        size="14"
                      />
                      {{ call.title }}
                    </div>
                    <span v-else class="text-xs text-gray-400 italic"
                      >Ninguna</span
                    >
                  </td>
                </tr>
              </template>

              <!-- Estado vacío -->
              <tr v-if="records.data.length === 0">
                <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                  No se encontraron usuarios con los filtros aplicados.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Paginación -->
        <div v-if="records.links" class="relative pb-12">
          <div
            class="flex items-center justify-center gap-4 w-full mt-6 mb-6 px-4 md:px-8 relative z-10"
          >
            <div class="h-px bg-gray-200 flex-1"></div>
            <svg
              class="w-7 h-7 text-[#15396F] bg-white"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
              />
            </svg>
            <div class="h-px bg-gray-200 flex-1"></div>
          </div>

          <div
            class="flex flex-col lg:flex-row justify-between items-center gap-6 px-4 md:px-8 mb-4 relative z-10"
          >
            <div
              class="flex items-center gap-3 bg-[#f4f7f9] border border-gray-200 px-4 py-2.5 rounded-xl shadow-sm w-full lg:w-auto flex-shrink-0"
            >
              <div
                class="w-7 h-7 rounded-full bg-[#15396F] flex items-center justify-center flex-shrink-0 shadow-sm"
              >
                <span class="text-white text-sm font-serif font-bold italic"
                  >i</span
                >
              </div>
              <div class="text-[13px] text-gray-500 leading-tight">
                Mostrando registros del
                <span class="font-bold text-[#15396F]">{{
                  records.from || 0
                }}</span>
                al
                <span class="font-bold text-[#15396F]">{{
                  records.to || 0
                }}</span
                ><br />
                de un total de
                <span class="font-bold text-[#15396F]">{{
                  records.total || 0
                }}</span>
                registros
              </div>
            </div>

            <div
              class="flex flex-wrap items-center justify-center lg:justify-end gap-2 w-full lg:max-w-[500px]"
            >
              <template v-for="(link, k) in records.links" :key="k">
                <!-- Botón Deshabilitado (Sin URL) -->
                <div
                  v-if="link.url === null"
                  class="w-10 h-10 flex items-center justify-center rounded-md border border-gray-300 bg-white text-gray-400 text-sm font-semibold cursor-not-allowed shadow-sm"
                >
                  <!-- Si es "Previous" o "Anterior" -->
                  <svg
                    v-if="
                      link.label.includes('Previous') ||
                      link.label.includes('Anterior') ||
                      link.label.includes('&laquo;')
                    "
                    class="w-4 h-4"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M15 19l-7-7 7-7"
                    ></path>
                  </svg>
                  <!-- Si es "Next" o "Siguiente" -->
                  <svg
                    v-else-if="
                      link.label.includes('Next') ||
                      link.label.includes('Siguiente') ||
                      link.label.includes('&raquo;')
                    "
                    class="w-4 h-4"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M9 5l7 7-7 7"
                    ></path>
                  </svg>
                  <!-- Si es un número -->
                  <span v-else v-html="link.label"></span>
                </div>

                <!-- Botón Activo / Con URL -->
                <a
                  v-else
                  :href="link.url"
                  class="w-10 h-10 flex items-center justify-center rounded-md border text-sm font-semibold transition-all duration-200 shadow-sm"
                  :class="
                    link.active
                      ? 'bg-[#15396F] text-white border-[#15396F]'
                      : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50 hover:border-gray-400'
                  "
                >
                  <!-- Si es "Previous" o "Anterior" -->
                  <svg
                    v-if="
                      link.label.includes('Previous') ||
                      link.label.includes('Anterior') ||
                      link.label.includes('&laquo;')
                    "
                    class="w-4 h-4"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M15 19l-7-7 7-7"
                    ></path>
                  </svg>
                  <!-- Si es "Next" o "Siguiente" -->
                  <svg
                    v-else-if="
                      link.label.includes('Next') ||
                      link.label.includes('Siguiente') ||
                      link.label.includes('&raquo;')
                    "
                    class="w-4 h-4"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M9 5l7 7-7 7"
                    ></path>
                  </svg>
                  <!-- Si es un número -->
                  <span v-else v-html="link.label"></span>
                </a>
              </template>
            </div>
          </div>

          <!-- Decoraciones Grises Oficiales -->
          <svg
            class="absolute bottom-0 left-0 w-48 h-16 pointer-events-none z-0"
            viewBox="0 0 100 50"
            preserveAspectRatio="none"
          >
            <polygon points="0,50 100,50 0,10" fill="#807E82" />
            <polygon points="0,10 100,50 0,4" fill="#15396F" />
          </svg>
          <svg
            class="absolute bottom-0 right-0 w-48 h-16 pointer-events-none z-0"
            viewBox="0 0 100 50"
            preserveAspectRatio="none"
          >
            <polygon points="100,50 0,50 100,10" fill="#807E82" />
            <polygon points="100,10 0,50 100,4" fill="#15396F" />
          </svg>
        </div>
      </div>

      <!-- Loader -->
      <div class="vl-parent">
        <loading
          v-model:active="isLoading"
          :can-cancel="false"
          :is-full-page="true"
        />
      </div>
    </LayoutMain>
  </div>
</template>