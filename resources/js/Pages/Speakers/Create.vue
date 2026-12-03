<script setup>
import LayoutMain from "@/Layouts/LayoutMain.vue";
import AppLayout from '@/Layouts/AuthenticatedLayout.vue'; 
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    calls: Array,
    userName: String,
    institutionName: String,
    defaultSpecialty: String,
});

const singleCall = props.calls.length === 1;

const form = useForm({
    type: 'workshop',
    topic_name: '',
    hours: 1,
    full_name: props.userName,
    specialty: props.defaultSpecialty,
    call_id: singleCall ? props.calls[0].id : (props.calls[0]?.id ?? null),
});

const submit = () => {
    form.post(route('speakers.store'));
};
</script>

<template>
    <Head title="Nueva Ponencia" />

    <LayoutMain>
        <div class="py-8 px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto">
            
            <!-- Encabezado -->
            <div class="bg-white p-6 shadow-sm sm:rounded-2xl mb-6 border border-gray-100 flex items-center gap-4">
                <Link :href="route('speakers.index')" class="text-gray-400 hover:text-gray-600 transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </Link>
                <div>
                    <h2 class="text-2xl font-bold text-[#0a3161]">Registrar Nueva Ponencia</h2>
                    <p class="text-gray-500 text-sm">Ingresa los datos correspondientes a tu tema</p>
                </div>
            </div>

            <form @submit.prevent="submit" class="bg-white p-8 shadow-sm sm:rounded-xl border border-gray-100 space-y-6">
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Tipo de ponente</label>
                        <select v-model="form.type" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-[#0a3161] focus:ring-[#0a3161]">
                            <option value="workshop">Tallerista</option>
                            <option value="lecturer">Conferencista</option>
                        </select>
                        <p v-if="form.errors.type" class="text-red-600 text-xs mt-1">{{ form.errors.type }}</p>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Nombre del tema</label>
                        <input v-model="form.topic_name" type="text" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-[#0a3161] focus:ring-[#0a3161]" placeholder="Ej. Innovación educativa..." />
                        <p v-if="form.errors.topic_name" class="text-red-600 text-xs mt-1">{{ form.errors.topic_name }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Horas impartidas</label>
                        <input v-model.number="form.hours" type="number" step="0.5" min="0.5" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-[#0a3161] focus:ring-[#0a3161]" />
                        <p v-if="form.errors.hours" class="text-red-600 text-xs mt-1">{{ form.errors.hours }}</p>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Nombre completo</label>
                        <input v-model="form.full_name" type="text" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-[#0a3161] focus:ring-[#0a3161]" />
                        <p v-if="form.errors.full_name" class="text-red-600 text-xs mt-1">{{ form.errors.full_name }}</p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Especialidad</label>
                    <input v-model="form.specialty" type="text" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-[#0a3161] focus:ring-[#0a3161]" />
                    <p v-if="form.errors.specialty" class="text-red-600 text-xs mt-1">{{ form.errors.specialty }}</p>
                </div>

                <hr class="border-gray-100 my-6">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-blue-50/50 p-6 rounded-xl border border-blue-100">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Institución de procedencia</label>
                        <input :value="institutionName" readonly class="w-full bg-gray-100 border-gray-200 rounded-lg shadow-sm text-gray-500 cursor-not-allowed" />
                        <p class="text-xs text-gray-500 mt-1">Este dato se obtiene automáticamente de tu perfil.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Convocatoria inscrita</label>
                        <input v-if="singleCall" :value="calls[0].name" readonly class="w-full bg-gray-100 border-gray-200 rounded-lg shadow-sm text-gray-500 cursor-not-allowed" />
                        <select v-else v-model="form.call_id" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-[#0a3161] focus:ring-[#0a3161]">
                            <option v-for="c in calls" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                        <p v-if="form.errors.call_id" class="text-red-600 text-xs mt-1">{{ form.errors.call_id }}</p>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-4">
                    <Link :href="route('speakers.index')" class="px-6 py-2.5 border border-gray-300 rounded-full text-gray-700 hover:bg-gray-50 transition font-medium">
                        Cancelar
                    </Link>
                    <button type="submit" :disabled="form.processing" class="bg-[#0a3161] hover:bg-blue-900 text-white px-8 py-2.5 rounded-full shadow transition font-medium disabled:opacity-50">
                        Guardar Ponencia
                    </button>
                </div>
            </form>
        </div>
    </LayoutMain>
</template>