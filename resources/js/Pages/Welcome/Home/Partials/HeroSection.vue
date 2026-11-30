<script setup>
// Importaciones necesarias (si tuvieras lógica, iría aquí)
</script>

<template>
  <section class="institutional-hero flex flex-col bg-[#1B396A] relative overflow-hidden font-sans">
    <!-- Imagen de Fondo (Edificio) -->
    <!-- NOTA: Debes asegurarte de que esta imagen sea la del edificio con la laptop -->
    <img src="/img/img.png" alt="Fondo CENIDET" class="hero-photo" />

    <!-- Degradado Azul (Más oscuro a la izquierda para resaltar el texto) -->
    <div class="hero-overlay"></div>

    <!-- Contenido Principal -->
    <div class="relative z-10 w-full max-w-screen-xl mx-auto px-4 sm:px-6 lg:px-8 flex-grow flex flex-col justify-center py-12 lg:py-20">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        
        <!-- Columna Izquierda (Texto) -->
        <div class="lg:col-span-6 xl:col-span-6 text-white space-y-6">
          
          <!-- Logos Superiores -->
          <div class="flex items-center gap-4 mb-4">
            <!-- Logo CENIDET en caja blanca -->
            <div class="bg-white px-3 py-1.5 rounded-sm shadow-md">
              <img src="/img/cenidet.png" alt="CENIDET" class="h-8 md:h-10 w-auto object-contain" />
            </div>
            <div class="h-10 w-px bg-white/40"></div>
            <!-- Logo TecNM Blanco -->
            <img src="/img/tecnm_white.png" alt="TecNM" class="h-10 md:h-12 w-auto object-contain drop-shadow-md" />
            <span class="text-xs font-bold leading-tight hidden sm:block text-white/90">
              TECNOLÓGICO<br>NACIONAL DE MÉXICO.
            </span>
          </div>

          <!-- Título con línea azul a la izquierda -->
          <div class="border-l-4 border-[#00AEEF] pl-4">
            <h1 class="text-3xl md:text-4xl xl:text-[2.75rem] font-extrabold leading-tight drop-shadow-lg">
              Plataforma Inteligente de <br>
              <!-- Caja blanca para "Gestión de Congresos" -->
              <span class="bg-white text-[#1B396A] px-2 py-0.5 inline-block mt-1 mb-1 rounded-sm shadow-sm">
                Gestión de Congresos
              </span> <br>
              Internacionales en <br>
              Tecnología y Ciencia Aplicada
            </h1>
          </div>

          <!-- Descripción -->
          <div class="text-sm md:text-base text-gray-100 leading-relaxed text-justify drop-shadow-md max-w-lg">
            <slot name="description"></slot>
          </div>
        </div>

        <!-- Columna Derecha (Espacio para Laptop e Iconos) -->
        <!-- En la imagen real, la laptop e iconos son parte de la imagen de fondo o están superpuestos con CSS. 
             Si tu imagen de fondo ya los incluye, puedes dejar este div vacío. 
             Si necesitas recrearlos con CSS, aquí irían los divs absolutos. -->
        <div class="hidden lg:block lg:col-span-6 xl:col-span-6 relative h-full min-h-[400px]">
            <!-- Aquí irían los elementos flotantes si no están en la imagen de fondo -->
        </div>

      </div>
    </div>

    <!-- Barra Inferior de Iconos (Reemplaza a las estadísticas) -->
    <div class="relative z-20 w-full border-t border-white/20 bg-gradient-to-r from-[#1B396A] to-[#122a52] mt-auto">
      <div class="max-w-screen-xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 py-4 divide-y md:divide-y-0 md:divide-x divide-white/20">
          
          <!-- Item 1 -->
          <div class="flex items-center justify-center gap-3 pt-4 md:pt-0">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
            <span class="text-white font-semibold text-sm">Congresos<br>Académicos</span>
          </div>

          <!-- Item 2 -->
          <div class="flex items-center justify-center gap-3 pt-4 md:pt-0">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
            </svg>
            <span class="text-white font-semibold text-sm">Investigación<br>y Desarrollo</span>
          </div>

          <!-- Item 3 -->
          <div class="flex items-center justify-center gap-3 pt-4 md:pt-0">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
            </svg>
            <span class="text-white font-semibold text-sm">Innovación<br>Tecnológica</span>
          </div>

        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
/* 1. Contenedor principal */
.institutional-hero {
  position: relative;
  isolation: isolate;
  overflow: hidden;
  min-height: 600px;
  display: flex;
  flex-direction: column;
  width: 100%;
}

/* 2. Imagen de Fondo */
.hero-photo {
  position: absolute;
  inset: 0;
  z-index: -2;
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: center right; /* Enfoca la imagen hacia la derecha donde está el edificio */
  pointer-events: none;
}

/* 3. Degradado Azul (Ajustado para que sea más sólido a la izquierda) */
.hero-overlay {
  position: absolute;
  inset: 0;
  z-index: -1;
  pointer-events: none;
  background: linear-gradient(
    90deg,
    #1B396A 0%,
    #1B396A 35%,
    rgba(27, 57, 106, 0.85) 50%,
    rgba(27, 57, 106, 0.3) 70%,
    transparent 100%
  );
}

/* 4. Ajustes para celular */
@media (max-width: 1023px) {
  .institutional-hero {
    min-height: 700px;
  }
  .hero-photo {
    object-position: center;
  }
  .hero-overlay {
    background: linear-gradient(
      180deg,
      rgba(27, 57, 106, 0.95) 0%,
      rgba(27, 57, 106, 0.85) 100%
    );
  }
}
</style>