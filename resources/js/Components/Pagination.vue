<script setup>
import { Link } from '@inertiajs/vue3';
defineProps({ paginator: Object });
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-3 text-sm text-muted">
    <span>{{ paginator.from ?? 0 }}–{{ paginator.to ?? 0 }} dari {{ paginator.total }} data</span>
    <div class="flex items-center gap-2">
      <Link v-if="paginator.prev_page_url" :href="paginator.prev_page_url" preserve-scroll class="rounded-lg border border-line bg-surface px-3 py-2 hover:bg-subtle">Sebelumnya</Link>
      <span> {{ paginator.current_page }} / {{ paginator.last_page }} </span>
      <Link v-if="paginator.next_page_url" :href="paginator.next_page_url" preserve-scroll class="rounded-lg border border-line bg-surface px-3 py-2 hover:bg-subtle">Berikutnya</Link>
    </div>
  </div>
</template>