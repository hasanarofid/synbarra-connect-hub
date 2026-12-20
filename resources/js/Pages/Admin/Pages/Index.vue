<script setup>
import { ref } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import { Plus, X, Save } from '@lucide/vue';

const props = defineProps({
  pages: {
    type: Array,
    required: true
  }
});

const isModalOpen = ref(false);

const headers = [
  { text: 'Judul Halaman', value: 'title' },
  { text: 'Slug (URL)', value: 'slug' },
  { text: 'Jumlah Bagian (Sections)', value: 'sections_count' },
  { text: 'Status', value: 'is_active', type: 'badge' }
];

const form = useForm({
  title: '',
  slug: '',
  meta_description: ''
});

const createPage = () => {
  form.post(route('admin.pages.store'), {
    onSuccess: () => {
      isModalOpen.value = false;
      form.reset();
    }
  });
};

const handleEdit = (item) => {
  router.get(route('admin.pages.edit', item.id));
};

const handleDelete = (item) => {
  if (confirm(`Apakah Anda yakin ingin menghapus halaman "${item.title}"?`)) {
    router.delete(route('admin.pages.destroy', item.id));
  }
};
</script>

<template>
  <Head title="Kelola Halaman" />

  <AdminLayout>
    <div class="space-y-8">
      <!-- Title Page -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h2 class="text-3xl font-extrabold tracking-tight text-ink">Pages & Sections</h2>
          <p class="text-sm text-muted mt-1">Kelola halaman dinamis dan susunan konten visual landing page Anda.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <Link :href="route('admin.cms.preview')" class="inline-flex items-center rounded-xl border border-line px-4 py-2.5 text-sm font-semibold text-ink hover:bg-subtle">Preview CMS</Link>
          <button
            @click="isModalOpen = true"
            class="inline-flex items-center px-4 py-2.5 bg-teal-700 hover:bg-teal-800 text-sm font-semibold text-white rounded-xl shadow-sm transition-all cursor-pointer"
          >
            <Plus class="w-4.5 h-4.5 mr-1.5" />
            Halaman Baru
          </button>
        </div>
      </div>

      <!-- Data Table -->
      <DataTable 
        :items="pages" 
        :headers="headers" 
        search-placeholder="Cari halaman..."
        search-key="title"
        @edit="handleEdit"
        @delete="handleDelete"
      >
        <template #cell(sections_count)="{ item }">
          <span class="text-muted font-medium">
            {{ item.sections_count }} bagian
          </span>
        </template>
      </DataTable>

      <!-- Custom Page Modal -->
      <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="isModalOpen = false" class="fixed inset-0 bg-slate-950/60"></div>
        <div class="relative bg-subtle border border-line rounded-2xl max-w-lg w-full overflow-hidden shadow-2xl z-10">
          <div class="flex items-center justify-between px-6 py-4 border-b border-line">
            <h3 class="text-base font-bold text-ink">Buat Halaman Baru</h3>
            <button @click="isModalOpen = false" class="p-1.5 text-muted hover:text-ink rounded-lg hover:bg-subtle">
              <X class="w-5 h-5" />
            </button>
          </div>
          <form @submit.prevent="createPage" class="p-6 space-y-4">
            <div class="space-y-1">
              <label for="title" class="text-xs font-bold text-muted uppercase tracking-wider">Judul Halaman</label>
              <input 
                id="title"
                v-model="form.title"
                type="text" 
                required
                class="w-full bg-surface border border-line rounded-xl px-4 py-2.5 text-sm text-ink placeholder-muted focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250"
                placeholder="Contoh: Tentang Kami"
                @input="form.slug = form.title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '')"
              />
              <div v-if="form.errors.title" class="text-xs text-danger font-semibold">{{ form.errors.title }}</div>
            </div>

            <div class="space-y-1">
              <label for="slug" class="text-xs font-bold text-muted uppercase tracking-wider">Slug (URL)</label>
              <input 
                id="slug"
                v-model="form.slug"
                type="text" 
                required
                class="w-full bg-surface border border-line rounded-xl px-4 py-2.5 text-sm text-ink placeholder-muted focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250"
                placeholder="tentang-kami"
              />
              <div v-if="form.errors.slug" class="text-xs text-danger font-semibold">{{ form.errors.slug }}</div>
            </div>

            <div class="space-y-1">
              <label for="meta_description" class="text-xs font-bold text-muted uppercase tracking-wider">Deskripsi SEO (Meta Description)</label>
              <textarea 
                id="meta_description"
                v-model="form.meta_description"
                rows="3"
                class="w-full bg-surface border border-line rounded-xl px-4 py-2.5 text-sm text-ink placeholder-muted focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250 resize-none"
                placeholder="Tulis deskripsi meta SEO..."
              ></textarea>
              <div v-if="form.errors.meta_description" class="text-xs text-danger font-semibold">{{ form.errors.meta_description }}</div>
            </div>

            <div class="pt-4 border-t border-line flex justify-end gap-3">
              <button 
                type="button" 
                @click="isModalOpen = false" 
                class="px-4 py-2 bg-subtle hover:bg-subtle text-sm font-semibold text-ink rounded-xl transition-colors cursor-pointer"
              >
                Batal
              </button>
              <button 
                type="submit" 
                :disabled="form.processing"
                class="inline-flex items-center px-4 py-2 bg-teal-700 hover:bg-teal-800 disabled:opacity-50 text-sm font-semibold text-white rounded-xl shadow-sm transition-all cursor-pointer"
              >
                <Save class="w-4 h-4 mr-1.5" />
                Simpan Halaman
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
