<script setup>
import CardBox from "@/Components/CardBox.vue";
import LayoutMain from "@/Layouts/LayoutMain.vue";
import {
  mdiInformation,
  mdiReceiptTextSend,
  mdiClose,
  mdiContentSave,
  mdiFileDocumentOutline,
  mdiCheckCircle,
  mdiAccount,
  mdiBookOpenPageVariant,
  mdiWallet,
  mdiPaperclip,
  mdiFormatListBulleted,
  mdiReceipt,
} from "@mdi/js";
import BaseButton from "@/Components/BaseButton.vue";
import FormField from "@/Components/FormField.vue";
import FormControl from "@/Components/FormControl.vue";
import { ref, computed } from "vue";
import { Link, useForm, Head } from "@inertiajs/vue3";
import NotificationBar from "@/Components/NotificationBar.vue";
import LabelControl from "@/Components/LabelControl.vue";

const props = defineProps({
  name: "Create",
  title: { type: String, required: true },
  routeName: { type: String, required: true },
  article: { type: Object, required: true },
});

// Agregamos el estado para mostrar los campos de facturación según el radio button
const showFactura = ref(false);

const form = useForm({
  article_id: props.article.id,
  reference: null,
  amount: null,
  payment_voucher_status_id: null,
  user_id: null,
  file: null,
  editable_file: null,
  references: null,
  requires_invoice: "no",
  constancia: null,
  rfc: null,
  direccion_fiscal: null,
  regimen_fiscal: null,
  uso_cfdi: null,
});

const handleFileInput = (event) => (form.file = event.target.files[0]);
const handleConstanciaInput = (event) =>
  (form.constancia = event.target.files[0]);
const handleEditableFileInput = (event) =>
  (form.editable_file = event.target.files[0]);

const getFileUrl = computed(() =>
  form.file ? URL.createObjectURL(form.file) : null
);
const getConstanciaUrl = computed(() =>
  form.constancia ? URL.createObjectURL(form.constancia) : null
);
const getEditableFileUrl = computed(() =>
  form.editable_file ? URL.createObjectURL(form.editable_file) : null
);

const saveForm = () => {
  form.post(route(`${props.routeName}store`));
};
</script>

