<script setup>
import { containerMaxW } from "@/config.js";
</script>

<template>
  <!-- 
    1. w-full asegura que la sección ocupe todo el espacio disponible.
    2. containerMaxW (que tiene mx-auto) se aplica a la sección para centrar todo.
    3. El <slot /> va limpio, sin clases.
  -->
  <section class="p-4 md:p-6 w-full" :class="containerMaxW">
    <slot />
  </section>
</template>