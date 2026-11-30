<script setup>
import HeadLogo from "@/Components/HeadLogo.vue";
import Calls from "./Partials/Calls/Calls.vue";
import HeroSection from "./Partials/HeroSection.vue";
import LayoutWelcome from "@/Layouts/LayoutWelcome.vue";

// 1. Importamos el componente de la carpeta Place
import LugarIndex from "../Place/Index.vue";

// 1. Importamos el buscador
import ArticleSearch from "@/Pages/Welcome/Article/Search.vue";

import { Head, Link } from "@inertiajs/vue3";

const props = defineProps({
  canLogin: { type: Boolean },
  canRegister: { type: Boolean },
  calls: { type: Object, required: true },
  search: { type: String, required: true },
  title: { type: String, required: true },
});
</script>

<template>
  <HeadLogo :title="title" />
  <LayoutWelcome>
    <!-- Sección de arriba (Hero) -->
    <HeroSection>
      <template #title>
        Plataforma Inteligente de Gestión de Congresos Internacionales en Tecnología y Ciencia Aplicada
      </template>
      <template #description>
        El Tecnológico Nacional de México (TecNM), a través del Centro Nacional de Investigación y Desarrollo Tecnológico (CENIDET), presenta una Plataforma Inteligente de Gestión de Congresos Internacionales en Tecnología y Ciencia Aplicada.
      </template>
    </HeroSection>

    <!-- Resto de componentes -->
    <Calls :calls="calls" :search="search" />
    <ArticleSearch />
    <LugarIndex />
  </LayoutWelcome>
</template>