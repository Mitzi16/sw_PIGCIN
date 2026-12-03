<script setup>
import LayoutMain from "@/Layouts/LayoutMain.vue";
import NotificationBar from "@/Components/NotificationBar.vue";
import { router, Head, Link, usePage } from "@inertiajs/vue3";
import { ref, reactive, computed, onMounted, onUnmounted } from "vue";
import Loading from "vue-loading-overlay";
import "vue-loading-overlay/dist/css/index.css";
import { limitText } from "@/Hooks/useFormato";
import { useCan } from "@/Hooks/usePermissions";
import Swal from "sweetalert2";

const page = usePage();

// --- LÓGICA DE PERMISOS Y ROLES ---
const allowedRoles = ["SuperAdmin", "Admin", "Editor", "Revisor", "Admin-Revista"];
const canExport = computed(() => {
  const roles = page.props.auth?.user?.roles ?? [];
  return roles.some((role) => allowedRoles.includes(role.name));
});

const isPostulante = computed(() => {
  const roles = page.props.auth?.user?.roles ?? [];
  return roles.some((r) => r.name === "Postulante");
});

const isAdmin = computed(() => {
  const roles = page.props.auth?.user?.roles ?? [];
  return roles.some((r) => r.name === "Admin");
});

const isSuperAdmin = computed(() => {
  const roles = page.props.auth?.user?.roles ?? [];
  return roles.some((r) => r.name === "SuperAdmin" || r.name === "Super Admin");
});

const canFilter = computed(() => isAdmin.value || isSuperAdmin.value);

const canCreate = computed(() => useCan("article.store"));
const canUpdateArticle = computed(() => useCan("article.update"));
const canDelete = computed(() => isAdmin.value || isSuperAdmin.value);

// --- PROPS ---
const props = defineProps({
  name: { type: String, default: "Index" },
  title: { type: String, required: true },
  articles: {
    type: Object,
    default: () => ({ data: [], links: [], total: 0, from: 0, to: 0 }),
    required: true,
  },
  isReviewer: { type: Boolean, required: true },
  routeName: { type: String, required: true },
  currentRouteName: { type: String, required: true },
  search: { type: String, default: "" },
  direction: { type: String, default: "" },
  admins: { type: Array, default: () => [] },
  institutions: { type: Array, default: () => [] },
  calls: { type: Array, default: () => [] },
});

// --- ESTADO DE FILTROS Y BÚSQUEDA ---
const search = ref(props.search);
const isLoading = ref(false);

const state = reactive({
  filters: {
    search: search,
    order: props.articles?.order ?? "created_at",
    direction: props.direction,
    admin_id: "",
    institution_id: "",
    call_id: "",
  },
});

// --- ESTADO DEL DROPDOWN ---
const isDropdownOpen = ref(false);
const activeFilter = ref("convocatorias");
const dropdownRef = ref(null);

const setFilterType = (type) => {
  activeFilter.value = type;
  isDropdownOpen.value = false;
};

const handleClickOutside = (event) => {
  if (dropdownRef.value && !dropdownRef.value.contains(event.target)) {
    isDropdownOpen.value = false;
  }
};

// --- MODAL PARA VER TÍTULO COMPLETO ---
const showTitleModal = ref(false);
const modalTitle = ref("");

const openTitleModal = (title) => {
  modalTitle.value = title;
  showTitleModal.value = true;
};

const closeTitleModal = () => {
  showTitleModal.value = false;
  modalTitle.value = "";
};

// Helper para detectar si el título es "largo" (ajustado a 20 caracteres para el nuevo diseño)
const isLongTitle = (title) => {
  if (!title) return false;
  return title.length > 20;
};

const handleEscape = (e) => {
  if (e.key === "Escape") closeTitleModal();
};

onMounted(() => {
  document.addEventListener("click", handleClickOutside);
  document.addEventListener("keydown", handleEscape);
});

onUnmounted(() => {
  document.removeEventListener("click", handleClickOutside);
  document.removeEventListener("keydown", handleEscape);
});

// --- ACCIONES ---
const filterSearch = () => {
  isLoading.value = true;
  router.get(
    route(`${props.routeName}index`, state.filters, { replace: true }),
    {},
    { onFinish: () => (isLoading.value = false) }
  );
};

