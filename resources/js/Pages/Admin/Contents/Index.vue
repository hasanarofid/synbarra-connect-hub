<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, Search, Edit2, Trash2, Copy } from '@lucide/vue';
import { reactive } from 'vue';

const props = defineProps({ contents: Object, filters: Object, brands: Array, statuses: Object, platforms: Object });
const filter = reactive({ search: props.filters.search ?? '', brand: props.filters.brand ?? '', status: props.filters.status ?? '', platform: props.filters.platform ?? '' });
const apply = () => router.get(route('admin.contents.index'), filter, { preserveState: true, replace: true });
const duplicate = content => router.post(route('admin.contents.duplicate', content.id));
const remove = content => { if (confirm(`Hapus konten ${content.title}? Media terkait tetap tersimpan.`)) router.delete(route('admin.contents.destroy', content.id), { preserveScroll: true }); };
</script>

<template>
  <Head title="All Content" />
  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4"><div><h2 class="text-2xl font-bold">All Content</h2><p class="mt-1 text-sm text-muted">Kelola ide, draft dan variasi konten setiap brand.</p></div><Link :href="route('admin.contents.create')" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800"><Plus class="h-4 w-4" /> Buat konten</Link></div>
      <section class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
        <form class="grid gap-3 border-b border-line p-4 sm:grid-cols-2 xl:grid-cols-[2fr_1fr_1fr_1fr_auto]" @submit.prevent="apply">
          <input v-model="filter.search" aria-label="Cari judul" placeholder="Cari judul konten..." class="hub-field" />
          <select v-model="filter.brand" aria-label="Filter brand" class="hub-field" @change="apply"><option value="">Semua brand</option><option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option></select>
          <select v-model="filter.status" aria-label="Filter status" class="hub-field" @change="apply"><option value="">Semua status</option><option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option></select>
          <select v-model="filter.platform" aria-label="Filter platform" class="hub-field" @change="apply"><option value="">Semua platform</option><option v-for="(label, key) in platforms" :key="key" :value="key">{{ label }}</option></select>
          <button class="inline-flex items-center justify-center gap-2 rounded-xl border border-line bg-subtle px-4 py-3 text-sm font-semibold"><Search class="h-4 w-4" /> Cari</button>
        </form>
        <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-subtle text-xs font-semibold uppercase text-muted"><tr><th class="p-4">Konten</th><th class="p-4">Brand</th><th class="p-4">Platform</th><th class="p-4">Status</th><th class="p-4">Media</th><th class="p-4">Owner</th><th class="p-4 text-right">Aksi</th></tr></thead><tbody class="divide-y divide-line"><tr v-for="content in contents.data" :key="content.id" class="hover:bg-subtle"><td class="p-4 min-w-40"><Link :href="route('admin.contents.edit', content.id)" class="font-semibold text-accent hover:underline">{{ content.title }}</Link><p class="mt-1 text-xs text-muted">{{ new Date(content.updated_at).toLocaleDateString('id-ID') }}</p></td><td class="p-4">{{ content.brand.name }}</td><td class="p-4 min-w-32"><div class="flex flex-wrap gap-1"><span v-for="publication in content.publications" :key="publication.id" class="rounded-lg bg-subtle px-2 py-1 text-xs">{{ platforms[publication.platform] }}</span><span v-if="!content.publications.length" class="text-muted">—</span></div></td><td class="p-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="content.status === 'draft' ? 'bg-accent-soft text-accent' : 'bg-subtle text-muted'">{{ statuses[content.status] }}</span></td><td class="p-4">{{ content.media_count }}</td><td class="p-4">{{ content.owner?.name || '—' }}</td><td class="p-4"><div class="flex justify-end gap-1"><button aria-label="Duplikasi konten" title="Duplikasi konten" class="rounded-lg p-2 text-muted hover:bg-subtle hover:text-ink" @click="duplicate(content)"><Copy class="h-4 w-4" /></button><Link :href="route('admin.contents.edit', content.id)" aria-label="Edit konten" class="rounded-lg p-2 text-accent hover:bg-accent-soft"><Edit2 class="h-4 w-4" /></Link><button aria-label="Hapus konten" class="rounded-lg p-2 text-danger hover:bg-danger/10" @click="remove(content)"><Trash2 class="h-4 w-4" /></button></div></td></tr><tr v-if="!contents.data.length"><td colspan="7" class="p-12 text-center text-muted">Belum ada konten yang sesuai. Buat konten baru untuk memulai.</td></tr></tbody></table></div>
      </section>
      <Pagination :paginator="contents" />
    </div>
  </AdminLayout>
</template>