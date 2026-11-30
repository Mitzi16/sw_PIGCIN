<script setup>
import BaseButton from "@/Components/BaseButton.vue";
import NavLink from "@/Components/NavLink.vue";
import { Link, usePage } from '@inertiajs/vue3';
import { useStyleStore } from "@/stores/style.js";
import { ref } from 'vue';
import { mdiClose, mdiMenu, mdiWhiteBalanceSunny, mdiWeatherNight, mdiEarth } from '@mdi/js';
import BaseIcon from "@/Components/BaseIcon.vue";

const styleStore = useStyleStore();
const isDarkMode = ref(styleStore.darkMode);
const isAuthenticate = usePage().props.auth.user?.id ? true : false;

const handleToggle = () => {
    styleStore.setDarkMode();
};

const showMenu = ref(false);
const toggleNav = () => {
    showMenu.value = !showMenu.value;
}
</script>

<template>
    <!-- Fondo azul oficial sin borde inferior para que se fusione con el Hero -->
    <div class="bg-[#1B396A] sticky top-0 z-50">
        <nav class="max-w-screen-xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Reducido de h-20 a h-16 para hacerlo más compacto -->
            <div class="flex items-center justify-between h-16"> 

                <!-- 1. LOGO -->
                <div class="flex items-center">
                    <Link href="/" class="flex items-center space-x-2">
                        <!-- Logo un poco más pequeño: de h-9 a h-8 -->
                        <img src="/img/tecnm_white.png" alt="Logo" class="h-8 w-auto">
                        <!-- Texto un poco más pequeño: de text-xl a text-lg -->
                        <span class="text-white font-extrabold text-lg tracking-widest hidden sm:block">
                            PIG-CITCA
                        </span>
                    </Link>
                </div>

                <!-- Botón menú móvil -->
                <div @click="toggleNav" class="flex lg:hidden">
                    <BaseButton :icon="showMenu ? mdiClose : mdiMenu" color="info" class="text-white" small />
                </div>

                <!-- 2. ENLACES DE NAVEGACIÓN (Centrados) -->
                <!-- Ajustado el top para que coincida con la nueva altura (top-16) -->
                <div :class="showMenu ? 'flex flex-col absolute top-16 left-0 w-full bg-[#1B396A] border-b border-white/10 pb-4 px-4 shadow-lg lg:shadow-none lg:border-none lg:pb-0 lg:px-0 lg:static lg:w-auto' : 'hidden'"
                    class="lg:flex lg:items-center">
                    
                    <!-- Reducido el espacio de space-x-10 a space-x-6 -->
                    <ul class="flex flex-col space-y-4 lg:flex-row lg:space-y-0 lg:space-x-6 lg:items-center mt-2 lg:mt-0">
                        <li>
                            <!-- Fuente reducida de text-sm a text-xs -->
                            <Link href="/" class="text-xs font-bold tracking-wide text-white hover:text-gray-300 transition-colors">
                                INICIO
                            </Link>
                        </li>
                        <li>
                            <Link href="/#estatus" class="text-xs font-bold tracking-wide text-white hover:text-gray-300 transition-colors">
                                CONSULTAR ESTATUS
                            </Link>
                        </li>
                        <li>
                            <Link href="/#lugar" class="text-xs font-bold tracking-wide text-white hover:text-gray-300 transition-colors">
                                LUGAR
                            </Link>
                        </li>
                        <li>
                            <Link href="#conocer" class="text-xs font-bold tracking-wide text-white hover:text-gray-300 transition-colors">
                                CONOCE MÁS
                            </Link>
                        </li>
                    </ul>
                </div>

                <!-- 3. ACCIONES (Botones e interruptor) -->
                <div class="hidden lg:flex items-center space-x-3"> <!-- Reducido space-x-4 a space-x-3 -->

                    <!-- Botones de Sesión -->
                    <div class="flex items-center space-x-2"> <!-- Reducido space-x-3 a space-x-2 -->
                        <!-- Padding reducido: px-4 py-2 -> px-3 py-1.5. Fuente reducida: text-sm -> text-xs -->
                        <Link v-if="!isAuthenticate" href="/login"
                            class="px-3 py-1.5 text-xs font-semibold text-white border border-white rounded hover:bg-white/10 transition-colors">
                            Iniciar sesión
                        </Link>
                        <Link v-if="!isAuthenticate" href="/register"
                            class="px-3 py-1.5 text-xs font-semibold text-[#1B396A] bg-white rounded hover:bg-gray-100 transition-colors shadow-sm">
                            Registrarse
                        </Link>
                        <Link v-if="isAuthenticate" href="/dashboard"
                            class="px-3 py-1.5 text-xs font-semibold text-[#1B396A] bg-white rounded hover:bg-gray-100 transition-colors shadow-sm">
                            Ir al Panel
                        </Link>
                    </div>

                    <!-- Separador vertical (ligeramente más pequeño) -->
                    <div class="h-5 w-px bg-white/20"></div>

                    <!-- Interruptor Modo Oscuro -->
                    <div class="flex items-center gap-1.5"> <!-- gap-2 -> gap-1.5 -->
                        <BaseIcon :path="mdiWhiteBalanceSunny" class="text-white/70" size="18" /> <!-- size 20 -> 18 -->
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input @click="handleToggle" type="checkbox" v-model="isDarkMode" class="sr-only peer">
                            <!-- Switch ligeramente más pequeño: w-10 h-5 -> w-9 h-5 (y ajustes en el after) -->
                            <div class="w-9 h-5 bg-gray-600 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all dark:border-gray-600 peer-checked:bg-[#00AEEF]"></div>
                        </label>
                        <BaseIcon :path="mdiWeatherNight" class="text-white/70" size="18" />
                    </div>
                    
                    <!-- Icono de Globo Terráqueo (Idioma) -->
                    <div class="ml-1"> <!-- ml-2 -> ml-1 -->
                         <BaseIcon :path="mdiEarth" class="text-white" size="20" /> <!-- size 24 -> 20 -->
                    </div>

                </div>
            </div>
        </nav>
    </div>
</template>