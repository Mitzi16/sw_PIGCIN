<script setup>
import { useForm } from '@inertiajs/vue3';

const form = useForm({ code: '' });

const submit = () => {
    form.post(route('verification.code.verify'));
};
</script>

<template>
    <div class="max-w-md mx-auto mt-10 p-6 bg-white rounded shadow">
        <h2 class="text-xl font-bold mb-4">Verifica tu correo</h2>
        <p class="text-sm text-gray-600 mb-4">Ingresa el código de 6 dígitos que enviamos a tu correo.</p>
        
        <form @submit.prevent="submit">
            <input v-model="form.code" type="text" maxlength="6" class="w-full border p-2 mb-4 text-center text-2xl tracking-widest" placeholder="000000" />
            <div v-if="form.errors.code" class="text-red-500 text-sm mb-4">{{ form.errors.code }}</div>
            <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded">Verificar Código</button>
        </form>
    </div>
</template>