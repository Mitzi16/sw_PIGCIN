<script setup>
import FormControl from "@/Components/FormControl.vue";
import {
  mdiAccountMultiple,
  mdiFileDocumentOutline,
  mdiCertificateOutline,
} from "@mdi/js";
import { computed, inject, ref } from "vue";
import { usePage } from "@inertiajs/vue3";
import BaseButton from "@/Components/BaseButton.vue";

import AssignReviewersModal from "./Assigns.vue";
import EvaluationModal from "./Evaluation.vue";

const props = inject("props");
const getRole = inject("getRole", () => false);

// --- OBTENER USUARIO LOGUEADO ---
const user = usePage().props.auth.user;

const emit = defineEmits(["changeSection"]);

// --- ESTADOS PARA LOS MODALES ---
const isAssignModalOpen = ref(false);
const isEvaluationModalOpen = ref(false);

// --- LÓGICA DE PERMISOS PARA BOTONES ---
const isAdminOrSuperAdmin = computed(() => {
  return getRole(["Admin", "SuperAdmin"]);
});

const canEvaluate = computed(() => {
  if (isAdminOrSuperAdmin.value) return true;
  if (props.article?.editor_id === user.id) return true;

  const isReviewer = props.article?.article_reviews?.some(
    (review) => review.reviewer_id === user.id
  );
  return !!isReviewer;
});

const canAssign = computed(() => {
  return isAdminOrSuperAdmin.value || props.article?.editor_id === user.id;
});

// --- RESTO DE LA LÓGICA ---
const filteredStatuses = computed(() => {
  if (!props.articleStatuses) return [];
  return props.articleStatuses.filter((item) => item.id <= 5);
});

const hasComments = computed(() => {
  const comment = props.article?.comment;
  const commentForEditor = props.article?.comment_for_editor;
  return (
    (comment && comment.trim() !== "") ||
    (commentForEditor && commentForEditor.trim() !== "")
  );
});

const dateToLocal = (date) => {
  if (!date) return "";
  const [fecha, hora] = date.split(" ");
  if (!fecha || !hora) return "fecha inválida";
  const [day, month, year] = fecha.split("-");
  const [hour, minute] = hora.split(":");
  const d = new Date(year, month - 1, day, hour, minute);
  if (isNaN(d.getTime())) return "fecha inválida";
  return `${day}-${month}-${year} ${hour}:${minute}`;
};

const getIcon = (id) => {
  switch (id) {
    case 1:
      return '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />';
    case 2:
      return '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />';
    case 3:
      return '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />';
    case 4:
      return '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />';
    case 5:
      return '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />';
    default:
      return "";
  }
};
</script>

