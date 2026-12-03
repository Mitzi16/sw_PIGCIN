<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import LayoutMain from "@/Layouts/LayoutMain.vue";
import HeadLogo from "@/Components/HeadLogo.vue";
import BaseIcon from "@/Components/BaseIcon.vue";
import { mdiArrowLeft, mdiLinkVariant } from "@mdi/js";
import FormValidationErrors from "@/Components/FormValidationErrors.vue";

const props = defineProps({
  title: String,
  roles: Array,
  institutions: Array,
  calls: Array,
});

const form = useForm({
  role_ids: [],
  institution_id: "",
  call_id: "",
});

const submit = () => {
  form.post("/invitation", {
    preserveScroll: true,
  });
};

const toggleRole = (id) => {
  const index = form.role_ids.indexOf(id);
  if (index === -1) {
    form.role_ids.push(id);
  } else {
    form.role_ids.splice(index, 1);
  }
};
</script>

<template>
  <HeadLogo :title="title" />
  <LayoutMain>
    <div class="max-w-3xl mx-auto mt-6">
      <div
        class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden"
      >
        <!-- Cabecera -->
        <div class="bg-[#15396F] px-6 py-4 flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div
              class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center text-white"
            >
              <BaseIcon :path="mdiLinkVariant" class="w-5 h-5" />
            </div>
            <div>
              <h1 class="text-lg font-bold text-white">{{ title }}</h1>
              <p class="text-xs text-blue-200">
                Genera un enlace único para registrar usuarios predefinidos
              </p>
            </div>
          </div>
          <Link
            href="/invitation"
            class="text-white hover:text-blue-200 transition-colors flex items-center gap-1 text-sm font-bold"
          >
            <BaseIcon :path="mdiArrowLeft" class="w-4 h-4" /> Volver
          </Link>
        </div>

        <!-- Formulario -->
        <form @submit.prevent="submit" class="p-6 space-y-5">
          <FormValidationErrors />

          <div
            class="bg-blue-50 border border-blue-200 p-4 rounded-lg text-sm text-blue-800 mb-6"
          >
            Al generar este enlace, el usuario que se registre con él
            <b>no podrá cambiar</b> su institución, rol ni convocatoria. Se
            asignarán automáticamente según lo que elijas aquí.
          </div>

          <!-- Seleccionar Roles (múltiple) -->
          <div>
            <label class="block text-sm font-bold text-gray-700 mb-1">
              Roles a asignar:
            </label>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
              <label
                v-for="role in roles"
                :key="role.id"
                class="flex items-center gap-2 p-2 rounded-lg border cursor-pointer transition-colors"
                :class="
                  form.role_ids.includes(role.id)
                    ? 'border-[#15396F] bg-blue-50'
                    : 'border-gray-300 hover:bg-gray-50'
                "
              >
                <input
                  type="checkbox"
                  :value="role.id"
                  v-model="form.role_ids"
                  class="rounded border-gray-300 text-[#15396F] focus:ring-[#15396F]"
                />
                <span class="text-sm text-gray-700">{{ role.name }}</span>
              </label>
            </div>

            <p v-if="form.errors.role_ids" class="text-red-500 text-xs mt-1">
              {{ form.errors.role_ids }}
            </p>
            <p
              v-if="form.errors['role_ids.0']"
              class="text-red-500 text-xs mt-1"
            >
              {{ form.errors["role_ids.0"] }}
            </p>
          </div>

          <!-- Seleccionar Institución -->
          <div>
            <label class="block text-sm font-bold text-gray-700 mb-1"
              >Institución de procedencia:</label
            >
            <select
              v-model="form.institution_id"
              class="w-full border-gray-300 rounded-lg focus:ring-[#15396F] focus:border-[#15396F] shadow-sm"
            >
              <option value="" disabled>Selecciona una institución...</option>
              <option
                v-for="inst in institutions"
                :key="inst.id"
                :value="inst.id"
              >
                {{ inst.name }}
              </option>
            </select>
            <p
              v-if="form.errors.institution_id"
              class="text-red-500 text-xs mt-1"
            >
              {{ form.errors.institution_id }}
            </p>
          </div>

          <!-- Seleccionar Convocatoria (Opcional) -->
          <div>
            <label class="block text-sm font-bold text-gray-700 mb-1"
              >Convocatoria (Opcional):</label
            >
            <select
              v-model="form.call_id"
              class="w-full border-gray-300 rounded-lg focus:ring-[#15396F] focus:border-[#15396F] shadow-sm"
            >
              <option value="">Ninguna (Registro general)</option>
              <option v-for="call in calls" :key="call.id" :value="call.id">
                {{ call.title }}
              </option>
            </select>
            <p v-if="form.errors.call_id" class="text-red-500 text-xs mt-1">
              {{ form.errors.call_id }}
            </p>
          </div>

          <!-- Botones -->
          <div class="pt-4 border-t border-gray-100 flex justify-end">
            <button
              type="submit"
              :disabled="form.processing"
              class="bg-[#15396F] hover:bg-[#0f2853] text-white px-6 py-2.5 rounded-lg font-bold shadow-sm transition-colors disabled:opacity-50 flex items-center gap-2"
            >
              <BaseIcon :path="mdiLinkVariant" class="w-4 h-4" />
              Generar Enlace
            </button>
          </div>
        </form>
      </div>
    </div>
  </LayoutMain>
</template>