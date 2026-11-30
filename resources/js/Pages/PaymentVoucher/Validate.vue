<script setup>
import LayoutMain from "@/Layouts/LayoutMain.vue";
import NotificationBar from "@/Components/NotificationBar.vue";
import BaseIcon from "@/Components/BaseIcon.vue";
import FormField from "@/Components/FormField.vue";
import FormControl from "@/Components/FormControl.vue";
import { useForm } from "@inertiajs/vue3";
import { Link } from '@inertiajs/vue3';
import HeadLogo from "@/Components/HeadLogo.vue";
import { 
    mdiClose, 
    mdiInformation, 
    mdiReceiptTextSend, 
    mdiAccount,
    mdiFileDocumentOutline,
    mdiWallet,
    mdiReceipt,
    mdiContentSave,
    mdiArrowLeft
} from "@mdi/js";

const props = defineProps({
    name: 'Validate',
    title: { type: String, required: true },
    routeName: { type: String, required: true },
    paymentVoucher: { type: Object, required: true },
    filePath: { type: [String, null], required: true },
    constanciaPath: { type: [String, null], required: false },
    paymentVoucherStatuses: { type: Object, required: true },
});

const form = useForm({
    comments: props.paymentVoucher.comments,
    payment_voucher_status_id: props.paymentVoucher.payment_voucher_status_id,
});

const saveForm = () => {
    form.put(route(`${props.routeName}handleValidate`, props.paymentVoucher.id));
};
</script>