<template>
  <Head :title="title" />
  <LayoutMain>
    <!-- ENCABEZADO AZUL (Tipo Modal) -->
    <div
      class="max-w-4xl mx-auto bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden mb-10 relative"
    >
      <div
        class="bg-[#15396F] px-6 py-4 flex items-center justify-between text-white"
      >
        <div class="flex items-center gap-3">
          <div class="p-1.5 bg-white/10 rounded-lg">
            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
              <path :d="mdiReceiptTextSend" />
            </svg>
          </div>
          <div>
            <h1 class="text-lg font-bold">Registro de comprobante de pago</h1>
            <p class="text-xs text-blue-200">
              Captura de información y documentación del pago
            </p>
          </div>
        </div>
        <Link
          :href="route(`${routeName}index`)"
          class="text-white/70 hover:text-white transition-colors"
        >
          <svg
            class="w-7 h-7"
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
        </Link>
      </div>

      <form @submit.prevent="saveForm" class="pb-20">
        <!-- ALERTAS -->
        <div
          v-if="$page.props.flash?.success || $page.props.flash?.error"
          class="px-6 pt-4 space-y-2"
        >
          <NotificationBar
            v-if="$page.props.flash?.success"
            color="success"
            outline="false"
            >{{ $page.props.flash.success }}</NotificationBar
          >
          <NotificationBar
            v-if="$page.props.flash?.error"
            color="danger"
            outline="false"
            >{{ $page.props.flash.error }}</NotificationBar
          >
        </div>

        <!-- 1. INFORMACIÓN RELACIONADA -->
        <div class="p-6 border-b border-gray-100">
          <!-- Encabezado General -->
          <div class="flex items-center gap-3 mb-5 text-[#15396F]">
            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
              <path :d="mdiAccount" />
            </svg>
            <h2 class="text-lg font-bold">Información relacionada</h2>
          </div>

          <div class="space-y-4">
            <!-- Tarjeta: Datos del Postulante -->
            <div
              class="border border-gray-200 rounded-xl overflow-hidden bg-white shadow-sm"
            >
              <!-- Sub-encabezado -->
              <div
                class="bg-[#f8fafc] px-5 py-3 border-b border-gray-100 flex justify-between items-center"
              >
                <div class="flex items-center gap-2">
                  <svg
                    class="w-5 h-5 text-[#15396F]"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                    ></path>
                  </svg>
                  <h3 class="font-bold text-[#15396F]">Datos del postulante</h3>
                </div>
                <span
                  class="bg-[#e6f0ff] text-[#15396F] text-xs font-bold px-3 py-1 rounded-full"
                  >Postulante</span
                >
              </div>

              <!-- Contenido -->
              <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-y-5 gap-x-6">
                <div>
                  <p class="text-xs text-gray-500 font-medium mb-1">
                    Nombre completo
                  </p>
                  <p class="text-sm font-semibold text-gray-900">
                    {{ article.postulant?.name ?? "N/A" }}
                  </p>
                </div>
                <div>
                  <p class="text-xs text-gray-500 font-medium mb-1">
                    Correo electrónico
                  </p>
                  <p class="text-sm font-semibold text-gray-900">
                    {{ article.postulant?.email ?? "N/A" }}
                  </p>
                </div>
                <div>
                  <p class="text-xs text-gray-500 font-medium mb-1">
                    Institución
                  </p>
                  <p class="text-sm font-semibold text-gray-900">
                    {{ article.postulant?.institution?.name ?? "N/A" }}
                  </p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                  <div>
                    <p class="text-xs text-gray-500 font-medium mb-1">País</p>
                    <p class="text-sm font-semibold text-gray-900">
                      {{
                        article.postulant?.institution?.country?.name ?? "N/A"
                      }}
                    </p>
                  </div>
                  <div>
                    <p class="text-xs text-gray-500 font-medium mb-1">Estado</p>
                    <p class="text-sm font-semibold text-gray-900">
                      {{ article.postulant?.institution?.state?.name ?? "N/A" }}
                    </p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Tarjeta: Datos del Artículo -->
            <div
              class="border border-gray-200 rounded-xl overflow-hidden bg-white shadow-sm"
            >
              <!-- Sub-encabezado -->
              <div
                class="bg-[#f8fafc] px-5 py-3 border-b border-gray-100 flex justify-between items-center"
              >
                <div class="flex items-center gap-2">
                  <svg
                    class="w-5 h-5 text-[#15396F]"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                    ></path>
                  </svg>
                  <h3 class="font-bold text-[#15396F]">Datos del artículo</h3>
                </div>
                <span
                  class="bg-[#e6f0ff] text-[#15396F] text-xs font-bold px-3 py-1 rounded-full"
                  >Artículo</span
                >
              </div>

              <!-- Contenido -->
              <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-y-5 gap-x-6">
                <div>
                  <p class="text-xs text-gray-500 font-medium mb-1">Folio</p>
                  <p class="text-sm font-semibold text-gray-900">
                    {{ article.article_folio ?? "N/A" }}
                  </p>
                </div>
                <div>
                  <p class="text-xs text-gray-500 font-medium mb-1">
                    Tipo de artículo
                  </p>
                  <p class="text-sm font-semibold text-gray-900">
                    {{ article.article_type?.name ?? "N/A" }}
                  </p>
                </div>
                <div class="md:col-span-2">
                  <p class="text-xs text-gray-500 font-medium mb-1">Título</p>
                  <p class="text-sm font-semibold text-gray-900">
                    {{ article.title ?? "N/A" }}
                  </p>
                </div>
                <div>
                  <p class="text-xs text-gray-500 font-medium mb-1">
                    Editor asignado
                  </p>
                  <p class="text-sm font-semibold text-gray-900">
                    {{ article.editor?.name ?? "N/A" }}
                  </p>
                </div>
                <div>
                  <p class="text-xs text-gray-500 font-medium mb-1">Estatus</p>
                  <!-- Etiqueta verde para el estatus -->
                  <span
                    v-if="article.article_status?.name"
                    class="inline-block bg-emerald-100 text-emerald-700 text-xs font-bold px-3 py-1 rounded-md mt-1"
                  >
                    {{ article.article_status.name }}
                  </span>
                  <span v-else class="text-sm font-semibold text-gray-900"
                    >N/A</span
                  >
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- 2. DATOS DEL PAGO -->
        <div class="p-6 border-b border-gray-100">
          <div class="flex items-center gap-2 mb-4 text-[#15396F]">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
              <path :d="mdiWallet" />
            </svg>
            <h2 class="text-base font-bold">Datos del pago</h2>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <FormField label="Referencia *" :error="form.errors.reference">
              <FormControl
                v-model="form.reference"
                placeholder="Ingresa la referencia"
                class="!rounded-lg bg-gray-50"
              />
            </FormField>
            <FormField label="Monto *" :error="form.errors.amount">
              <div class="relative">
                <span
                  class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500"
                  >$</span
                >
                <FormControl
                  v-model="form.amount"
                  placeholder="0.00"
                  type="number"
                  class="!rounded-lg pl-7 bg-gray-50"
                />
              </div>
            </FormField>
          </div>
        </div>

        <!-- 3. ARCHIVOS DEL COMPROBANTE -->
        <div class="p-6 border-b border-gray-100">
          <div class="flex items-center gap-2 mb-4 text-[#15396F]">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
              <path :d="mdiPaperclip" />
            </svg>
            <h2 class="text-base font-bold">Archivos del comprobante</h2>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Comprobante -->
            <div
              class="border border-gray-200 rounded-xl p-4 flex flex-col items-center justify-center text-center bg-white hover:bg-gray-50 transition-colors"
            >
              <div
                class="w-10 h-10 bg-red-50 text-red-500 rounded-lg flex items-center justify-center mb-2"
              >
                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                  <path :d="mdiFileDocumentOutline" />
                </svg>
              </div>
              <p class="text-sm font-bold text-gray-800 mb-1">
                Comprobante de pago
              </p>
              <p class="text-[11px] text-gray-500 mb-3">
                PDF o Imagen · Máx. 10 MB
              </p>
              <label
                class="cursor-pointer bg-blue-50 text-[#15396F] hover:bg-blue-100 font-semibold text-[11px] px-3 py-1 rounded-md transition-colors border border-blue-100"
              >
                {{ form.file ? form.file.name : "Obligatorio" }}
                <input
                  type="file"
                  class="hidden"
                  accept=".pdf, image/*"
                  @input="handleFileInput"
                />
              </label>
            </div>

            <!-- Editable -->
            <div
              class="border border-gray-200 rounded-xl p-4 flex flex-col items-center justify-center text-center bg-white hover:bg-gray-50 transition-colors"
            >
              <div
                class="w-10 h-10 bg-gray-100 text-gray-600 rounded-lg flex items-center justify-center mb-2"
              >
                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                  <path :d="mdiFileDocumentOutline" />
                </svg>
              </div>
              <p class="text-sm font-bold text-gray-800 mb-1">
                Archivo editable
              </p>
              <p class="text-[11px] text-gray-500 mb-3">
                Word, ZIP o PowerPoint
              </p>
              <label
                class="cursor-pointer bg-blue-50 text-[#15396F] hover:bg-blue-100 font-semibold text-[11px] px-3 py-1 rounded-md transition-colors border border-blue-100"
              >
                {{
                  form.editable_file ? form.editable_file.name : "Obligatorio"
                }}
                <input
                  type="file"
                  class="hidden"
                  accept=".doc, .docx, .zip, .ppt, .pptx"
                  @input="handleEditableFileInput"
                />
              </label>
            </div>
          </div>
        </div>

        <!-- 4. REFERENCIAS -->
        <div class="p-6 border-b border-gray-100">
          <div class="flex items-center gap-2 mb-4 text-[#15396F]">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
              <path :d="mdiFormatListBulleted" />
            </svg>
            <h2 class="text-base font-bold">Referencias bibliográficas</h2>
          </div>
          <FormField label="Referencias *" :error="form.errors.references">
            <FormControl
              type="textarea"
              height="h-24"
              v-model="form.references"
              placeholder="Copia y pega todas las referencias bibliográficas..."
              class="!rounded-lg bg-gray-50"
            />
          </FormField>
        </div>

        <!-- 5. DATOS DE FACTURACIÓN -->
        <div class="p-6">
          <div class="flex items-center gap-2 mb-4 text-[#15396F]">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
              <path :d="mdiReceipt" />
            </svg>
            <h2 class="text-base font-bold">Datos de facturación</h2>
          </div>

          <div class="mb-4">
            <p class="text-sm font-semibold text-gray-800 mb-2">
              ¿Requieres factura?
            </p>
            <div class="flex items-center gap-4">
              <label class="flex items-center gap-2 cursor-pointer">
                <input
                  type="radio"
                  v-model="form.requires_invoice"
                  value="yes"
                  @change="showFactura = true"
                  class="text-[#15396F] focus:ring-[#15396F]"
                />
                <span class="text-sm text-gray-700">Sí</span>
              </label>
              <label class="flex items-center gap-2 cursor-pointer">
                <input
                  type="radio"
                  v-model="form.requires_invoice"
                  value="no"
                  @change="showFactura = false"
                  class="text-[#15396F] focus:ring-[#15396F]"
                />
                <span class="text-sm text-gray-700">No</span>
              </label>
            </div>
          </div>

          <div
            v-if="form.requires_invoice === 'yes'"
            class="space-y-4 bg-gray-50 p-4 rounded-xl border border-gray-200 mt-4"
          >
            <p class="text-xs text-gray-500 italic">
              RFC, dirección fiscal, régimen fiscal, uso de CFDI y constancia
              fiscal.
            </p>

            <FormField
              label="Constancia de situación fiscal (Opcional):"
              :error="form.errors.constancia"
            >
              <div class="bg-white border border-gray-200 rounded-lg p-3">
                <label
                  class="cursor-pointer text-sm text-[#15396F] font-semibold underline hover:text-blue-800"
                >
                  {{
                    form.constancia ? form.constancia.name : "Subir archivo PDF"
                  }}
                  <input
                    type="file"
                    class="hidden"
                    accept="application/pdf"
                    @input="handleConstanciaInput"
                  />
                </label>
              </div>
            </FormField>

            <div
              v-if="!form.constancia"
              class="grid grid-cols-1 md:grid-cols-2 gap-4"
            >
              <FormField label="RFC:" required :error="form.errors.rfc">
                <FormControl
                  v-model="form.rfc"
                  placeholder="RFC"
                  class="!rounded-lg bg-white"
                />
              </FormField>
              <FormField
                label="Dirección Fiscal:"
                required
                :error="form.errors.direccion_fiscal"
              >
                <FormControl
                  v-model="form.direccion_fiscal"
                  placeholder="Dirección completa"
                  class="!rounded-lg bg-white"
                />
              </FormField>
              <FormField
                label="Régimen Fiscal:"
                required
                :error="form.errors.regimen_fiscal"
              >
                <FormControl
                  v-model="form.regimen_fiscal"
                  placeholder="Régimen"
                  class="!rounded-lg bg-white"
                />
              </FormField>
              <FormField
                label="Uso de CFDI:"
                required
                :error="form.errors.uso_cfdi"
              >
                <FormControl
                  v-model="form.uso_cfdi"
                  placeholder="Uso de CFDI"
                  class="!rounded-lg bg-white"
                />
              </FormField>
            </div>
          </div>
        </div>
      </form>

      <!-- FOOTER PEGAJOSO -->
      <div
        class="absolute bottom-0 left-0 right-0 bg-white border-t border-gray-200 px-6 py-4 flex items-center justify-between"
      >
        <div class="flex gap-2">
          <Link
            :href="route(`${routeName}index`)"
            class="px-4 py-2 text-sm font-semibold text-gray-600 bg-white border border-gray-300 rounded-lg hover:bg-gray-50"
          >
            Cancelar
          </Link>
          <button
            @click="saveForm"
            type="submit"
            class="px-5 py-2 text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-lg shadow-sm"
          >
            Guardar y enviar
          </button>
        </div>
      </div>
    </div>
  </LayoutMain>
</template>