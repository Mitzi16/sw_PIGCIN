<script setup>
import { Head, Link } from "@inertiajs/vue3";
import LayoutMain from "@/Layouts/LayoutMain.vue";
import HeadLogo from "@/Components/HeadLogo.vue";
import BaseIcon from "@/Components/BaseIcon.vue";
import {
  mdiPlus,
  mdiLinkVariant,
  mdiCheckCircle,
  mdiClockOutline,
} from "@mdi/js";
import Swal from "sweetalert2";

const props = defineProps({
  title: String,
  invitations: Object,
   allRoles: Object,
});

const copyToClipboard = (token) => {
  const url = `${window.location.origin}/register?invite=${token}`;
  navigator.clipboard.writeText(url).then(() => {
    Swal.fire({
      title: "¡Copiado!",
      text: "El enlace de invitación ha sido copiado al portapapeles.",
      icon: "success",
      confirmButtonColor: "#15396F",
      timer: 2000,
      showConfirmButton: false,
    });
  });
};
</script>

<template>
  <HeadLogo :title="title" />
  <LayoutMain>
    <!-- Banner Superior -->
    <div
      class="relative bg-white border border-gray-200 rounded-xl overflow-hidden mb-5 shadow-sm flex items-center min-h-[85px] w-full"
    >
      <div class="relative z-10 px-6 py-4 flex items-center w-full">
        <div
          class="w-11 h-11 rounded-full bg-[#15396F] flex items-center justify-center text-white shadow-sm flex-shrink-0"
        >
          <BaseIcon :path="mdiLinkVariant" class="w-5 h-5" />
        </div>
        <div class="h-8 w-[2px] bg-[#15396F] mx-4 flex-shrink-0"></div>
        <div>
          <h1
            class="text-xl md:text-2xl font-bold text-[#15396F] tracking-wide"
          >
            {{ title }}
          </h1>
          <p class="text-xs md:text-sm text-gray-500 mt-0.5">
            Administra los enlaces de registro para nuevos usuarios
          </p>
        </div>
      </div>
    </div>

    <!-- Alertas -->
    <div class="mb-4" v-if="$page.props.flash.success">
      <div
        class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded shadow-sm flex justify-between items-center"
      >
        <p class="font-bold">¡Éxito!</p>
        <p>{{ $page.props.flash.success }}</p>
      </div>
    </div>

    <!-- Botones de Acción -->
    <div class="flex justify-end mb-6">
      <Link
        href="/invitation/create"
        class="flex items-center gap-2 px-5 py-2.5 text-sm font-bold text-white bg-[#15396F] hover:bg-[#0f2853] rounded-full transition-colors shadow-sm"
      >
        <BaseIcon :path="mdiPlus" class="w-4 h-4" />
        Generar Invitación
      </Link>
    </div>

    <!-- Tabla -->
    <div
      class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-4"
    >
      <div class="overflow-x-auto">
        <table class="w-full text-sm text-left text-gray-500">
          <thead class="text-xs text-white uppercase bg-[#15396F]">
            <tr>
              <th class="px-4 py-4 font-semibold text-center">Creador</th>
              <th
                class="px-4 py-4 font-semibold text-center border-l border-blue-800/50"
              >
                Rol
              </th>
              <th
                class="px-4 py-4 font-semibold text-center border-l border-blue-800/50"
              >
                Institución
              </th>
              <th
                class="px-4 py-4 font-semibold text-center border-l border-blue-800/50"
              >
                Convocatoria
              </th>
              <th
                class="px-4 py-4 font-semibold text-center border-l border-blue-800/50"
              >
                Estado
              </th>
              <th
                class="px-4 py-4 font-semibold text-center border-l border-blue-800/50"
              >
                Acciones
              </th>
            </tr>
          </thead>
          <tbody>
            <!-- Actualizamos colspan a 6 por la nueva columna -->
            <tr v-if="invitations.data.length === 0">
              <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                No hay invitaciones generadas aún.
              </td>
            </tr>
            <tr
              v-for="invite in invitations.data"
              :key="invite.id"
              class="bg-white border-b border-gray-100 hover:bg-gray-50 transition-colors"
            >
              <!-- Nueva columna del creador -->
              <td class="px-4 py-4 text-center text-gray-600 text-xs">
                {{ invite.creator ? invite.creator.name : "Sistema" }}
              </td>

              <!-- 👇 AQUÍ ESTÁ EL CAMBIO 👇 -->
              <td class="px-4 py-4 text-center border-l border-gray-100">
                <div class="flex flex-wrap gap-1 justify-center">
                  <span
                    v-for="id in invite.role_ids"
                    :key="id"
                    class="bg-blue-100 text-blue-800 text-xs font-semibold px-2 py-0.5 rounded"
                  >
                    {{ allRoles[id] || "Rol " + id }}
                  </span>
                </div>
              </td>
              <!-- 👆 FIN DEL CAMBIO 👆 -->

              <td
                class="px-4 py-4 text-center border-l border-gray-100 text-gray-800"
              >
                {{ invite.institution.name }}
              </td>
              <td
                class="px-4 py-4 text-center border-l border-gray-100 text-gray-600"
              >
                {{ invite.call ? invite.call.title : "General" }}
              </td>
              <td class="px-4 py-4 text-center border-l border-gray-100">
                <span
                  v-if="invite.used_at"
                  class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-600"
                >
                  <BaseIcon :path="mdiClockOutline" class="w-3 h-3" /> Usado
                </span>
                <span
                  v-else
                  class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-600"
                >
                  <BaseIcon :path="mdiCheckCircle" class="w-3 h-3" /> Disponible
                </span>
              </td>
              <td class="px-4 py-4 text-center border-l border-gray-100">
                <button
                  @click="copyToClipboard(invite.token)"
                  :disabled="invite.used_at"
                  class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg shadow-sm transition-colors text-xs font-bold disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-1 mx-auto"
                >
                  <BaseIcon :path="mdiLinkVariant" class="w-4 h-4" /> Copiar
                  Enlace
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </LayoutMain>
</template>