<script setup>
import { ref } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Save, ChevronLeft, Layout, Edit, Eye, Plus, Trash2 } from '@lucide/vue';

const props = defineProps({
  page: {
    type: Object,
    required: true
  }
});

const pageForm = useForm({
  title: props.page.title,
  slug: props.page.slug,
  meta_description: props.page.meta_description || '',
  is_active: props.page.is_active
});

const activeSectionId = ref(null);
const sectionForm = useForm({
  title: '',
  content: {},
  is_active: true
});

const selectSection = (section) => {
  activeSectionId.value = section.id;
  sectionForm.title = section.title || '';
  sectionForm.is_active = section.is_active;
  // Deep clone section content
  sectionForm.content = JSON.parse(JSON.stringify(section.content || {}));
};

const updatePage = () => {
  pageForm.put(route('admin.pages.update', props.page.id));
};

const updateSection = (sectionId) => {
  sectionForm.put(route('admin.pages.sections.update', [props.page.id, sectionId]), {
    preserveScroll: true,
    onSuccess: () => {
      // Keep section open
    }
  });
};

// Helpers for features & testimonials list additions/deletions
const addFeatureItem = () => {
  if (!sectionForm.content.items) sectionForm.content.items = [];
  sectionForm.content.items.push({ title: 'Fitur Baru', description: 'Deskripsi fitur...' });
};

const removeFeatureItem = (index) => {
  sectionForm.content.items.splice(index, 1);
};

const addTestimonialItem = () => {
  if (!sectionForm.content.items) sectionForm.content.items = [];
  sectionForm.content.items.push({ name: 'Nama Klien', role: 'Jabatan', comment: 'Komentar testimoni...' });
};

const removeTestimonialItem = (index) => {
  sectionForm.content.items.splice(index, 1);
};
</script>

