<script setup>
import { ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import BaseIcon from '@/Components/BaseIcon.vue';
import { 
    mdiAccount, 
    mdiChevronDown, 
    mdiLogout, 
    mdiWhiteBalanceSunny, 
    mdiWeatherNight 
} from '@mdi/js';

// Obtenemos el usuario desde Inertia
const user = usePage().props.auth.user;

const showingNavigationDropdown = ref(false);

// Lógica para el switch de modo oscuro (visual)
const isDarkMode = ref(false);
const toggleDarkMode = () => {
    isDarkMode.value = !isDarkMode.value;
    // Aquí puedes agregar la lógica de tu store para cambiar el tema
};
</script>

<template>
    <div>
        <div class="min-h-screen bg-gray-50 dark:bg-gray-900 transition-colors duration-300">
            
            <!-- NAVBAR AZUL OFICIAL -->
            <!-- Nota: Usamos bg-[#1B396A] y un patrón SVG de fondo para la textura -->
            <nav class="bg-[#1B396A] sticky top-0 z-50 h-[72px] shadow-lg border-b border-blue-900/30 relative overflow-hidden">
                
                <!-- Textura de fondo (Opcional, simula el patrón de la imagen) -->
                <div class="absolute inset-0 opacity-10 pointer-events-none">
                    <svg width="100%" height="100%" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <pattern id="tecnm-pattern" x="0" y="0" width="100" height="100" patternUnits="userSpaceOnUse">
                                <path d="M 50 0 L 100 50 L 50 100 L 0 50 Z" fill="none" stroke="white" stroke-width="2"/>
                                <circle cx="50" cy="50" r="20" fill="none" stroke="white" stroke-width="2"/>
                            </pattern>
                        </defs>
                        <rect width="100%" height="100%" fill="url(#tecnm-pattern)" />
                    </svg>
                </div>

                <!-- Líneas decorativas azules (como en la imagen) -->
                <div class="absolute top-0 left-0 w-full h-full pointer-events-none overflow-hidden">
                    <div class="absolute -top-10 -left-10 w-40 h-40 bg-blue-500 rounded-full blur-3xl opacity-20"></div>
                    <div class="absolute top-0 left-1/4 w-32 h-full bg-gradient-to-r from-transparent via-blue-400/10 to-transparent transform -skew-x-12"></div>
                </div>

                <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 h-full relative z-10">
                    <div class="flex justify-between items-center h-full">

                        <!-- LADO IZQUIERDO: Logo y Título -->
                        <div class="flex items-center gap-3">
                            <Link :href="route('dashboard')" class="flex items-center gap-3 group">
                                <!-- Logo TecNM Blanco -->
                                <div class="bg-white p-1 rounded-md shadow-sm hidden sm:block">
                                     <!-- Reemplaza esta imagen si tienes el logo oficial en blanco -->
                                    <img src="/img/tecnm_white.png" alt="TecNM" class="h-9 w-auto object-contain" />
                                </div>
                                <div class="flex flex-col justify-center">
                                    <span class="text-white font-bold text-xl tracking-wider leading-none">TECNM</span>
                                    <span class="text-[10px] text-gray-300 font-medium tracking-widest mt-1 hidden sm:block">TECNOLÓGICO NACIONAL DE MÉXICO</span>
                                </div>
                            </Link>
                        </div>

                        <!-- LADO DERECHO: Acciones y Perfil -->
                        <div class="hidden sm:flex sm:items-center sm:ml-6 gap-0">
                            
                            <!-- 1. Nombre de Usuario -->
                            <div class="flex items-center gap-2 px-4 text-white/90">
                                <BaseIcon :path="mdiAccount" size="20" class="text-white/70" />
                                <span class="text-sm font-semibold">{{ user.name }}</span>
                            </div>

                            <!-- Separador Vertical -->
                            <div class="h-8 w-px bg-white/20"></div>

                            <!-- 2. Dropdown de Usuario (Administrador) -->
                            <div class="relative px-4 flex items-center">
                                <Dropdown align="right" width="48">
                                    <template #trigger>
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-2 text-sm font-medium text-white hover:text-gray-200 transition ease-in-out duration-150"
                                        >
                                            <!-- Avatar Circular -->
                                            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-[#1B396A] shadow-inner">
                                                <BaseIcon :path="mdiAccount" size="20" />
                                            </div>
                                            <span>Administrador</span>
                                            <BaseIcon :path="mdiChevronDown" size="18" class="text-white/70 ml-1" />
                                        </button>
                                    </template>

                                    <template #content>
                                        <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700">
                                            <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ user.name }}</p>
                                            <p class="text-xs text-gray-500 truncate mt-0.5">{{ user.email }}</p>
                                        </div>
                                        <DropdownLink :href="route('profile.edit')"> Mi Perfil </DropdownLink>
                                        <DropdownLink :href="route('logout')" method="post" as="button">
                                            <span class="text-red-600 dark:text-red-400 font-medium">Cerrar Sesión</span>
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                            </div>

                            <!-- Separador Vertical -->
                            <div class="h-8 w-px bg-white/20"></div>

                            <!-- 3. Switch Modo Oscuro/Claro -->
                            <div class="flex items-center px-4 gap-3">
                                <button class="text-white/50 hover:text-white transition-colors" @click="toggleDarkMode">
                                    <BaseIcon :path="mdiWhiteBalanceSunny" size="18" />
                                </button>
                                
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" v-model="isDarkMode" @change="toggleDarkMode" class="sr-only peer">
                                    <div class="w-10 h-5 bg-blue-900/50 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-blue-600"></div>
                                </label>

                                <button class="text-white/50 hover:text-white transition-colors" @click="toggleDarkMode">
                                    <BaseIcon :path="mdiWeatherNight" size="18" />
                                </button>
                            </div>

                            <!-- Separador Vertical -->
                            <div class="h-8 w-px bg-white/20"></div>

                            <!-- 4. Botón de Cerrar Sesión (Rojo) -->
                            <div class="pl-4 pr-2 flex items-center">
                                <Link :href="route('logout')" method="post" as="button" class="text-red-500 hover:text-red-400 transition-colors p-2 rounded-full hover:bg-white/10" title="Cerrar Sesión">
                                    <BaseIcon :path="mdiLogout" size="22" />
                                </Link>
                            </div>

                        </div>

                        <!-- Hamburguesa (Móvil) -->
                        <div class="-mr-2 flex items-center sm:hidden">
                            <button
                                @click="showingNavigationDropdown = !showingNavigationDropdown"
                                class="inline-flex items-center justify-center p-2 rounded-md text-white hover:text-gray-200 hover:bg-white/10 focus:outline-none transition duration-150 ease-in-out"
                            >
                                <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path
                                        :class="{ hidden: showingNavigationDropdown, 'inline-flex': !showingNavigationDropdown }"
                                        stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        :class="{ hidden: !showingNavigationDropdown, 'inline-flex': showingNavigationDropdown }"
                                        stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>

                    </div>
                </div>

                <!-- Menú Responsivo (Móvil) -->
                <div
                    :class="{ block: showingNavigationDropdown, hidden: !showingNavigationDropdown }"
                    class="sm:hidden absolute w-full bg-[#1B396A] border-b border-blue-900/50 shadow-xl z-50"
                >
                    <div class="pt-4 pb-1 border-t border-white/10">
                        <div class="px-4 flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-[#1B396A]">
                                <BaseIcon :path="mdiAccount" size="24" />
                            </div>
                            <div>
                                <div class="font-medium text-base text-white">{{ user.name }}</div>
                                <div class="font-medium text-sm text-blue-200">{{ user.email }}</div>
                            </div>
                        </div>

                        <div class="mt-3 space-y-1 px-2">
                            <ResponsiveNavLink :href="route('dashboard')" :active="route().current('dashboard')" class="text-white hover:bg-white/10 rounded-lg">
                                Dashboard
                            </ResponsiveNavLink>
                            <ResponsiveNavLink :href="route('profile.edit')" class="text-white hover:bg-white/10 rounded-lg"> Mi Perfil </ResponsiveNavLink>
                            <ResponsiveNavLink :href="route('logout')" method="post" as="button" class="text-red-400 hover:bg-white/10 rounded-lg">
                                Cerrar Sesión
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Page Heading (Opcional) -->
            <header class="bg-white dark:bg-gray-800 shadow-sm border-b border-gray-100 dark:border-gray-700" v-if="$slots.header">
                <div class="max-w-screen-2xl mx-auto py-4 px-4 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main>
                <slot />
            </main>
        </div>
    </div>
</template>