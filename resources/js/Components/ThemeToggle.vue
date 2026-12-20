<script setup>
import { ref } from 'vue';
import { Moon, Sun } from '@lucide/vue';

const dark = ref(document.documentElement.classList.contains('dark'));

function toggle() {
    dark.value = !dark.value;
    document.documentElement.classList.toggle('dark', dark.value);
    try {
        localStorage.setItem('synbarra-theme', dark.value ? 'dark' : 'light');
    } catch {
        // Theme remains usable when browser storage is unavailable.
    }
}
</script>

<template>
    <button type="button" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-xl border border-line bg-surface px-3 text-sm font-medium text-muted transition-colors hover:bg-subtle hover:text-ink" :aria-label="dark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap'" :title="dark ? 'Tema terang' : 'Tema gelap'" @click="toggle">
        <Sun v-if="dark" class="h-4 w-4" aria-hidden="true" />
        <Moon v-else class="h-4 w-4" aria-hidden="true" />
        <span class="hidden sm:inline">{{ dark ? 'Terang' : 'Gelap' }}</span>
    </button>
</template>