<template>
    <HeadLogo :title="title" />
    <LayoutMain>
        <!-- Contenedor Principal -->
        <div class="max-w-4xl mx-auto bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden mb-10 relative">
            
            <!-- ENCABEZADO AZUL -->
            <div class="bg-[#15396F] px-6 py-4 flex items-center justify-between text-white">
                <div class="flex items-center gap-3">
                    <div class="p-1.5 bg-white/10 rounded-lg">
                        <BaseIcon :path="mdiReceiptTextSend" class="w-6 h-6" />
                    </div>
                    <div>
                        <h1 class="text-lg font-bold">{{ title }}</h1>
                        <p class="text-xs text-blue-200">Validación de comprobante de pago</p>
                    </div>
                </div>
                <Link :href="route(`${routeName}index`)" class="text-white/70 hover:text-white transition-colors">
                    <BaseIcon :path="mdiClose" class="w-7 h-7" />
                </Link>
            </div>

            <!-- ALERTAS -->
            <div v-if="$page.props.flash?.success || $page.props.flash?.error" class="px-6 pt-4 space-y-2">
                <NotificationBar v-if="$page.props.flash?.success" color="success" :outline="false">
                    {{ $page.props.flash.success }}
                </NotificationBar>
                <NotificationBar v-if="$page.props.flash?.error" color="danger" :outline="false">
                    {{ $page.props.flash.error }}
                </NotificationBar>
            </div>

            <!-- CUERPO DEL FORMULARIO -->
            <div class="pb-20">
                
                <!-- 1. DATOS DEL PAGO -->
                <div class="p-6 border-b border-gray-100">
                    <div class="flex items-center gap-3 mb-5 text-[#15396F]">
                        <BaseIcon :path="mdiWallet" class="w-6 h-6" />
                        <h2 class="text-lg font-bold">Datos del pago</h2>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-gray-200 rounded-xl p-4 bg-white shadow-sm">
                            <p class="text-xs text-gray-500 font-medium mb-1">Referencia</p>
                            <p class="text-sm font-semibold text-gray-900">{{ paymentVoucher.reference }}</p>
                        </div>
                        <div class="border border-gray-200 rounded-xl p-4 bg-white shadow-sm">
                            <p class="text-xs text-gray-500 font-medium mb-1">Monto</p>
                            <p class="text-sm font-semibold text-gray-900">${{ paymentVoucher.amount }}</p>
                        </div>
                    </div>
                </div>

                <!-- 2. ARCHIVO DEL COMPROBANTE -->
                <div class="p-6 border-b border-gray-100">
                    <div class="flex items-center gap-3 mb-5 text-[#15396F]">
                        <BaseIcon :path="mdiFileDocumentOutline" class="w-6 h-6" />
                        <h2 class="text-lg font-bold">Archivo del comprobante</h2>
                    </div>

                    <div class="border border-gray-200 rounded-xl overflow-hidden shadow-sm">
                        <div class="bg-[#15396F] text-white px-4 py-2.5 flex items-center justify-between relative overflow-hidden">
                            <div class="flex items-center gap-2 font-semibold text-sm z-10">
                                <BaseIcon :path="mdiFileDocumentOutline" class="w-4 h-4" />
                                Comprobante subido
                            </div>
                            <div class="absolute right-0 top-0 bottom-0 w-32 opacity-20" style="background: repeating-linear-gradient(45deg, transparent, transparent 5px, #fff 5px, #fff 10px);"></div>
                        </div>
                        
                        <div class="p-6 bg-gray-50 flex flex-col items-center justify-center">
                            <template v-if="paymentVoucher.file">
                                <div class="text-center mb-4">
                                    <p class="text-sm font-bold text-gray-800">{{ paymentVoucher.file.name }}</p>
                                    <p class="text-xs text-gray-500">{{ (paymentVoucher.file.size / 1000).toFixed(2) }} KB</p>
                                </div>
                                <div class="w-full flex justify-center">
                                    <template v-if="filePath">
                                        <iframe v-if="paymentVoucher.file.mime_type === 'application/pdf'"
                                            class="w-full h-[500px] border border-gray-300 rounded-lg shadow-md bg-white" :src="filePath" />
                                        <img v-else :src="filePath"
                                            class="max-w-full max-h-96 rounded-lg shadow-md object-contain bg-white"
                                            alt="Vista previa de imagen" />
                                    </template>
                                </div>
                            </template>
                            <div v-else class="text-center p-8 bg-white border-2 border-dashed border-gray-300 rounded-xl w-full">
                                <BaseIcon :path="mdiFileDocumentOutline" class="w-16 h-16 text-gray-300 mx-auto mb-3" />
                                <p class="text-gray-500 font-medium">No se ha subido ningún archivo.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. DATOS DE FACTURACIÓN (Condicional) -->
                <div v-if="paymentVoucher.requires_invoice" class="p-6 border-b border-gray-100">
                    <div class="flex items-center gap-3 mb-5 text-[#15396F]">
                        <BaseIcon :path="mdiReceipt" class="w-6 h-6" />
                        <h2 class="text-lg font-bold">Datos de facturación</h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-gray-200 rounded-xl p-4 bg-white shadow-sm md:col-span-2">
                            <p class="text-xs text-gray-500 font-medium mb-1">RFC</p>
                            <p class="text-sm font-semibold text-gray-900">{{ paymentVoucher.rfc }}</p>
                        </div>
                        <div class="border border-gray-200 rounded-xl p-4 bg-white shadow-sm md:col-span-2">
                            <p class="text-xs text-gray-500 font-medium mb-1">Dirección Fiscal</p>
                            <p class="text-sm font-semibold text-gray-900">{{ paymentVoucher.direccion_fiscal }}</p>
                        </div>
                        <div class="border border-gray-200 rounded-xl p-4 bg-white shadow-sm">
                            <p class="text-xs text-gray-500 font-medium mb-1">Régimen Fiscal</p>
                            <p class="text-sm font-semibold text-gray-900">{{ paymentVoucher.regimen_fiscal }}</p>
                        </div>
                        <div class="border border-gray-200 rounded-xl p-4 bg-white shadow-sm">
                            <p class="text-xs text-gray-500 font-medium mb-1">Uso de CFDI</p>
                            <p class="text-sm font-semibold text-gray-900">{{ paymentVoucher.uso_cfdi }}</p>
                        </div>
                    </div>

                    <!-- Constancia Fiscal -->
                    <div class="mt-4 border border-gray-200 rounded-xl p-4 bg-white shadow-sm">
                        <p class="text-xs text-gray-500 font-medium mb-3">Constancia de Situación Fiscal</p>
                        <div v-if="paymentVoucher.constancia" class="flex flex-col items-center">
                            <div class="text-center mb-3">
                                <p class="text-sm font-bold text-gray-800">{{ paymentVoucher.constancia.name }}</p>
                                <p class="text-xs text-gray-500">{{ (paymentVoucher.constancia.size / 1000).toFixed(2) }} KB</p>
                            </div>
                            <template v-if="constanciaPath">
                                <iframe v-if="paymentVoucher.constancia.mime_type === 'application/pdf'"
                                    class="w-full h-64 border border-gray-300 rounded-lg shadow-sm" :src="constanciaPath" />
                                <img v-else :src="constanciaPath"
                                    class="max-w-full max-h-64 rounded-lg shadow-sm object-contain"
                                    alt="Vista previa de constancia" />
                            </template>
                        </div>
                        <div v-else class="text-center py-4 bg-gray-50 rounded-lg border border-dashed border-gray-200">
                            <p class="text-sm text-gray-500">No se adjuntó constancia fiscal.</p>
                        </div>
                    </div>
                </div>

                <!-- 4. INFORMACIÓN RELACIONADA -->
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
                                <div class="md:col-span-2">
                                    <p class="text-xs text-gray-500 font-medium mb-1">Título</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ paymentVoucher.article?.title ?? 'N/A' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 font-medium mb-1">Tipo</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ paymentVoucher.article?.type ?? 'N/A' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 font-medium mb-1">Editor asignado</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ paymentVoucher.article?.editor?.name ?? 'N/A' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 font-medium mb-1">Estatus del artículo</p>
                                    <span v-if="paymentVoucher.article?.article_status?.name" class="inline-block bg-emerald-100 text-emerald-700 text-xs font-bold px-3 py-1 rounded-md mt-1">
                                        {{ paymentVoucher.article.article_status.name }}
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
                                    <p class="text-sm font-semibold text-gray-900">{{ paymentVoucher.article?.postulant?.name ?? 'N/A' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 font-medium mb-1">Correo electrónico</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ paymentVoucher.article?.postulant?.email ?? 'N/A' }}</p>
                                </div>
                                <div class="md:col-span-2">
                                    <p class="text-xs text-gray-500 font-medium mb-1">Institución</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ paymentVoucher.article?.postulant?.institution?.name ?? 'N/A' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 font-medium mb-1">País</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ paymentVoucher.article?.postulant?.institution?.country?.name ?? 'N/A' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 font-medium mb-1">Estado</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ paymentVoucher.article?.postulant?.institution?.state?.name ?? 'N/A' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 5. VALIDACIÓN DEL COMPROBANTE (Antiguo Tab 1) -->
                <div class="p-6">
                    <div class="flex items-center gap-3 mb-5 text-[#15396F]">
                        <BaseIcon :path="mdiContentSave" class="w-6 h-6" />
                        <h2 class="text-lg font-bold">Validar comprobante</h2>
                    </div>

                    <div class="bg-[#f8fafc] border border-gray-200 rounded-xl p-5 space-y-5">
                        <FormField label="Estatus del comprobante:" required :error="form.errors.payment_voucher_status_id">
                            <FormControl v-model="form.payment_voucher_status_id" :options="paymentVoucherStatuses" class="bg-white" />
                        </FormField>
                        
                        <FormField label="Comentarios:" :error="form.errors.comments">
                            <FormControl v-model="form.comments" placeholder="Sin comentarios..." type="textarea" height="h-24" class="bg-white" />
                        </FormField>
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
                        Cancelar
                    </Link>
                </div>
                <div class="flex gap-3">
                    <button
                        type="button"
                        @click="saveForm"
                        :disabled="form.processing || props.paymentVoucher.payment_voucher_status_id === 3"
                        class="px-5 py-2 text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-lg shadow-sm disabled:opacity-50 transition-colors flex items-center gap-2"
                    >
                        <BaseIcon :path="mdiContentSave" class="w-4 h-4" />
                        Guardar Validación
                    </button>
                </div>
            </div>

        </div>
    </LayoutMain>
</template>