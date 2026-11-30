<script setup>
import { ref, computed, watch } from "vue";
import { router, Link, usePage } from "@inertiajs/vue3"; 
import LayoutMain from "@/Layouts/LayoutMain.vue";
import debounce from "lodash.debounce";
import {
    mdiMagnify,
    mdiPlus,
    mdiUpload, 
    mdiEye,
    mdiPencil,
    mdiDelete,
    mdiFilterVariant,
    mdiTrashCanOutline
} from "@mdi/js";
import HeadLogo from "@/Components/HeadLogo.vue";
import NotificationBar from "@/Components/NotificationBar.vue";
import BaseIcon from "@/Components/BaseIcon.vue";

const props = defineProps({
    name: { type: String, default: "Diapositivas" },
    title: { type: String, required: true },
    articles: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    canUpload: { type: Boolean, default: false }, // Se mantiene por compatibilidad, pero usamos la nueva lógica
});

const page = usePage();

// --- VALIDACIÓN PARA EL BOTÓN SUPERIOR ---
// Solo SuperAdmin y Admin pueden ver el botón general de "Agregar Diapositiva"
const canCreateGeneral = computed(() => {
    const user = page.props.auth?.user;
    if (!user || !user.roles) return false;
    
    return user.roles.some(role => 
        ['SuperAdmin', 'Admin'].includes(role.name)
    );
});

const searchQuery = ref(props.filters.search || "");

const statusMap = {
    4: "Aceptado",
};

const filteredArticles = computed(() => {
    return props.articles.data || [];
});

watch(
    searchQuery,
    debounce((value) => {
        router.get(
            "/diapositivas", 
            { search: value },
            {
                preserveState: true,
                replace: true,
                preserveScroll: true,
            }
        );
    }, 300)
);

// Función para limpiar el buscador
const cleanFilters = () => {
    searchQuery.value = "";
};

