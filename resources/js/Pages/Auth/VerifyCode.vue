<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import LayoutGuest from '@/Layouts/LayoutGuest.vue';

// Definimos el formulario con Inertia para manejar el envío
const form = useForm({
    code: ''
});

// Función que se ejecuta al enviar el formulario
const submit = () => {
    form.post(route('verification.code.verify'), {
        onFinish: () => form.reset('code'),
    });
};
</script>

<template>
    <Head title="Verificar Código" />
    <LayoutGuest>
        <div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
            <div class="max-w-md w-full space-y-8 bg-white p-8 rounded-xl shadow-lg border border-gray-100">
                <div class="text-center">
                    <h2 class="text-2xl font-extrabold text-[#15396F]">Verifica tu correo</h2>
                    <p class="mt-2 text-sm text-gray-600">
                        Hemos enviado un código de 6 dígitos a tu correo electrónico. Ingrésalo aquí para activar tu cuenta.
                    </p>
                </div>

                <form @submit.prevent="submit" class="mt-8 space-y-6">
                    <div>
                        <label for="code" class="block text-sm font-bold text-gray-700 mb-2 text-center">
                            Código de Verificación
                        </label>
                        <input
                            id="code"
                            type="text"
                            v-model="form.code"
                            maxlength="6"
                            class="appearance-none relative block w-full px-3 py-3 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-lg focus:outline-none focus:ring-[#15396F] focus:border-[#15396F] text-center text-2xl tracking-widest font-bold"
                            placeholder="000000"
                            required
                            autofocus
                        />
                        <p v-if="form.errors.code" class="text-red-500 text-xs mt-2 text-center font-bold">
                            {{ form.errors.code }}
                        </p>
                    </div>

                    <div>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full flex justify-center py-3 px-4 border border-transparent text-sm font-bold rounded-lg text-white bg-[#15396F] hover:bg-[#132A4F] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#15396F] disabled:opacity-50 transition-colors shadow-md"
                        >
                            <span v-if="form.processing">Verificando...</span>
                            <span v-else>Verificar y Entrar</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </LayoutGuest>
</template>