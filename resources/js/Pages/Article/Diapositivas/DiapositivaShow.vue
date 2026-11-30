<script setup>
import LayoutMain from "@/Layouts/LayoutMain.vue";
import NotificationBar from "@/Components/NotificationBar.vue";
import { 
    mdiEye, 
    mdiClose, 
    mdiInformation, 
    mdiArrowLeft, 
    mdiUpload, 
    mdiDownload, 
    mdiVideo, 
    mdiFileDocumentOutline,
    mdiAccount,
    mdiPresentation,
    mdiCheckCircle
} from "@mdi/js";
import { computed } from "vue";
import { Link } from '@inertiajs/vue3';
import HeadLogo from "@/Components/HeadLogo.vue";
import BaseIcon from "@/Components/BaseIcon.vue";

const props = defineProps({
    name: 'Show',
    title: { type: String, required: true },
    routeName: { type: String, required: true },
    article: { type: Object, required: true },
    diapositiva: { type: Object, default: null }, // El modelo File
    diapositivaUrl: { type: String, default: null }, // La URL firmada
    canUpload: { type: Boolean, required: true },
});

// Helper para formatear el tipo de exposición
const expoTypeLabel = computed(() => {
    if (props.article.expo_type === 'presencial') return 'Presencial';
    if (props.article.expo_type === 'virtual') return 'Virtual';
    return 'No especificado';
});

// Helper para formatear el tamaño del archivo
const formattedSize = computed(() => {
    if (!props.diapositiva || !props.diapositiva.size) return 'N/A';
    const bytes = props.diapositiva.size;
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
});

// Helper para determinar el tipo de archivo y el icono
const fileType = computed(() => {
    if (!props.diapositiva) return { type: 'unknown', icon: mdiFileDocumentOutline };
    const mime = props.diapositiva.mime_type || '';
    if (mime === 'video/mp4') return { type: 'video', icon: mdiVideo };
    if (mime === 'application/pdf') return { type: 'pdf', icon: mdiFileDocumentOutline };
    if (mime.includes('powerpoint') || mime.includes('presentationml')) return { type: 'ppt', icon: mdiFileDocumentOutline };
    return { type: 'unknown', icon: mdiFileDocumentOutline };
});
</script>

