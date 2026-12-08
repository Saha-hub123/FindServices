<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    placeholder: {
        type: String,
        default: 'Ketik tag lalu tekan Enter...',
    },
});

const emit = defineEmits(['update:modelValue']);

const inputValue = ref('');
const tags = ref([]);

const parseTags = (val) => {
    if (!val) return [];
    const seen = new Set();
    const result = [];
    for (const part of String(val).split(',')) {
        const trimmed = part.trim();
        if (!trimmed) continue;
        const lower = trimmed.toLowerCase();
        if (!seen.has(lower)) {
            seen.add(lower);
            result.push(trimmed);
        }
    }
    return result;
};

watch(
    () => props.modelValue,
    (newVal) => {
        const parsed = parseTags(newVal);
        if (parsed.join(', ') !== tags.value.join(', ')) {
            tags.value = parsed;
        }
    },
    { immediate: true }
);

const syncModel = () => {
    emit('update:modelValue', tags.value.join(', '));
};

const addTag = (raw = inputValue.value) => {
    const parts = String(raw).split(',');
    let added = false;

    for (const part of parts) {
        const cleaned = part.trim();
        if (!cleaned) continue;
        const exists = tags.value.some((t) => t.toLowerCase() === cleaned.toLowerCase());
        if (!exists) {
            tags.value.push(cleaned);
            added = true;
        }
    }

    inputValue.value = '';
    if (added) {
        syncModel();
    }
};

const removeTag = (index) => {
    tags.value.splice(index, 1);
    syncModel();
};

const handleKeydown = (e) => {
    if (e.key === 'Enter' || e.key === ',') {
        e.preventDefault();
        addTag();
    } else if (e.key === 'Backspace' && inputValue.value === '' && tags.value.length > 0) {
        tags.value.pop();
        syncModel();
    }
};

const handleInput = (e) => {
    if (e.target.value.includes(',')) {
        addTag(e.target.value);
    }
};
</script>

<template>
    <div
        class="w-full min-h-[44px] rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 flex flex-wrap items-center gap-1.5 focus-within:border-blue-500 focus-within:ring-1 focus-within:ring-blue-500 transition"
    >
        <span
            v-for="(tag, index) in tags"
            :key="tag + '-' + index"
            class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-700 border border-blue-200 text-xs font-semibold px-2.5 py-1 rounded-md shadow-2xs"
        >
            <span>{{ tag }}</span>
            <button
                type="button"
                @click="removeTag(index)"
                class="text-blue-500 hover:text-blue-800 focus:outline-none leading-none font-bold"
                :aria-label="`Hapus tag ${tag}`"
            >
                &times;
            </button>
        </span>

        <input
            v-model="inputValue"
            type="text"
            :placeholder="tags.length === 0 ? placeholder : 'Tambah tag lagi...'"
            @keydown="handleKeydown"
            @input="handleInput"
            @blur="addTag()"
            class="flex-1 min-w-[160px] border-0 p-1 text-sm text-gray-700 placeholder-gray-400 focus:ring-0 focus:outline-none bg-transparent"
        />
    </div>
</template>