const cleanFilters = () => {
  search.value = "";
  state.filters.admin_id = "";
  state.filters.institution_id = "";
  state.filters.call_id = "";
  activeFilter.value = "convocatorias";
  isLoading.value = true;
  router.get(
    route(`${props.routeName}index`),
    {},
    { onFinish: () => (isLoading.value = false) }
  );
};

const exportExcel = () => window.open(route(`${props.routeName}export`), "_blank");

const canEdit = (id) => {
  if (isPostulante.value || !canUpdateArticle.value) return false;
  const article = props.articles.data.find((a) => a?.id === id);
  return article?.isPostulant && article?.status?.can_edit;
};

const confirmEditContribution = (id) => {
  router.visit(route(`${props.routeName}edit`, id));
};

// --- DISEÑO SWEETALERT PERSONALIZADO ---
const swalCustomClass = {
  popup: "custom-swal-popup",
  title: "custom-swal-title",
  htmlContainer: "custom-swal-html",
  confirmButton: "custom-swal-confirm",
  cancelButton: "custom-swal-cancel",
  icon: "custom-swal-icon",
};

const confirmContribution = () => {
  Swal.fire({
    title: "¿Crear nuevo artículo?",
    html: `
      <p class="text-gray-600 mb-4">Serás redirigido al formulario de creación.</p>
      <p class="text-sm font-semibold text-gray-700 mt-2 mb-2">Escribe <span class="text-[#15396F] font-bold">CONFIRMAR</span> para continuar:</p>
      <input type="text" id="swal-input-create" class="swal2-input !w-3/4 !mx-auto !rounded-lg !border-gray-300 focus:!ring-[#15396F] focus:!border-[#15396F] text-center uppercase font-bold" placeholder="Escribe CONFIRMAR">
    `,
    icon: "question",
    showCancelButton: true,
    confirmButtonText:
      '<svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg> Aceptar',
    cancelButtonText:
      '<svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg> Cancelar',
    customClass: swalCustomClass,
    buttonsStyling: false,
    preConfirm: () => {
      const inputValue = document.getElementById("swal-input-create").value;
      if (inputValue.toUpperCase() !== "CONFIRMAR") {
        Swal.showValidationMessage("Debes escribir exactamente la palabra CONFIRMAR");
        return false;
      }
      return true;
    },
  }).then((result) => {
    if (result.isConfirmed) {
      router.visit(route(`${props.routeName}create`));
    }
  });
};

