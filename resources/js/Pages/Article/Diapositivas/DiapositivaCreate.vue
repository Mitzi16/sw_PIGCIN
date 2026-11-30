<script setup>
import LayoutMain from "@/Layouts/LayoutMain.vue";
import HeadLogo from "@/Components/HeadLogo.vue";
import NotificationBar from "@/Components/NotificationBar.vue";
import { 
    mdiContentSave, 
    mdiClose, 
    mdiInformation,
    mdiReceiptTextSend, 
    mdiDownload,
    mdiFileDocumentOutline,
    mdiCloudUploadOutline,
    mdiAccount,
    mdiPresentation
} from "@mdi/js";
import BaseIcon from "@/Components/BaseIcon.vue";
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    name: { type: String, default: 'Create' },
    title: { type: String, required: true },
    routeName: { type: String, required: true },
    article: { type: Object, required: true },
});

const form = useForm({
    article_id: props.article.id,
    expo_type: props.article.expo_type || 'presencial',
    diapositiva: null,
});

const saveForm = () => {
    form.post(route(`${props.routeName}store`));
};

const handleDiapositivaInput = (event) => {
    form.diapositiva = event.target.files[0];
};
</script>

<template>
    <HeadLogo :title="title" />
    <LayoutMain>
        <!-- Contenedor Principal (Mismo diseño que Pagos) -->
        <div class="max-w-4xl mx-auto bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden mb-10 relative">
            
            <!-- ENCABEZADO AZUL -->
            <div class="bg-[#15396F] px-6 py-4 flex items-center justify-between text-white">
                <div class="flex items-center gap-3">
                    <div class="p-1.5 bg-white/10 rounded-lg">
                        <BaseIcon :path="mdiPresentation" class="w-6 h-6" />
                    </div>
                    <div>
                        <h1 class="text-lg font-bold">Datos y Archivos de la Diapositiva</h1>
                        <p class="text-xs text-blue-200">Captura de información para la exposición</p>
                    </div>
                </div>
                <Link :href="route(`${routeName}index`)" class="text-white/70 hover:text-white transition-colors">
                    <BaseIcon :path="mdiClose" class="w-7 h-7" />
                </Link>
            </div>

            <form @submit.prevent="saveForm" class="pb-20">
                <!-- ALERTAS -->
                <div v-if="$page.props.flash?.success || $page.props.flash?.error" class="px-6 pt-4 space-y-2">
                    <NotificationBar v-if="$page.props.flash?.success" color="success" :outline="false">
                        {{ $page.props.flash.success }}
                    </NotificationBar>
                    <NotificationBar v-if="$page.props.flash?.error" color="danger" :outline="false">
                        {{ $page.props.flash.error }}
                    </NotificationBar>
                </div>

                <!-- 1. INFORMACIÓN RELACIONADA -->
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
                                    <p class="text-xs text-gray-500 font-medium mb-1">Postulante</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ article.postulant?.name ?? 'N/A' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 font-medium mb-1">Estatus</p>
                                    <span v-if="article.article_status?.name" class="inline-block bg-emerald-100 text-emerald-700 text-xs font-bold px-3 py-1 rounded-md mt-1">
                                        {{ article.article_status.name }}
                                    </span>
                                    <span v-else class="text-sm font-semibold text-gray-900">N/A</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. DATOS DE LA DIAPOSITIVA -->
                <div class="p-6 border-b border-gray-100">
                    <div class="flex items-center gap-2 mb-4 text-[#15396F]">
                        <BaseIcon :path="mdiPresentation" class="w-5 h-5" />
                        <h2 class="text-base font-bold">Datos de la presentación</h2>
                    </div>

                    <!-- Declaración de autoría -->
                    <div class="bg-[#f8fafc] border border-gray-200 rounded-xl p-4 mb-5">
                        <p class="text-sm text-gray-600 leading-relaxed text-justify">
                            <span class="font-bold text-[#15396F] block mb-1">Declaración de autoría:</span>
                            Los autores del presente artículo autorizan al TecNM/CENIDET a publicar la contribución en la Memoria electrónica del CITCA. Declaran que el trabajo es original y se hacen responsables de su contenido.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Tipo de Exposición -->
                        <div>
                            <label class="block text-sm font-bold text-gray-800 mb-2">
                                <span class="text-red-500">*</span> Tipo de Exposición:
                            </label>
                            <select v-model="form.expo_type" class="w-full bg-gray-50 border border-gray-300 text-gray-700 text-sm rounded-lg focus:ring-[#15396F] focus:border-[#15396F] block p-2.5">
                                <option value="presencial">Presencial</option>
                                <option value="virtual">Virtual</option>
                            </select>
                            <p v-if="form.errors.expo_type" class="text-red-500 text-xs mt-1">{{ form.errors.expo_type }}</p>
                            <p class="text-xs text-gray-500 mt-1">Selecciona cómo realizarás tu exposición.</p>
                        </div>

                        <!-- Descargar Plantilla -->
                        <div>
                            <label class="block text-sm font-bold text-gray-800 mb-2">
                                Formato de apoyo:
                            </label>
                            <a href="/templates/PLANTILLA 5TO CITCA.pptx" target="_blank" download class="inline-flex items-center gap-2 bg-blue-50 border border-blue-100 text-[#15396F] hover:bg-blue-100 px-4 py-2.5 rounded-lg text-sm font-semibold transition-colors shadow-sm w-full justify-center">
                                <BaseIcon :path="mdiDownload" class="w-4 h-4" />
                                Descargar Plantilla (.pptx)
                            </a>
                            <p class="text-xs text-gray-500 mt-1">Si no tienes el formato, descárgalo aquí.</p>
                        </div>
                    </div>
                </div>

                <!-- 3. ARCHIVOS DE LA DIAPOSITIVA -->
                <div class="p-6 border-b border-gray-100">
                    <div class="flex items-center gap-2 mb-4 text-[#15396F]">
                        <BaseIcon :path="mdiCloudUploadOutline" class="w-5 h-5" />
                        <h2 class="text-base font-bold">Archivo de la Diapositiva</h2>
                    </div>

                    <div class="border border-gray-200 rounded-xl overflow-hidden shadow-sm">
                        <div class="bg-[#15396F] text-white px-4 py-2.5 flex items-center justify-between relative overflow-hidden">
                            <div class="flex items-center gap-2 font-semibold text-sm z-10">
                                <BaseIcon :path="mdiFileDocumentOutline" class="w-4 h-4" />
                                Archivo (PDF, PPT, MP4) <span class="text-red-400">*</span>
                            </div>
                            <div class="absolute right-0 top-0 bottom-0 w-32 opacity-20" style="background: repeating-linear-gradient(45deg, transparent, transparent 5px, #fff 5px, #fff 10px);"></div>
                        </div>
                        
                        <div class="p-6 bg-white">
                            <div class="border-2 border-dashed border-blue-200 bg-[#f0f7ff] rounded-xl p-8 flex flex-col items-center justify-center text-center hover:bg-blue-50 transition-colors relative cursor-pointer">
                                <input 
                                    type="file" 
                                    @input="handleDiapositivaInput" 
                                    accept=".pdf, .ppt, .pptx, .mp4, video/mp4, application/pdf, application/vnd.ms-powerpoint, application/vnd.openxmlformats-officedocument.presentationml.presentation"
                                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                                />
                                <div class="w-12 h-12 bg-white rounded-full flex items-center justify-center shadow-sm mb-3">
                                    <BaseIcon :path="mdiCloudUploadOutline" class="w-6 h-6 text-[#15396F]" />
                                </div>
                                <p class="text-sm font-bold text-[#15396F] mb-1">Haz clic o arrastra un archivo aquí</p>
                                <p class="text-xs text-gray-500">PDF, PPT, PPTX o MP4 (Max. 50MB)</p>
                                
                                <div v-if="form.diapositiva" class="mt-4 p-3 bg-white rounded-lg border border-blue-100 shadow-sm w-full max-w-sm">
                                    <p class="text-sm font-semibold text-gray-800 truncate">{{ form.diapositiva.name }}</p>
                                    <p class="text-xs text-gray-500">{{ (form.diapositiva.size / 1000).toFixed(2) }} KB</p>
                                </div>
                            </div>
                            <p v-if="form.errors.diapositiva" class="text-red-500 text-xs mt-2">{{ form.errors.diapositiva }}</p>
                        </div>
                    </div>
                </div>
            </form>

            <!-- FOOTER PEGAJOSO (Mismo diseño que Pagos) -->
            <div class="absolute bottom-0 left-0 right-0 bg-white border-t border-gray-200 px-6 py-4 flex items-center justify-between">
                <div class="flex gap-2">
                    <Link
                        :href="route(`${routeName}index`)"
                        class="px-4 py-2 text-sm font-semibold text-gray-600 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
                    >
                        Cancelar
                    </Link>
                    <button
                        @click="saveForm"
                        type="submit"
                        :disabled="form.processing"
                        class="px-5 py-2 text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-lg shadow-sm disabled:opacity-50 transition-colors"
                    >
                        Guardar y enviar
                    </button>
                </div>
            </div>
        </div>
    </LayoutMain>
</template>