<template>
  <div
    class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden relative max-w-4xl mx-auto"
  >
    <div
      class="absolute top-0 right-0 w-48 h-24 bg-blue-50/40 rounded-bl-full pointer-events-none"
    ></div>
    <div class="absolute bottom-0 right-0 w-full h-2 bg-[#15396F]"></div>

    <!-- ENCABEZADO -->
    <div
      class="bg-[#15396F] text-white px-4 py-2 flex items-center gap-3 relative z-10 w-max rounded-r-full pr-8 mb-4"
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
          d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"
        />
      </svg>
      <h2 class="text-base font-bold">Proceso editorial</h2>
    </div>

    <div class="px-6 pb-6 relative z-10">
      <!-- STEPPER HORIZONTAL -->
      <div class="relative flex items-start justify-between w-full mb-6">
        <!-- Línea de fondo: Blanca si está en paso 1, Gris si ya avanzó -->
        <div
          class="absolute top-4 left-0 right-0 h-1 -z-10 rounded-full transition-colors duration-300"
          :class="
            props.article.article_status_id > 1 ? 'bg-gray-200' : 'bg-white'
          "
        ></div>

        <!-- Línea azul de progreso: Oculto si está en paso 1 -->
        <div
          v-show="props.article.article_status_id > 1"
          class="absolute top-4 left-0 h-1 bg-blue-600 -z-10 rounded-full transition-all duration-500"
          :style="{
            width: `${
              ((props.article.article_status_id - 1) /
                (filteredStatuses.length - 1)) *
              100
            }%`,
          }"
        ></div>

        <div
          v-for="item in filteredStatuses"
          :key="item.id"
          class="flex flex-col items-center relative flex-1"
        >
          <!-- Círculo con el número -->
          <div
            class="w-8 h-8 rounded-full flex items-center justify-center transition-all duration-300 z-10 font-bold text-sm"
            :class="{
              'bg-blue-600 text-white border-[3px] border-white shadow-[0_0_0_3px_rgba(37,99,235,0.15)]':
                item.id === props.article.article_status_id,
              'bg-gray-400 text-white border-2 border-white':
                item.id < props.article.article_status_id,
              'bg-gray-300 text-white border-2 border-white':
                item.id > props.article.article_status_id,
            }"
          >
            <span v-if="item.id <= props.article.article_status_id">{{
              item.id
            }}</span>
            <span v-else class="opacity-70">{{ item.id }}</span>
          </div>

          <!-- Caja con el ícono y nombre del paso -->
          <div
            class="mt-3 p-3 rounded-lg text-center w-28 transition-all duration-300 flex flex-col items-center gap-1"
            :class="{
              'bg-[#eef2fa] shadow-sm border border-blue-100':
                item.id === props.article.article_status_id,
              'bg-[#f3f4f6] text-gray-400':
                item.id !== props.article.article_status_id,
            }"
          >
            <svg
              class="w-5 h-5 mb-1"
              :class="
                item.id === props.article.article_status_id
                  ? 'text-[#15396F]'
                  : 'text-gray-400'
              "
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
              v-html="getIcon(item.id)"
            ></svg>

            <div
              class="text-xs font-semibold leading-tight"
              :class="
                item.id === props.article.article_status_id
                  ? 'text-[#15396F]'
                  : 'text-gray-400'
              "
            >
              {{ item.name }}
            </div>

            <!-- Fecha (Solo visible en el paso actual) -->
            <div
              v-if="item.id === props.article.article_status_id"
              class="text-[10px] text-blue-600 font-medium mt-1 flex items-center gap-1"
            >
              <svg
                class="w-3 h-3"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                ></path>
              </svg>
              {{ dateToLocal(props.article.updated_at) }}
            </div>
          </div>
        </div>
      </div>
      <!-- BARRA DE ACCIONES -->
      <div
        class="mt-6 pt-4 border-t border-gray-200 flex flex-col md:flex-row items-center justify-between gap-3"
      >
        <div class="flex items-center gap-2">
          <span class="text-sm font-bold text-gray-500 uppercase tracking-wider"
            >Acciones Rápidas</span
          >
        </div>

        <div class="flex flex-wrap gap-2 justify-center md:justify-end">
          <BaseButton
            v-if="canAssign"
            color="white"
            :icon="mdiAccountMultiple"
            label="Asignar"
            class="border-2 border-[#15396F] text-[#15396F] hover:bg-blue-50 rounded-lg px-4 py-2 text-sm font-medium shadow-sm transition-colors"
            @click="isAssignModalOpen = true"
          />

          <BaseButton
            v-if="canEvaluate"
            color="white"
            :icon="mdiFileDocumentOutline"
            label="Evaluar"
            class="border-2 border-[#15396F] text-[#15396F] hover:bg-blue-50 rounded-lg px-4 py-2 text-sm font-medium shadow-sm transition-colors"
            @click="isEvaluationModalOpen = true"
          />

          <BaseButton
            v-if="
              [3, 4].includes(props.article.article_status_id) &&
              isAdminOrSuperAdmin
            "
            color="info"
            :icon="mdiCertificateOutline"
            label="Reconocimientos"
            class="bg-[#15396F] hover:bg-[#0f2a54] text-white border-none rounded-lg px-4 py-2 text-sm font-medium shadow-sm transition-colors"
            @click="emit('changeSection', 'recognitions')"
          />
        </div>
      </div>

      <!-- COMENTARIOS (Se ocultan si el artículo acaba de regresar a estatus 1) -->
      <div
        v-if="hasComments && props.article.article_status_id > 1"
        class="mt-6"
      >
        <hr class="mb-4 border-gray-200" />
        <h2 class="text-base font-bold text-[#15396F] mb-3">
          Comentarios del editor
        </h2>
        <div class="bg-gray-50 p-3 rounded-lg border border-gray-200">
          <ul
            v-if="props.article.article_status.is_evaluation"
            role="list"
            class="divide-y divide-gray-200"
          >
            <li class="py-2">
              <div class="flex items-center space-x-2 mb-2">
                <img
                  class="w-8 h-8 rounded-full border border-white shadow-sm"
                  :src="props.article?.editor?.file?.path ?? '/img/user.jpg'"
                  alt="Editor image"
                />
                <div>
                  <p class="text-xs font-bold text-gray-900">Editor en Jefe</p>
                </div>
              </div>
              <FormControl
                disabled
                type="textarea"
                height="h-20"
                v-model="props.article.comment"
                placeholder="Sin comentarios..."
                class="bg-white text-sm"
              />
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>

  <!-- VENTANAS FLOTANTES (MODALES) -->
  <!-- Modal Asignar -->
  <div
    v-if="isAssignModalOpen"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
  >
    <div
      class="bg-white rounded-2xl shadow-xl w-full max-w-3xl max-h-[90vh] flex flex-col relative overflow-hidden"
    >
      <button
        @click="isAssignModalOpen = false"
        class="absolute top-4 right-4 text-gray-500 hover:text-gray-800 z-10 transition-colors"
      >
        <svg
          class="w-6 h-6"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M6 18L18 6M6 6l12 12"
          ></path>
        </svg>
      </button>
      <div class="p-6 overflow-y-auto w-full h-full">
        <AssignReviewersModal
          :showModal="isAssignModalOpen"
          @close="isAssignModalOpen = false"
        />
      </div>
    </div>
  </div>

  <!-- Modal Evaluación -->
  <div
    v-if="isEvaluationModalOpen"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
  >
    <div
      class="bg-white rounded-2xl shadow-xl w-full max-w-3xl max-h-[90vh] flex flex-col relative overflow-hidden"
    >
      <button
        @click="isEvaluationModalOpen = false"
        class="absolute top-4 right-4 text-gray-500 hover:text-gray-800 z-10 transition-colors"
      >
        <svg
          class="w-6 h-6"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M6 18L18 6M6 6l12 12"
          ></path>
        </svg>
      </button>
      <div class="p-6 overflow-y-auto w-full h-full">
        <EvaluationModal
          :showModal="isEvaluationModalOpen"
          @close="isEvaluationModalOpen = false"
        />
      </div>
    </div>
  </div>
</template>