const confirmDelete = (id) => {
  Swal.fire({
    title: "¿Estás seguro?",
    html: `
      <p class="text-gray-600 mb-2">¡No podrás revertir esta acción!</p>
      <p class="text-sm font-semibold text-gray-700 mt-4 mb-2">Escribe <span class="text-red-600 font-bold">ELIMINAR</span> para confirmar:</p>
      <input type="text" id="swal-input-confirm" class="swal2-input !w-3/4 !mx-auto !rounded-lg !border-gray-300 focus:!ring-[#15396F] focus:!border-[#15396F] text-center uppercase font-bold" placeholder="Escribe ELIMINAR">
    `,
    icon: "warning",
    showCancelButton: true,
    confirmButtonText:
      '<svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg> Sí, eliminar',
    cancelButtonText:
      '<svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg> Cancelar',
    customClass: swalCustomClass,
    buttonsStyling: false,
    preConfirm: () => {
      const inputValue = document.getElementById("swal-input-confirm").value;
      if (inputValue.toUpperCase() !== "ELIMINAR") {
        Swal.showValidationMessage("Debes escribir exactamente la palabra ELIMINAR");
        return false;
      }
      return true;
    },
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(route(`${props.routeName}destroy`, id), {
        preserveScroll: true,
        onSuccess: () => {
          Swal.fire({
            title: "¡Eliminado!",
            text: "El artículo ha sido eliminado correctamente.",
            icon: "success",
            customClass: swalCustomClass,
            buttonsStyling: false,
            confirmButtonText: "Entendido",
          });
        },
      });
    }
  });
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
    <LayoutMain>
      <!-- Banner Superior -->
      <div class="relative bg-white border border-gray-200 rounded-xl overflow-hidden mb-5 shadow-sm flex items-center min-h-[85px] w-full">
        <div class="absolute inset-y-0 right-0 w-[50%] overflow-hidden pointer-events-none hidden md:block z-0">
          <img src="/img/azul.png" alt="TecNM" class="absolute right-6 top-1/2 -translate-y-1/2 h-20 w-auto opacity-30 grayscale object-contain" />
          <div class="absolute -top-10 -bottom-10 right-[25%] w-10 bg-[#15396F] -skew-x-12"></div>
          <div class="absolute -top-10 -bottom-10 right-[36%] w-2.5 bg-[#7cb0f7] -skew-x-12"></div>
        </div>
        <div class="relative z-10 px-6 py-4 flex items-center w-full md:w-3/4">
          <div class="w-11 h-11 rounded-full bg-[#15396F] flex items-center justify-center text-white shadow-sm flex-shrink-0">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M19 4h-1V2h-2v2H8V2H6v2H5c-1.11 0-1.99.9-1.99 2L3 20c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H5V10h14v10zm0-12H5V6h14v2z"/></svg>
          </div>
          <div class="h-8 w-[2px] bg-[#15396F] mx-4 flex-shrink-0"></div>
          <div>
            <h1 class="text-xl md:text-2xl font-bold text-[#15396F] tracking-wide">{{ title }}</h1>
            <p class="text-xs md:text-sm text-gray-500 mt-0.5">Consulta y administra los artículos del sistema</p>
            <p v-if="isAdmin && !isSuperAdmin" class="text-[11px] md:text-xs text-amber-600 mt-1 flex items-center gap-1">
              <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
              Mostrando únicamente artículos de tu convocatoria e institución asignadas.
            </p>
          </div>
        </div>
      </div>

      <div class="mb-4 space-y-2">
        <NotificationBar v-if="$page.props.flash?.success" color="success" outline="false">{{ $page.props.flash.success }}</NotificationBar>
        <NotificationBar v-if="$page.props.flash?.error" color="danger" outline="false">{{ $page.props.flash.error }}</NotificationBar>
      </div>

      <!-- BARRA DE FILTROS -->
      <div class="mb-6">
        <div class="flex flex-col md:flex-row items-center gap-4 w-full mb-6">
          
          <!-- Buscador -->
          <div class="relative w-full" :class="canFilter ? 'md:w-[400px]' : 'md:w-[500px]'">
            <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
              <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <input type="search" v-model="search" @keyup.enter="filterSearch" class="bg-white border border-gray-300 text-gray-900 text-sm rounded-full focus:ring-[#15396F] focus:border-[#15396F] block w-full pl-11 p-2.5 placeholder-gray-400 shadow-sm" placeholder="Buscar..." />
          </div>

          <!-- Dropdown Filtro -->
          <div v-if="canFilter" class="relative w-full md:w-[250px]" ref="dropdownRef">
            <button @click="isDropdownOpen = !isDropdownOpen" type="button" class="flex items-center justify-between gap-2 bg-[#e6f0ff] border border-[#a3c4f3] text-[#15396F] font-medium text-sm rounded-full px-5 py-2.5 shadow-sm hover:bg-[#d0e1ff] transition-colors w-full">
              <div class="flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                <span>{{ activeFilter === 'convocatorias' ? 'Convocatorias' : activeFilter === 'instituciones' ? 'Instituciones' : 'Administradores' }}</span>
              </div>
              <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': isDropdownOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
            </button>

            <div v-if="isDropdownOpen" class="absolute z-20 mt-2 w-full bg-white border border-gray-200 rounded-xl shadow-lg py-2">
              <button @click="setFilterType('convocatorias')" class="flex items-center gap-3 w-full px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-100 transition-colors" :class="{ 'bg-blue-50 text-[#15396F] font-semibold': activeFilter === 'convocatorias' }">
                <svg class="w-4 h-4 text-[#15396F]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                Convocatorias
              </button>
              <button @click="setFilterType('instituciones')" class="flex items-center gap-3 w-full px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-100 transition-colors" :class="{ 'bg-blue-50 text-[#15396F] font-semibold': activeFilter === 'instituciones' }">
                <svg class="w-4 h-4 text-[#15396F]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                Instituciones
              </button>
              <button @click="setFilterType('administradores')" class="flex items-center gap-3 w-full px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-100 transition-colors" :class="{ 'bg-blue-50 text-[#15396F] font-semibold': activeFilter === 'administradores' }">
                <svg class="w-4 h-4 text-[#15396F]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                Administradores
              </button>
            </div>
          </div>

          <!-- Botón Limpiar -->
          <button v-if="canFilter" @click="cleanFilters" type="button" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-500 p-2.5 rounded-xl shadow-sm transition-colors flex-shrink-0" title="Limpiar filtros">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
          </button>
        </div>

        <div class="flex flex-wrap gap-3">
          <button v-if="canCreate" @click="confirmContribution" class="flex items-center justify-center gap-2 px-6 py-2.5 text-sm font-medium text-white bg-[#15396F] hover:bg-[#0f2853] rounded-full transition-colors shadow-sm">
            <svg class="w-5 h-5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Agregar
          </button>
          <button v-if="canExport" @click="exportExcel" class="flex items-center justify-center gap-2 px-6 py-2.5 text-sm font-medium text-white bg-[#15396F] hover:bg-[#0f2853] rounded-full transition-colors shadow-sm">
            <svg class="w-4 h-4 pointer-events-none" fill="currentColor" viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z" /></svg>
            Exportar
          </button>
        </div>
      </div>

      <!-- Tabla -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-4">
        <div class="overflow-x-auto">
          <table class="w-full text-sm text-left text-gray-500">
            <thead class="text-xs text-white uppercase bg-[#15396F]">
              <tr>
                <th scope="col" class="px-2 py-2.5 font-semibold text-center border-l border-blue-800/50">Identificador</th>
                <!-- Ancho del título reducido -->
                <th scope="col" class="px-2 py-2.5 font-semibold text-center border-l border-blue-800/50 w-[150px] min-w-[150px]">Título</th>
                <th v-if="!isPostulante" scope="col" class="px-2 py-2.5 font-semibold text-center border-l border-blue-800/50">Tipo</th>
                <th scope="col" class="px-2 py-2.5 font-semibold text-center border-l border-blue-800/50">Convocatoria</th>
                <th v-if="!isPostulante" scope="col" class="px-2 py-2.5 font-semibold text-center border-l border-blue-800/50">Institución / Postulante</th>
                <th v-if="!isPostulante" scope="col" class="px-2 py-2.5 font-semibold text-center border-l border-blue-800/50">Programa / Área</th>
                <th v-if="currentRouteName === 'article.qualify'" class="px-2 py-2.5 font-semibold text-center border-l border-blue-800/50">Estatus Eval.</th>
                <th v-else class="px-2 py-2.5 font-semibold text-center border-l border-blue-800/50">Estatus</th>
                <th scope="col" class="px-2 py-2.5 font-semibold text-center border-l border-blue-800/50">Comprobante</th>
                <th scope="col" class="px-2 py-2.5 font-semibold text-center border-l border-blue-800/50 w-24">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <template v-if="articles && articles.data && articles.data.length > 0">
                <!-- Se redujo el padding de las celdas para que no haya tanto espacio en blanco -->
                <tr v-for="item in articles.data" :key="item.id" class="bg-white border-b border-gray-100 hover:bg-gray-50 transition-colors">
                  <td class="px-2 py-1.5 text-gray-700 text-center border-l border-gray-100 text-xs">{{ item.folio }}</td>
                  
                  <!-- CELDA DEL TÍTULO TOTALMENTE COMPACTA -->
                  <td class="px-2 py-1.5 text-gray-800 font-medium border-l border-gray-100">
                    <div class="flex items-center justify-center gap-1 w-full">
                      <span class="truncate text-xs" :title="item.title">
                        {{ limitText(item.title, 24) }}
                      </span>
                      <button
                        v-if="isLongTitle(item.title)"
                        @click="openTitleModal(item.title)"
                        type="button"
                        class="flex-shrink-0 p-0.5 text-gray-400 hover:text-[#15396F] hover:bg-blue-50 rounded transition-colors"
                        title="Ver título completo"
                      >
                        <!-- Icono de 3 puntos (Más opciones) -->
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                          <path d="M6 10c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm12 0c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm-6 0c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/>
                        </svg>
                      </button>
                    </div>
                  </td>
                  
                  <td v-if="!isPostulante" class="px-2 py-1.5 text-gray-600 text-center border-l border-gray-100 text-xs">{{ item.article_type?.name ?? "Sin tipo" }}</td>
                  <td class="px-2 py-1.5 text-gray-600 text-center border-l border-gray-100 text-xs">{{ item.call_name }}</td>
                  <td v-if="!isPostulante" class="px-2 py-1.5 text-center border-l border-gray-100">
                    <div class="font-semibold text-gray-800 text-xs">{{ item.institution_name }}</div>
                    <div class="text-[10px] text-gray-500 mt-0.5">{{ item.postulant_name }}</div>
                  </td>
                  <td v-if="!isPostulante" class="px-2 py-1.5 text-center border-l border-gray-100">
                    <div class="font-semibold text-gray-800 text-xs">{{ item.program }}</div>
                    <div class="text-[10px] text-gray-500 mt-0.5">{{ item.area }}</div>
                  </td>
                  <td v-if="currentRouteName === 'article.qualify'" class="px-2 py-1.5 text-center border-l border-gray-100">
                    <span v-if="item.statusReviewer" class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-600"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Evaluado</span>
                    <span v-else class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-600"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Pendiente</span>
                  </td>
                  <td v-else class="px-2 py-1.5 text-center border-l border-gray-100">
                    <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-full text-[10px] font-bold" :class="item.status.class">{{ item.status.name }}</span>
                  </td>
                  <td class="px-2 py-1.5 text-gray-600 text-center border-l border-gray-100 text-xs">{{ item.paymentVoucherStatus?.name ?? "N/A" }}</td>
                  
                  <!-- ACCIONES -->
                  <td class="px-2 py-1.5 border-l border-gray-100">
                    <div class="flex justify-center gap-1.5">
                      <Link :href="route(`${routeName}show`, item.id)" class="bg-[#15396F] hover:bg-[#0f2853] text-white p-1.5 rounded-lg shadow-sm transition-colors" title="Ver">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                      </Link>

                      <template v-if="!isPostulante">
                        <button v-if="canEdit(item.id)" @click="confirmEditContribution(item.id)" class="bg-[#0d6efd] hover:bg-blue-700 text-white p-1.5 rounded-lg shadow-sm transition-colors" title="Editar">
                          <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                        </button>
                        <button v-if="canDelete" @click="confirmDelete(item.id)" class="bg-red-500 hover:bg-red-600 text-white p-1.5 rounded-lg shadow-sm transition-colors" title="Eliminar">
                          <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                        </button>
                      </template>
                    </div>
                  </td>
                </tr>
              </template>
              <tr v-else>
                <td :colspan="isPostulante ? 6 : 9" class="px-4 py-6 text-center text-gray-500 text-xs">No se encontraron artículos.</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Paginación -->
        <div v-if="articles && articles.links" class="relative pb-12">
          <div class="flex items-center justify-center gap-4 w-full mt-6 mb-6 px-4 md:px-8 relative z-10">
            <div class="h-px bg-gray-200 flex-1"></div>
            <svg class="w-7 h-7 text-[#15396F] bg-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
            <div class="h-px bg-gray-200 flex-1"></div>
          </div>
          <div class="flex flex-col lg:flex-row justify-between items-center gap-6 px-4 md:px-8 mb-4 relative z-10">
            <div class="flex items-center gap-3 bg-[#f4f7f9] border border-gray-200 px-4 py-2.5 rounded-xl shadow-sm w-full lg:w-auto flex-shrink-0">
              <div class="w-7 h-7 rounded-full bg-[#15396F] flex items-center justify-center flex-shrink-0 shadow-sm"><span class="text-white text-sm font-serif font-bold italic">i</span></div>
              <div class="text-[13px] text-gray-500 leading-tight">
                Mostrando registros del <span class="font-bold text-[#15396F]">{{ articles.from || 0 }}</span> al <span class="font-bold text-[#15396F]">{{ articles.to || 0 }}</span><br />
                de un total de <span class="font-bold text-[#15396F]">{{ articles.total || 0 }}</span> registros
              </div>
            </div>
            <div class="flex flex-wrap items-center justify-center lg:justify-end gap-2 w-full lg:max-w-[500px]">
              <template v-for="(link, k) in articles.links" :key="k">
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

      <!-- MODAL FLOTANTE: TÍTULO COMPLETO -->
      <Teleport to="body">
        <Transition
          enter-active-class="transition ease-out duration-200"
          enter-from-class="opacity-0"
          enter-to-class="opacity-100"
          leave-active-class="transition ease-in duration-150"
          leave-from-class="opacity-100"
          leave-to-class="opacity-0"
        >
          <div
            v-if="showTitleModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-sm"
            @click.self="closeTitleModal"
          >
            <Transition
              enter-active-class="transition ease-out duration-200"
              enter-from-class="opacity-0 scale-95"
              enter-to-class="opacity-100 scale-100"
              leave-active-class="transition ease-in duration-150"
              leave-from-class="opacity-100 scale-100"
              leave-to-class="opacity-0 scale-95"
            >
              <div
                v-if="showTitleModal"
                class="bg-white rounded-xl shadow-2xl border border-gray-200 w-full max-w-md overflow-hidden"
              >
                <!-- Header -->
                <div class="flex items-center justify-between px-5 py-3 bg-[#15396F]">
                  <h3 class="text-sm font-semibold text-white flex items-center gap-2">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                      <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z" />
                    </svg>
                    Título del artículo
                  </h3>
                  <button
                    @click="closeTitleModal"
                    type="button"
                    class="text-white/80 hover:text-white transition-colors p-1 rounded-md hover:bg-white/10"
                    title="Cerrar"
                  >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                  </button>
                </div>

                <!-- Body -->
                <div class="px-5 py-4">
                  <p class="text-sm text-gray-800 leading-relaxed break-words whitespace-pre-line">
                    {{ modalTitle }}
                  </p>
                </div>

                <!-- Footer -->
                <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex justify-end">
                  <button
                    @click="closeTitleModal"
                    type="button"
                    class="px-4 py-1.5 text-sm font-medium text-white bg-[#15396F] hover:bg-[#0f2853] rounded-full transition-colors shadow-sm"
                  >
                    Cerrar
                  </button>
                </div>
              </div>
            </Transition>
          </div>
        </Transition>
      </Teleport>
    </LayoutMain>
  </div>