// Función para generar la paginación con iconos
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
    <HeadLogo :title="title" />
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
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M19 4h-1V2h-2v2H8V2H6v2H5c-1.11 0-1.99.9-1.99 2L3 20c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H5V10h14v10zm0-12H5V6h14v2z" />
                    </svg>
                </div>
                <div class="h-8 w-[2px] bg-[#15396F] mx-4 flex-shrink-0"></div>
                <div>
                    <h1 class="text-xl md:text-2xl font-bold text-[#15396F] tracking-wide">{{ title }}</h1>
                    <p class="text-xs md:text-sm text-gray-500 mt-0.5">Consulta y administra las diapositivas del sistema</p>
                </div>
            </div>
        </div>

        <!-- Alertas -->
        <div class="mb-4 space-y-2">
            <NotificationBar v-if="$page.props.flash.success" color="success" :outline="false">
                {{ $page.props.flash.success }}
            </NotificationBar>
            <NotificationBar v-if="$page.props.flash.error" color="danger" :outline="false">
                {{ $page.props.flash.error }}
            </NotificationBar>
        </div>

        <!-- Barra de Búsqueda y Botones -->
        <div class="flex flex-col xl:flex-row justify-between items-start xl:items-center gap-4 mb-6">
            <form @submit.prevent class="flex w-full xl:w-auto items-center gap-2">
                <div class="relative w-full sm:w-[350px]">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                        <BaseIcon :path="mdiMagnify" class="w-5 h-5 text-gray-400" />
                    </div>
                    <input
                        type="search"
                        v-model="searchQuery"
                        class="bg-white border border-gray-300 text-gray-900 text-sm rounded-full focus:ring-[#15396F] focus:border-[#15396F] block w-full pl-11 p-2.5 shadow-sm"
                        placeholder="Buscar artículo..."
                    />
                </div>
                <button type="button" class="p-2.5 text-gray-500 bg-gray-50 hover:bg-gray-100 rounded-full border border-gray-300 shadow-sm transition-colors" title="Filtrar">
                    <BaseIcon :path="mdiFilterVariant" class="w-5 h-5" />
                </button>
                <button @click="cleanFilters" type="button" class="p-2.5 text-gray-500 bg-gray-50 hover:bg-gray-100 rounded-full border border-gray-300 shadow-sm transition-colors" title="Limpiar">
                    <BaseIcon :path="mdiTrashCanOutline" class="w-5 h-5" />
                </button>
            </form>

            <!-- Botón Agregar General (Solo SuperAdmin y Admin) -->
            <div class="flex flex-row flex-wrap gap-3 w-full xl:w-auto mt-4 xl:mt-0 justify-start xl:justify-end">
                <Link
                    v-if="canCreateGeneral"
                    href="/diapositivas/create-general"
                    class="flex items-center justify-center gap-2 px-5 py-2.5 text-sm font-bold text-white bg-[#15396F] hover:bg-[#0f2853] rounded-full transition-colors shadow-sm cursor-pointer"
                >
                    <BaseIcon :path="mdiPlus" class="w-4 h-4 pointer-events-none" />
                    Agregar Diapositiva
                </Link>
            </div>
        </div>

        <!-- Tabla de Datos -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-4">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-500">
                    <thead class="text-xs text-white uppercase bg-[#15396F]">
                        <tr>
                            <th scope="col" class="px-4 py-4 w-12 text-center"></th>
                            <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50">
                                Título del Artículo
                            </th>
                            <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50">
                                Folio
                            </th>
                            <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50">
                                Autor(es)
                            </th>
                            <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50">
                                Estatus
                            </th>
                            <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50 w-32">
                                Acciones
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="filteredArticles.length === 0">
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                No se encontraron artículos aceptados.
                            </td>
                        </tr>

                        <tr
                            v-for="article in filteredArticles"
                            :key="article.id"
                            class="bg-white border-b border-gray-100 hover:bg-gray-50 transition-colors"
                        >
                            <td class="px-4 py-4 text-center text-[#15396F]">
                                <svg class="w-5 h-5 mx-auto" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M21 4H7V2H5v20h2v-8h14l-2-5 2-5zm-3.86 5.74l1.14 2.76H7V6h11.4l-1.26 3.74z" />
                                </svg>
                            </td>
                            <td class="px-4 py-4 text-gray-800 font-medium border-l border-gray-100">
                                {{ article.title }}
                            </td>
                            <td class="px-4 py-4 text-gray-700 text-center border-l border-gray-100">
                                {{ article.article_folio }}
                            </td>
                            <td class="px-4 py-4 text-gray-600 border-l border-gray-100">
                                {{ article.author_name || "No especificado" }}
                            </td>
                            <td class="px-4 py-4 text-center border-l border-gray-100">
                                <span class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-bold" 
                                      :class="article.status_id === 4 ? 'bg-emerald-100 text-emerald-600' : 'bg-amber-100 text-amber-600'">
                                    <span class="w-1.5 h-1.5 rounded-full" 
                                          :class="article.status_id === 4 ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                                    {{ statusMap[article.status_id] }}
                                </span>
                            </td>

                            <td class="px-4 py-4 border-l border-gray-100">
                                <div class="flex justify-center gap-2">
                                    <!-- Botón Cargar/Re-cargar (Usa la validación por artículo del backend) -->
                                    <Link
                                        v-if="article.can_manage"
                                        :href="`/diapositivas/${article.id}/create`"
                                        class="bg-blue-600 hover:bg-blue-700 text-white p-2 rounded-lg shadow-sm transition-colors"
                                        :title="article.has_diapositiva ? 'Re-cargar' : 'Cargar'"
                                    >
                                        <BaseIcon :path="mdiUpload" class="w-4 h-4" />
                                    </Link>

                                    <!-- Botón Ver (Solo si ya tiene diapositiva) -->
                                    <Link
                                        v-if="article.has_diapositiva"
                                        :href="`/diapositivas/${article.id}`"
                                        class="bg-[#0d6efd] hover:bg-blue-700 text-white p-2 rounded-lg shadow-sm transition-colors"
                                        title="Ver"
                                    >
                                        <BaseIcon :path="mdiEye" class="w-4 h-4" />
                                    </Link>

                                    <!-- Botón Eliminar -->
                                    <button
                                        v-if="article.can_manage"
                                        class="bg-red-600 hover:bg-red-700 text-white p-2 rounded-lg shadow-sm transition-colors"
                                        title="Eliminar"
                                    >
                                        <BaseIcon :path="mdiDelete" class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Paginación (Diseño Personalizado) -->
            <div v-if="articles && articles.links" class="relative pb-12">
                <div class="flex items-center justify-center gap-4 w-full mt-6 mb-6 px-4 md:px-8 relative z-10">
                    <div class="h-px bg-gray-200 flex-1"></div>
                    <svg class="w-7 h-7 text-[#15396F] bg-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                    <div class="h-px bg-gray-200 flex-1"></div>
                </div>

                <div class="flex flex-col lg:flex-row justify-between items-center gap-6 px-4 md:px-8 mb-4 relative z-10">
                    <div class="flex items-center gap-3 bg-[#f4f7f9] border border-gray-200 px-4 py-2.5 rounded-xl shadow-sm w-full lg:w-auto flex-shrink-0">
                        <div class="w-7 h-7 rounded-full bg-[#15396F] flex items-center justify-center flex-shrink-0 shadow-sm">
                            <span class="text-white text-sm font-serif font-bold italic">i</span>
                        </div>
                        <div class="text-[13px] text-gray-500 leading-tight">
                            Mostrando registros del <span class="font-bold text-[#15396F]">{{ articles.from || 0 }}</span> al <span class="font-bold text-[#15396F]">{{ articles.to || 0 }}</span><br />
                            de un total de <span class="font-bold text-[#15396F]">{{ articles.total || 0 }}</span> registros
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-center lg:justify-end gap-2 w-full lg:max-w-[500px]">
                        <template v-for="(link, k) in articles.links" :key="k">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="w-10 h-10 flex items-center justify-center rounded-md border text-sm font-semibold transition-all duration-200 shadow-sm"
                                :class="link.active ? 'bg-[#15396F] text-white border-[#15396F]' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50 hover:border-gray-400'"
                            >
                                <span v-html="getPaginatorLabel(link.label)"></span>
                            </Link>
                            <span v-else class="w-10 h-10 flex items-center justify-center rounded-md border border-gray-300 bg-white text-gray-400 text-sm font-semibold cursor-not-allowed shadow-sm" v-html="getPaginatorLabel(link.label)"></span>
                        </template>
                    </div>
                </div>

                <!-- Decoraciones Grises Oficiales -->
                <svg class="absolute bottom-0 left-0 w-48 h-16 pointer-events-none z-0" viewBox="0 0 100 50" preserveAspectRatio="none">
                    <polygon points="0,50 100,50 0,10" fill="#807E82" />
                    <polygon points="0,10 100,50 0,4" fill="#15396F" />
                </svg>
                <svg class="absolute bottom-0 right-0 w-48 h-16 pointer-events-none z-0" viewBox="0 0 100 50" preserveAspectRatio="none">
                    <polygon points="100,50 0,50 100,10" fill="#807E82" />
                    <polygon points="100,10 0,50 100,4" fill="#15396F" />
                </svg>
            </div>
        </div>
    </LayoutMain>
</template>