<template>
  <Head :title="`Edit Halaman: ${page.title}`" />

  <AdminLayout>
    <div class="space-y-6 w-full min-w-0">
      <!-- Header -->
      <div class="flex items-center gap-4">
        <Link :href="route('admin.pages.index')" class="p-2 bg-surface border border-line hover:bg-subtle rounded-xl text-muted hover:text-ink transition-colors">
          <ChevronLeft class="w-5 h-5" />
        </Link>
        <div>
          <div class="flex items-center gap-2">
            <h2 class="text-3xl font-extrabold tracking-tight text-ink">{{ page.title }}</h2>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold" :class="page.is_active ? 'bg-emerald-500/10 text-success border border-emerald-500/20' : 'bg-subtle text-muted border border-line'">
              {{ page.is_active ? 'Aktif' : 'Non-aktif' }}
            </span>
          </div>
          <p class="text-sm text-muted mt-1">Kelola detail SEO halaman dan susunan section content.</p>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- SEO Details Panel -->
        <div class="lg:col-span-1 space-y-6">
          <form @submit.prevent="updatePage" class="bg-surface border border-line rounded-2xl p-6 shadow-sm space-y-4">
            <h3 class="text-base font-bold text-ink pb-3 border-b border-line">Detail Halaman (SEO)</h3>
            
            <div class="space-y-1">
              <label for="title" class="text-xs font-bold text-muted uppercase tracking-wider">Judul Halaman</label>
              <input 
                id="title"
                v-model="pageForm.title"
                type="text" 
                required
                class="w-full bg-subtle border border-line rounded-xl px-4 py-2.5 text-sm text-ink placeholder-muted focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250"
              />
            </div>

            <div class="space-y-1">
              <label for="slug" class="text-xs font-bold text-muted uppercase tracking-wider">Slug (URL)</label>
              <input 
                id="slug"
                v-model="pageForm.slug"
                type="text" 
                required
                class="w-full bg-subtle border border-line rounded-xl px-4 py-2.5 text-sm text-ink placeholder-muted focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250"
              />
            </div>

            <div class="space-y-1">
              <label for="meta_description" class="text-xs font-bold text-muted uppercase tracking-wider">Meta Description SEO</label>
              <textarea 
                id="meta_description"
                v-model="pageForm.meta_description"
                rows="4"
                class="w-full bg-subtle border border-line rounded-xl px-4 py-2.5 text-sm text-ink placeholder-muted focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250 resize-none"
              ></textarea>
            </div>

            <div class="flex items-center gap-2 py-2">
              <input 
                id="page_active"
                v-model="pageForm.is_active"
                type="checkbox" 
                class="w-4 h-4 rounded text-accent focus:ring-accent bg-subtle border-line"
              />
              <label for="page_active" class="text-sm font-semibold text-ink">Aktifkan Halaman Ini</label>
            </div>

            <button 
              type="submit" 
              :disabled="pageForm.processing"
              class="w-full inline-flex items-center justify-center px-4 py-2.5 bg-teal-700 hover:bg-teal-800 disabled:opacity-50 text-sm font-semibold text-white rounded-xl shadow-sm transition-all cursor-pointer"
            >
              <Save class="w-4 h-4 mr-1.5" />
              Simpan Metadata
            </button>
          </form>

          <!-- List of Sections -->
          <div class="bg-surface border border-line rounded-2xl p-6 shadow-sm space-y-4">
            <h3 class="text-base font-bold text-ink pb-3 border-b border-line">Daftar Bagian Halaman</h3>
            <div class="space-y-2">
              <button 
                v-for="section in page.sections" 
                :key="section.id"
                @click="selectSection(section)"
                :class="[
                  activeSectionId === section.id 
                    ? 'bg-accent-soft border-accent text-accent'
                    : 'bg-surface border-line text-ink hover:bg-subtle',
                  'w-full text-left px-4 py-3 rounded-xl border flex items-center justify-between transition-all'
                ]"
              >
                <div class="flex items-center gap-2">
                  <Layout class="w-4 h-4" />
                  <span class="text-sm font-semibold">{{ section.title }}</span>
                </div>
                <span class="text-xxs px-2 py-0.5 bg-subtle text-muted rounded border border-line uppercase tracking-wider font-bold">
                  {{ section.key }}
                </span>
              </button>
              <div v-if="page.sections.length === 0" class="text-center py-6 text-muted text-sm">
                Belum ada section di halaman ini.
              </div>
            </div>
          </div>
        </div>

        <!-- Section Content Editor Panel -->
        <div class="lg:col-span-2">
          <div v-if="activeSectionId" class="bg-surface border border-line rounded-2xl overflow-hidden shadow-sm">
            <!-- Header Editor -->
            <div class="px-6 py-4 bg-subtle border-b border-line flex items-center justify-between">
              <div>
                <h3 class="text-base font-bold text-ink">Edit Konten Bagian</h3>
                <p class="text-xs text-muted mt-0.5">Sesuaikan parameter konten untuk section di bawah.</p>
              </div>
              <span class="px-2.5 py-0.5 bg-emerald-500/10 text-success border border-emerald-500/20 rounded-full text-xs font-semibold" v-if="sectionForm.is_active">
                Aktif
              </span>
            </div>

            <!-- Content Form Editor -->
            <form @submit.prevent="updateSection(activeSectionId)" class="p-6 md:p-8 space-y-6">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1">
                  <label class="text-xs font-bold text-muted uppercase tracking-wider">Judul Section (Internal)</label>
                  <input 
                    v-model="sectionForm.title"
                    type="text" 
                    required
                    class="w-full bg-subtle border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250"
                  />
                </div>
                <div class="flex items-center gap-2 md:pt-6">
                  <input 
                    id="section_active"
                    v-model="sectionForm.is_active"
                    type="checkbox" 
                    class="w-4 h-4 rounded text-accent bg-subtle border-line focus:ring-accent focus:ring-offset-surface"
                  />
                  <label for="section_active" class="text-sm font-semibold text-ink">Tampilkan Bagian Ini di Web</label>
                </div>
              </div>

              <!-- Dynamic form fields depending on the key -->
              <div class="border-t border-line pt-6 space-y-4">
                <h4 class="text-sm font-bold text-ink">Konten Layout (JSON Fields)</h4>

                <!-- Hero Section Editor -->
                <div v-if="page.sections.find(s => s.id === activeSectionId)?.key === 'hero'" class="space-y-4">
                  <div class="space-y-1">
                    <label class="text-xs font-bold text-muted">Headline Utama</label>
                    <input 
                      v-model="sectionForm.content.headline"
                      type="text" 
                      class="w-full bg-subtle border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250"
                    />
                  </div>
                  <div class="space-y-1">
                    <label class="text-xs font-bold text-muted">Sub-headline</label>
                    <textarea 
                      v-model="sectionForm.content.subheadline"
                      rows="3"
                      class="w-full bg-subtle border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250 resize-none"
                    ></textarea>
                  </div>
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1">
                      <label class="text-xs font-bold text-muted">Teks Tombol (CTA)</label>
                      <input 
                        v-model="sectionForm.content.cta_text"
                        type="text" 
                        class="w-full bg-subtle border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250"
                      />
                    </div>
                    <div class="space-y-1">
                      <label class="text-xs font-bold text-muted">Link Tombol (URL CTA)</label>
                      <input 
                        v-model="sectionForm.content.cta_url"
                        type="text" 
                        class="w-full bg-subtle border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250"
                      />
                    </div>
                  </div>
                </div>

                <!-- Features Section Editor -->
                <div v-else-if="page.sections.find(s => s.id === activeSectionId)?.key === 'features'" class="space-y-6">
                  <div class="space-y-1">
                    <label class="text-xs font-bold text-muted">Judul Blok Fitur</label>
                    <input 
                      v-model="sectionForm.content.title"
                      type="text" 
                      class="w-full bg-subtle border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250"
                    />
                  </div>

                  <div class="space-y-3">
                    <div class="flex items-center justify-between">
                      <label class="text-xs font-bold text-muted uppercase tracking-wider">Item Fitur</label>
                      <button 
                        type="button" 
                        @click="addFeatureItem"
                        class="inline-flex items-center text-xs text-accent hover:text-accent font-semibold"
                      >
                        <Plus class="w-4 h-4 mr-1" /> Tambah Fitur
                      </button>
                    </div>

                    <div 
                      v-for="(item, idx) in sectionForm.content.items" 
                      :key="idx"
                      class="p-4 bg-subtle rounded-xl border border-line space-y-3 relative group"
                    >
                      <button 
                        type="button" 
                        @click="removeFeatureItem(idx)"
                        class="absolute top-2 right-2 p-1.5 text-muted hover:text-danger hover:bg-rose-500/10 rounded-lg opacity-0 group-hover:opacity-100 transition-opacity"
                        title="Hapus item"
                      >
                        <Trash2 class="w-4.5 h-4.5" />
                      </button>
                      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1">
                          <label class="text-xxs font-bold text-muted block mb-1">Nama Fitur</label>
                          <input 
                            v-model="item.title"
                            type="text" 
                            class="w-full bg-surface border border-line rounded-xl px-3 py-2 text-xs text-ink focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250"
                          />
                        </div>
                        <div class="space-y-1">
                          <label class="text-xxs font-bold text-muted block mb-1">Keterangan/Deskripsi</label>
                          <input 
                            v-model="item.description"
                            type="text" 
                            class="w-full bg-surface border border-line rounded-xl px-3 py-2 text-xs text-ink focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250"
                          />
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Testimonials Section Editor -->
                <div v-else-if="page.sections.find(s => s.id === activeSectionId)?.key === 'testimonials'" class="space-y-6">
                  <div class="space-y-1">
                    <label class="text-xs font-bold text-muted">Judul Blok Testimoni</label>
                    <input 
                      v-model="sectionForm.content.title"
                      type="text" 
                      class="w-full bg-subtle border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250"
                    />
                  </div>

                  <div class="space-y-3">
                    <div class="flex items-center justify-between">
                      <label class="text-xs font-bold text-muted uppercase tracking-wider">Item Testimoni</label>
                      <button 
                        type="button" 
                        @click="addTestimonialItem"
                        class="inline-flex items-center text-xs text-accent hover:text-accent font-semibold"
                      >
                        <Plus class="w-4 h-4 mr-1" /> Tambah Testimoni
                      </button>
                    </div>

                    <div 
                      v-for="(item, idx) in sectionForm.content.items" 
                      :key="idx"
                      class="p-4 bg-subtle rounded-xl border border-line space-y-3 relative group"
                    >
                      <button 
                        type="button" 
                        @click="removeTestimonialItem(idx)"
                        class="absolute top-2 right-2 p-1.5 text-muted hover:text-danger hover:bg-rose-500/10 rounded-lg opacity-0 group-hover:opacity-100 transition-opacity"
                        title="Hapus item"
                      >
                        <Trash2 class="w-4.5 h-4.5" />
                      </button>
                      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1">
                          <label class="text-xxs font-bold text-muted block mb-1">Nama Pengirim</label>
                          <input 
                            v-model="item.name"
                            type="text" 
                            class="w-full bg-surface border border-line rounded-xl px-3 py-2 text-xs text-ink focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250"
                          />
                        </div>
                        <div class="space-y-1">
                          <label class="text-xxs font-bold text-muted block mb-1">Jabatan / Perusahaan</label>
                          <input 
                            v-model="item.role"
                            type="text" 
                            class="w-full bg-surface border border-line rounded-xl px-3 py-2 text-xs text-ink focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250"
                          />
                        </div>
                      </div>
                      <div class="space-y-1">
                        <label class="text-xxs font-bold text-muted block mb-1">Komentar / Ulasan</label>
                        <textarea 
                          v-model="item.comment"
                          rows="2"
                          class="w-full bg-surface border border-line rounded-xl px-3 py-2 text-xs text-ink focus:outline-none focus:border-accent focus:ring-2 focus:ring-accent transition-all duration-250 resize-none"
                        ></textarea>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Generic JSON Editor for other keys -->
                <div v-else class="space-y-2">
                  <label class="text-xs font-bold text-muted">Objek Data Konten (Generic JSON)</label>
                  <p class="text-xs text-muted">Masukkan parameter data dalam format key-value JSON valid.</p>
                  <textarea 
                    :value="JSON.stringify(sectionForm.content, null, 2)"
                    @input="e => {
                      try {
                        sectionForm.content = JSON.parse(e.target.value);
                      } catch (err) {
                        // ignore syntax errors during typing
                      }
                    }"
                    rows="8"
                    class="w-full bg-subtle border border-line rounded-xl px-4 py-2.5 text-xs text-ink font-mono focus:outline-none focus:border-accent"
                  ></textarea>
                </div>
              </div>

              <!-- Action Footer -->
              <div class="pt-6 border-t border-line flex justify-end">
                <button 
                  type="submit" 
                  :disabled="sectionForm.processing"
                  class="inline-flex items-center px-4 py-2.5 bg-teal-700 hover:bg-teal-800 disabled:opacity-50 text-sm font-semibold text-white rounded-xl shadow-sm transition-all cursor-pointer"
                >
                  <Save class="w-4.5 h-4.5 mr-1.5" />
                  Simpan Bagian
                </button>
              </div>
            </form>
          </div>

          <!-- Empty Editor State -->
          <div v-else class="h-full bg-surface border border-line border-dashed rounded-2xl flex flex-col items-center justify-center p-12 text-center text-muted">
            <Layout class="w-12 h-12 mb-3 text-muted" />
            <h3 class="text-sm font-bold text-muted">Pilih Bagian Halaman</h3>
            <p class="text-xs text-muted mt-1 max-w-xs">Silakan pilih salah satu bagian di menu sebelah kiri untuk mengedit isinya secara visual.</p>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