</template>

<style>
/* --- ESTILOS PERSONALIZADOS PARA SWEETALERT2 --- */
.custom-swal-popup {
  border-radius: 1rem !important;
  padding: 0 !important;
  background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%2315396F" fill-opacity="1" d="M0,160L48,170.7C96,181,192,203,288,197.3C384,192,480,160,576,165.3C672,171,768,213,864,213.3C960,213,1056,171,1152,149.3C1248,128,1344,128,1392,128L1440,128L1440,0L1392,0C1344,0,1248,0,1152,0C1056,0,960,0,864,0C768,0,672,0,576,0C480,0,384,0,288,0C192,0,96,0,48,0L0,0Z"></path></svg>') !important;
  background-size: 100% 130px !important;
  background-repeat: no-repeat !important;
  background-position: top !important;
  overflow: hidden;
  background-color: white !important;
}
.custom-swal-title {
  color: #15396f !important;
  font-weight: bold !important;
  margin-top: 3.5rem !important;
  font-size: 1.5rem !important;
}
.custom-swal-html {
  padding: 0 2rem 1rem 2rem !important;
  margin-top: 0.5rem !important;
}
.custom-swal-icon {
  margin-top: 1.5rem !important;
  border-color: #f59e0b !important;
  color: #f59e0b !important;
  background-color: white !important;
  border-radius: 50% !important;
}
.custom-swal-popup .swal2-actions {
  margin-top: 1.5rem !important;
  margin-bottom: 2rem !important;
  gap: 1rem !important;
  padding: 0 1rem !important;
}
.custom-swal-confirm {
  background-color: #15396f !important;
  color: white !important;
  border-radius: 9999px !important;
  padding: 0.6rem 2rem !important;
  font-weight: 600 !important;
  margin: 0 !important;
  border: none !important;
  transition: background-color 0.2s;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}
.custom-swal-confirm:hover {
  background-color: #0f2853 !important;
}
.custom-swal-cancel {
  background-color: white !important;
  color: #15396f !important;
  border: 1px solid #15396f !important;
  border-radius: 9999px !important;
  padding: 0.6rem 2rem !important;
  font-weight: 600 !important;
  margin: 0 !important;
  transition: background-color 0.2s;
}
.custom-swal-cancel:hover {
  background-color: #f3f4f6 !important;
}
@media (max-width: 640px) {
  .custom-swal-popup .swal2-actions {
    flex-direction: column-reverse;
    width: 100%;
  }
  .custom-swal-confirm,
  .custom-swal-cancel {
    width: 100%;
    margin-bottom: 0.5rem !important;
  }
}
</style>