<template>
    <HeadLogo :title="title" />
    <LayoutMain>
        <!-- Contenedor Principal (Mismo diseño) -->
        <div class="max-w-4xl mx-auto bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden mb-10 relative">
            
            <!-- ENCABEZADO AZUL -->
            <div class="bg-[#15396F] px-6 py-4 flex items-center justify-between text-white">
                <div class="flex items-center gap-3">
                    <div class="p-1.5 bg-white/10 rounded-lg">
                        <BaseIcon :path="mdiEye" class="w-6 h-6" />
                    </div>
                    <div>
                        <h1 class="text-lg font-bold">Ver Diapositivas</h1>
                        <p class="text-xs text-blue-200">{{ article.article_folio }} - {{ article.title }}</p>
                    </div>
                </div>
                <Link :href="route(`${routeName}index`)" class="text-white/70 hover:text-white transition-colors">
                    <BaseIcon :path="mdiClose" class="w-7 h-7" />
                </Link>
            </div>

            <!-- ALERTAS -->
            <div v-if="$page.props.flash?.success" class="px-6 pt-4">
                <NotificationBar color="success" :icon="mdiInformation" :outline="false">
                    {{ $page.props.flash.success }}
                </NotificationBar>
            </div>

            <!-- CUERPO DEL CONTENIDO -->
            <div class="pb-20">
                
                <!-- 1. INFORMACIÓN DEL ARTÍCULO Y POSTULANTE -->
                <div class="p-6 border-b border-gray-100">
                    <div class="flex items-center gap-3 mb-5 text-[#15396F]">
                        <BaseIcon :path="mdiAccount" class="w-6 h-6" />
                        <h2 class="text-lg font-bold">Información relacionada</h2>
                    </div>

                    <div class="space-y-4">
                        <!-- Tarjeta: Datos del Artículo -->
                        <div class="border border-gray-200 rounded-xl overflow-hidden bg-white shadow-sm">
                            <div class="bg-[#f8fafc] px-5 py-3 border-b border-gray-100 flex justify-between items-center">
                                <div class="flex items-center gap-2">
                                    <BaseIcon :path="mdiFileDocumentOutline" class="w-5 h-5 text-[#15396F]" />
                                    <h3 class="font-bold text-[#15396F]">Datos del artículo</h3>
                                </div>
                                <span class="bg-[#e6f0ff] text-[#15396F] text-xs font-bold px-3 py-1 rounded-full">Artículo</span>
                            </div>
                            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-y-5 gap-x-6">
                                <div>
                                    <p class="text-xs text-gray-500 font-medium mb-1">Folio</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ article.article_folio ?? 'N/A' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 font-medium mb-1">Tipo de artículo</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ article.article_type?.name ?? 'N/A' }}</p>
                                </div>
                                <div class="md:col-span-2">
                                    <p class="text-xs text-gray-500 font-medium mb-1">Título</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ article.title ?? 'N/A' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 font-medium mb-1">Editor asignado</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ article.editor?.name ?? 'N/A' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 font-medium mb-1">Estatus</p>
                                    <span v-if="article.article_status?.name" class="inline-block bg-emerald-100 text-emerald-700 text-xs font-bold px-3 py-1 rounded-md mt-1">
                                        {{ article.article_status.name }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Tarjeta: Datos del Postulante -->
                        <div class="border border-gray-200 rounded-xl overflow-hidden bg-white shadow-sm">
                            <div class="bg-[#f8fafc] px-5 py-3 border-b border-gray-100 flex justify-between items-center">
                                <div class="flex items-center gap-2">
                                    <BaseIcon :path="mdiAccount" class="w-5 h-5 text-[#15396F]" />
                                    <h3 class="font-bold text-[#15396F]">Datos del postulante</h3>
                                </div>
                            </div>
                            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-y-5 gap-x-6">
                                <div>
                                    <p class="text-xs text-gray-500 font-medium mb-1">Nombre completo</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ article.postulant?.name ?? 'N/A' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 font-medium mb-1">Correo electrónico</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ article.postulant?.email ?? 'N/A' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 font-medium mb-1">Institución</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ article.postulant?.institution?.name ?? 'N/A' }}</p>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-xs text-gray-500 font-medium mb-1">País</p>
                                        <p class="text-sm font-semibold text-gray-900">{{ article.postulant?.institution?.country?.name ?? 'N/A' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-gray-500 font-medium mb-1">Estado</p>
                                        <p class="text-sm font-semibold text-gray-900">{{ article.postulant?.institution?.state?.name ?? 'N/A' }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. DATOS DE LA DIAPOSITIVA -->
                <div class="p-6">
                    <div class="flex items-center gap-3 mb-5 text-[#15396F]">
                        <BaseIcon :path="mdiPresentation" class="w-6 h-6" />
                        <h2 class="text-lg font-bold">Archivo de la Diapositiva</h2>
                    </div>

                    <div v-if="diapositiva" class="space-y-6">
                        
                        <!-- Detalles del archivo en Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="border border-gray-200 rounded-xl p-4 bg-white shadow-sm">
                                <p class="text-xs text-gray-500 font-medium mb-1">Tipo de Exposición</p>
                                <p class="text-sm font-bold text-[#15396F] flex items-center gap-2">
                                    <BaseIcon :path="mdiCheckCircle" class="w-4 h-4 text-emerald-500" />
                                    {{ expoTypeLabel }}
                                </p>
                            </div>
                            <div class="border border-gray-200 rounded-xl p-4 bg-white shadow-sm">
                                <p class="text-xs text-gray-500 font-medium mb-1">Tamaño del archivo</p>
                                <p class="text-sm font-semibold text-gray-900">{{ formattedSize }}</p>
                            </div>
                            <div class="border border-gray-200 rounded-xl p-4 bg-white shadow-sm md:col-span-2">
                                <p class="text-xs text-gray-500 font-medium mb-1">Nombre del Archivo</p>
                                <p class="text-sm font-semibold text-gray-900 truncate">{{ diapositiva.original_name }}</p>
                                <p class="text-xs text-gray-400 mt-1">MIME: {{ diapositiva.mime_type }}</p>
                            </div>
                        </div>

                        <!-- Área de Previsualización -->
                        <div class="border border-gray-200 rounded-xl overflow-hidden shadow-sm">
                            <div class="bg-[#15396F] text-white px-4 py-2.5 flex items-center justify-between relative overflow-hidden">
                                <div class="flex items-center gap-2 font-semibold text-sm z-10">
                                    <BaseIcon :path="fileType.icon" class="w-4 h-4" />
                                    Previsualización
                                </div>
                                <div class="absolute right-0 top-0 bottom-0 w-32 opacity-20" style="background: repeating-linear-gradient(45deg, transparent, transparent 5px, #fff 5px, #fff 10px);"></div>
                            </div>
                            
                            <div class="p-6 bg-gray-50 flex justify-center">
                                <!-- Video MP4 -->
                                <div v-if="fileType.type === 'video' && diapositivaUrl" class="w-full flex flex-col items-center">
                                    <video controls class="w-full max-h-96 rounded-lg shadow-md bg-black">
                                        <source :src="diapositivaUrl" type="video/mp4">
                                        Tu navegador no soporta la reproducción de videos.
                                    </video>
                                </div>

                                <!-- PDF -->
                                <div v-else-if="fileType.type === 'pdf' && diapositivaUrl" class="w-full">
                                    <iframe :src="diapositivaUrl" class="w-full h-[500px] rounded-lg border border-gray-200 shadow-sm bg-white" frameborder="0"></iframe>
                                </div>
                                
                                <!-- Otros (PPT, etc) -->
                                <div v-else class="flex flex-col items-center justify-center text-center p-8 bg-white border-2 border-dashed border-gray-300 rounded-xl w-full max-w-lg">
                                    <BaseIcon :path="fileType.icon" class="w-20 h-20 text-gray-300 mb-4" />
                                    <h3 class="text-lg font-bold text-gray-700 mb-1">Previsualización no disponible</h3>
                                    <p class="text-sm text-gray-500 mb-5">Este tipo de archivo ({{ fileType.type }}) no se puede mostrar directamente en el navegador.</p>
                                    <a v-if="diapositivaUrl" :href="diapositivaUrl" target="_blank" class="inline-flex items-center gap-2 bg-[#15396F] hover:bg-[#0f2853] text-white px-5 py-2.5 rounded-lg text-sm font-semibold transition-colors shadow-sm">
                                        <BaseIcon :path="mdiDownload" class="w-4 h-4" />
                                        Descargar Archivo
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Estado Vacío -->
                    <div v-else class="text-center p-10 bg-gray-50 border-2 border-dashed border-gray-200 rounded-xl">
                        <BaseIcon :path="mdiFileDocumentOutline" class="w-16 h-16 text-gray-300 mx-auto mb-3" />
                        <p class="text-gray-500 font-medium">No se encontró un archivo de diapositiva para este artículo.</p>
                    </div>
                </div>
            </div>

            <!-- FOOTER PEGAJOSO -->
            <div class="absolute bottom-0 left-0 right-0 bg-white border-t border-gray-200 px-6 py-4 flex items-center justify-between">
                <div class="flex gap-3">
                    <Link
                        :href="route(`${routeName}index`)"
                        class="px-5 py-2 text-sm font-semibold text-gray-600 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors flex items-center gap-2"
                    >
                        <BaseIcon :path="mdiArrowLeft" class="w-4 h-4" />
                        Volver al Listado
                    </Link>
                </div>
                <div class="flex gap-3">
                    <a 
                        v-if="diapositivaUrl && fileType.type !== 'pdf'"
                        :href="diapositivaUrl" 
                        target="_blank"
                        class="px-5 py-2 text-sm font-semibold text-[#15396F] bg-blue-50 border border-blue-100 hover:bg-blue-100 rounded-lg transition-colors flex items-center gap-2"
                    >
                        <BaseIcon :path="mdiDownload" class="w-4 h-4" />
                        Descargar
                    </a>
                    <Link 
                        v-if="canUpload"
                        :href="route(`${routeName}create`, article.id)" 
                        class="px-5 py-2 text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-lg shadow-sm transition-colors flex items-center gap-2"
                    >
                        <BaseIcon :path="mdiUpload" class="w-4 h-4" />
                        Volver a Cargar
                    </Link>
                </div>
            </div>

        </div>
    </LayoutMain>
</template>