<script setup>
import { ref, computed, watch } from "vue";
import { router } from "@inertiajs/vue3";
import debounce from "lodash.debounce";
import {
    mdiInformation,
    mdiMagnify,
    mdiReceiptText,
    mdiCached,
    mdiClose,
} from "@mdi/js";
import LayoutMain from "@/Layouts/LayoutMain.vue";
import HeadLogo from "@/Components/HeadLogo.vue";
import NotificationBar from "@/Components/NotificationBar.vue";
import BaseIcon from "@/Components/BaseIcon.vue";
import Modal from "@/Components/Modal.vue";
import axios from "axios";
import { generateAcceptanceLetter } from "@/Pages/Article/Partials/Pdf/ConstansGeneral.js";
import { limitText } from "@/Hooks/useFormato"; // Importado del código de Calls

const props = defineProps({
    name: "Constancias",
    title: { type: String, required: true },
    routeName: { type: String, required: true }, // Agregado por si se necesita
    articles: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

// --- Estado y funciones para el Modal ---
const showModal = ref(false);
const selectedCertificateUrl = ref("");
const isGeneratingId = ref(null); 
const notification = ref({ 
    show: false,
    color: "danger",
    message: "",
});

const handleGenerateCertificate = async (article) => {
    if (isGeneratingId.value) return; 

    isGeneratingId.value = article.id;
    notification.value.show = false; 

    try {
        const response = await axios.get(article.letter_data_url);
        const articleData = response.data;

        if (!articleData || !articleData.signedText) {
             throw new Error("La respuesta del servidor no incluyó los datos necesarios o el sello.");
        }

        const pdfBlobUrl = await generateAcceptanceLetter(articleData);

        if (pdfBlobUrl) {
            selectedCertificateUrl.value = pdfBlobUrl;
            showModal.value = true;
        } else {
            throw new Error("El script 'generateAcceptanceLetter' no devolvió una URL.");
        }

    } catch (error) {
        console.error("Error al generar la constancia:", error);
        notification.value = {
            show: true,
            color: "danger",
            message: "Error al generar la constancia. " + (error.response?.data?.message || error.message),
        };
    } finally {
        isGeneratingId.value = null; 
    }
};

const closeModal = () => {
    showModal.value = false;
    if (selectedCertificateUrl.value.startsWith("blob:")) {
        URL.revokeObjectURL(selectedCertificateUrl.value);
    }
    selectedCertificateUrl.value = "";
};

// --- Búsqueda y Filtros ---
const searchQuery = ref(props.filters.search || "");

const statusMap = {
    3: "Aceptado con observaciones",
    4: "Aceptado",
};

const filteredArticles = computed(() => {
    return props.articles.data || [];
});

watch(
    searchQuery,
    debounce((value) => {
        router.get(
            route('constancias.index'), 
            { search: value },
            {
                preserveState: true,
                replace: true,
                preserveScroll: true,
            }
        );
    }, 300)
);

// --- Helper de Paginación (Copiado de Calls) ---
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
        <!-- BANNER SUPERIOR (Estilo Calls) -->
        <div class="relative bg-white border border-gray-200 rounded-xl overflow-hidden mb-5 shadow-sm flex items-center min-h-[85px] w-full">
            <div class="absolute inset-y-0 right-0 w-[50%] overflow-hidden pointer-events-none hidden md:block z-0">
                <img src="/img/azul.png" alt="TecNM" class="absolute right-6 top-1/2 -translate-y-1/2 h-20 w-auto opacity-30 grayscale object-contain" />
                <div class="absolute -top-10 -bottom-10 right-[25%] w-10 bg-[#15396F] -skew-x-12"></div>
                <div class="absolute -top-10 -bottom-10 right-[36%] w-2.5 bg-[#7cb0f7] -skew-x-12"></div>
            </div>
            <div class="relative z-10 px-6 py-4 flex items-center w-full md:w-3/4">
                <div class="w-11 h-11 rounded-full bg-[#15396F] flex items-center justify-center text-white shadow-sm flex-shrink-0">
                    <BaseIcon :path="mdiReceiptText" class="w-5 h-5" />
                </div>
                <div class="h-8 w-[2px] bg-[#15396F] mx-4 flex-shrink-0"></div>
                <div>
                    <h1 class="text-xl md:text-2xl font-bold text-[#15396F] tracking-wide">{{ title }}</h1>
                    <p class="text-xs md:text-sm text-gray-500 mt-0.5">Genera y descarga las constancias de los artículos aceptados.</p>
                </div>
            </div>
        </div>

        <!-- ALERTAS -->
        <div class="mb-4 space-y-2">
            <NotificationBar v-if="$page.props.flash?.success" color="success" outline="false">
                {{ $page.props.flash.success }}
            </NotificationBar>
            <NotificationBar v-if="$page.props.flash?.error" color="danger" outline="false">
                {{ $page.props.flash.error }}
            </NotificationBar>
            <NotificationBar v-if="notification.show" :color="notification.color" :icon="mdiInformation" :outline="false">
                {{ notification.message }}
                <template #right>
                    <button @click="notification.show = false">
                        <BaseIcon :path="mdiClose" class="w-6 h-6" />
                    </button>
                </template>
            </NotificationBar>
        </div>

        <!-- BARRA DE FILTROS (Estilo Calls) -->
        <div class="flex flex-col xl:flex-row justify-between items-start xl:items-center gap-4 mb-6">
            <div class="flex flex-col md:flex-row w-full xl:w-auto items-start md:items-center gap-3">
                <!-- Input de Búsqueda -->
                <div class="relative w-full sm:w-[300px] lg:w-[400px]">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                        <BaseIcon :path="mdiMagnify" class="w-5 h-5 text-gray-400" />
                    </div>
                    <input
                        type="search"
                        v-model="searchQuery"
                        class="bg-white border border-gray-300 text-gray-900 text-sm rounded-full focus:ring-[#15396F] focus:border-[#15396F] block w-full pl-11 p-2.5 shadow-sm"
                        placeholder="Buscar por título de artículo..."
                    />
                </div>
            </div>
        </div>

        <!-- TABLA (Estilo Calls) -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-4">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-500">
                    <thead class="text-xs text-white uppercase bg-[#15396F]">
                        <tr>
                            <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50 w-12"></th>
                            <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50">Título del Artículo</th>
                            <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50">Folio</th>
                            <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50">Autor(es)</th>
                            <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50">Estatus</th>
                            <th scope="col" class="px-4 py-4 font-semibold text-center border-l border-blue-800/50 w-40">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-if="filteredArticles.length > 0">
                            <tr v-for="article in filteredArticles" :key="article.id" class="bg-white border-b border-gray-100 hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-4 text-center text-[#15396F]">
                                    <svg class="w-5 h-5 mx-auto" fill="currentColor" viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg>
                                </td>
                                <td class="px-4 py-4 text-gray-800 font-medium border-l border-gray-100">{{ limitText(article.title, 45) }}</td>
                                <td class="px-4 py-4 text-gray-700 text-center whitespace-nowrap border-l border-gray-100">{{ article.article_folio }}</td>
                                <td class="px-4 py-4 text-gray-600 border-l border-gray-100">{{ limitText(article.author_name || 'No especificado', 40) }}</td>
                                <td class="px-4 py-4 text-center border-l border-gray-100">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-bold',
                                            article.status_id === 4 
                                                ? 'bg-emerald-100 text-emerald-600' 
                                                : 'bg-yellow-100 text-yellow-700',
                                        ]"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full" :class="article.status_id === 4 ? 'bg-emerald-500' : 'bg-yellow-500'"></span>
                                        {{ statusMap[article.status_id] }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 border-l border-gray-100">
                                    <div class="flex justify-center">
                                        <button
                                            type="button"
                                            @click="handleGenerateCertificate(article)"
                                            :disabled="isGeneratingId === article.id"
                                            class="inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-bold text-white bg-[#0d6efd] hover:bg-blue-700 rounded-lg shadow-sm transition-colors disabled:opacity-50"
                                        >
                                            <template v-if="isGeneratingId === article.id">
                                                <BaseIcon :path="mdiCached" class="w-4 h-4 animate-spin" />
                                                Generando...
                                            </template>
                                            <template v-else>
                                                <BaseIcon :path="mdiReceiptText" class="w-4 h-4" />
                                                Descargar
                                            </template>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr v-else>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">No se encontraron artículos con el estatus "Aceptado".</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- PAGINACIÓN PERSONALIZADA (Estilo Calls) -->
            <div v-if="articles && articles.links" class="relative pb-12">
                <div class="flex items-center justify-center gap-4 w-full mt-6 mb-6 px-4 md:px-8 relative z-10">
                    <div class="h-px bg-gray-200 flex-1"></div>
                    <svg class="w-7 h-7 text-[#15396F] bg-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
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
                <!-- Decoración SVG (Estilo Calls) -->
                <svg class="absolute bottom-0 left-0 w-48 h-16 pointer-events-none z-0" viewBox="0 0 100 50" preserveAspectRatio="none"><polygon points="0,50 100,50 0,10" fill="#807E82" /><polygon points="0,10 100,50 0,4" fill="#15396F" /></svg>
                <svg class="absolute bottom-0 right-0 w-48 h-16 pointer-events-none z-0" viewBox="0 0 100 50" preserveAspectRatio="none"><polygon points="100,50 0,50 100,10" fill="#807E82" /><polygon points="100,10 0,50 100,4" fill="#15396F" /></svg>
            </div>
        </div>

        <!-- MODAL PARA EL PDF -->
        <Modal
            :show="showModal"
            @close="closeModal"
            :closeable="true"
            :maxWidth="'7xl'"
        >
            <iframe
                v-if="selectedCertificateUrl" 
                :src="selectedCertificateUrl"
                class="w-full h-[700px] lg:h-[80vh]"
                frameborder="0"
            />
        </Modal>
    </LayoutMain>
</template>