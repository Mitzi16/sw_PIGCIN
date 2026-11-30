<script setup>
import { computed, ref, watch, onMounted } from "vue";
import debounce from "lodash/debounce";
import { mdiClose } from "@mdi/js";
import BaseIcon from "./BaseIcon.vue";

const props = defineProps({
    name: { type: String, default: null },
    height: { type: String, default: "h-12" },
    margin: { type: String, default: '' },
    textClass: { type: String, default: "text-base" },
    options: { type: Object, default: () => [] }, // Mejor usar función para evitar mutaciones
    placeholder: { type: String, default: 'Empieza a escribir' },
    dropdownClass: {
        type: String,
        required: false,
        default: "p-2 absolute w-full z-50 bg-white dark:bg-gray-800 dark:text-white border border-gray-300 mt-1 max-h-48 overflow-y-auto rounded-md shadow-md",
    },
    itemSelected: { required: false },
    borderless: Boolean,
    required: Boolean,
    disabled: Boolean,
    itemLabel: { type: String, default: 'name' },
    itemValue: { type: String, default: 'id' },
});

const model = defineModel();
const search = ref('');
const showOptions = ref(false);
const emit = defineEmits(['search']);

const inputElClass = computed(() => {
    const base = [
        "w-full pr-8 max-w-full focus:outline-none border-gray-400 dark:border-gray-600 rounded",
        "dark:placeholder-gray-400 dark:text-white bg-white dark:bg-slate-800",
        "dark:text-gray-400",
        props.height,
        props.textClass,
        props.borderless ? "border-0" : "border",
    ];

    if (props.margin) base.push(props.margin);
    if (props.icon) base.push("pl-10");

    return base;
});

const placeholderInput = ref(props.placeholder);
const previousSelected = ref('');

const handleClick = (item) => {
    showOptions.value = false;
    search.value = item[props.itemLabel];
    previousSelected.value = item[props.itemLabel];
    placeholderInput.value = item[props.itemLabel];
    model.value = item[props.itemValue];
};

const handleSearch = () => {
    showOptions.value = true;
    // NOTA: Eliminamos search.value = '' para que no borre lo que el usuario ya había escrito
};

const handleBlur = () => {
    setTimeout(() => {
        showOptions.value = false;
        if (!previousSelected.value) {
            placeholderInput.value = props.placeholder;
            search.value = '';
        } else {
            search.value = previousSelected.value;
        }
    }, 200);
};

const reset = () => {
    previousSelected.value = '';
    placeholderInput.value = props.placeholder
    search.value = '';
    model.value = null;
};

// Debounce correcto: creamos la función fuera del watch
const debouncedSearch = debounce((query) => {
    if (query && query !== previousSelected.value) {
        emit('search', query);
    }
}, 400); // 400ms de retraso

watch(search, (newValue) => {
    debouncedSearch(newValue);
});

onMounted(() => {
    if (props.itemSelected) {
        model.value = props.itemSelected[props.itemValue];
        previousSelected.value = props.itemSelected[props.itemLabel];
        placeholderInput.value = props.itemSelected[props.itemLabel];
        search.value = props.itemSelected[props.itemLabel];
    }
});
</script>

<template>
    <div class="relative">
        <input :disabled="disabled" :required="required" v-model="search" @focus="handleSearch" @blur="handleBlur"
            :placeholder="placeholderInput" :class="inputElClass" />

        <div v-if="model && !disabled" :class="margin"
            class="text-gray-800 dark:text-white absolute inset-y-0 right-0 px-3 flex items-center">
            <BaseIcon @mousedown.prevent="reset" :path="mdiClose" class="cursor-pointer" />
        </div>

        <div v-show="search && showOptions" :class="dropdownClass">
            <ul>
                <!-- CORRECCIÓN: En Vue no se puede usar v-if y v-for juntos en el mismo elemento -->
                <template v-if="options?.length">
                    <li v-for="(item, index) in options" :key="index" @click="handleClick(item)"
                        class="px-3 py-2 cursor-pointer hover:bg-gray-200 dark:hover:bg-gray-700">
                        <slot name="option" :item="item">
                            {{ item[props.itemLabel] }}
                        </slot>
                    </li>
                </template>
                <li v-else class="px-3 py-2 text-center text-gray-500">
                    No se encontraron resultados
                </li>
            </ul>
        </div>
    </div>
</template>