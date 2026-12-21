<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';

defineProps({ brands: Array });
const headers = [
  { text: 'Brand', value: 'name' },
  { text: 'Website', value: 'website' },
  { text: 'Akun sosial', value: 'social_accounts_count' },
  { text: 'Diperbarui', value: 'updated_at', type: 'date' },
];
const remove = (brand) => {
  if (confirm(`Hapus brand ${brand.name}?`)) router.delete(route('admin.brands.destroy', brand.id), { preserveScroll: true });
};
</script>

<template>
  <Head title="Brands" />
  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div><h2 class="text-2xl font-bold text-ink">Brands</h2><p class="mt-1 text-sm text-muted">Kelola identitas dan pedoman komunikasi setiap brand.</p></div>
        <Link :href="route('admin.brands.create')" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800"><Plus class="h-4 w-4" /> Brand baru</Link>
      </div>
      <DataTable :items="brands" :headers="headers" search-key="name" search-placeholder="Cari brand..." @edit="router.get(route('admin.brands.edit', $event.id))" @delete="remove">
        <template #cell(name)="{ item }"><Link :href="route('admin.brands.edit', item.id)" class="font-semibold text-accent hover:underline">{{ item.name }}</Link><p class="mt-1 text-xs text-muted">{{ item.slug }}</p></template>
        <template #cell(website)="{ item }"><a v-if="item.website" :href="item.website" target="_blank" rel="noopener noreferrer" class="text-accent hover:underline break-all">{{ item.website }}</a><span v-else>—</span></template>
      </DataTable>
    </div>
  </AdminLayout>
</template>