<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, Link, useForm, router, usePage } from '@inertiajs/vue3';
import { Upload, FileText, Video, Download, Edit2, Trash2, Search } from '@lucide/vue';
import { reactive, ref } from 'vue';

const props = defineProps({ assets: Object, brands: Array, filters: Object, uploadLimit: Number });
const page = usePage();
const filter = reactive({ search: props.filters.search ?? '', brand: props.filters.brand ?? '', type: props.filters.type ?? '' });
const apply = () => router.get(route('admin.media.index'), filter, { preserveState: true, replace: true });
const open = ref(false);
const editing = ref(null);
const form = useForm({ name: '', brand_id: '', tags: '', file: null });
const preview = ref(null);
const formatSize = bytes => bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.ceil(bytes / 1024)} KB`;
const error = key => form.errors[key] || Object.entries(form.errors).find(([name]) => name.startsWith(key + '.'))?.[1];
function edit(asset = null) {
  editing.value = asset;
  form.reset(); form.clearErrors();
  form.name = asset?.name ?? '';
  form.brand_id = asset?.brand_id ?? (filter.brand || props.brands[0]?.id || '');
  form.tags = (asset?.tags ?? []).join(', ');
  open.value = true;
}
function selectFile(event) {
  form.file = event.target.files[0] ?? null;
  form.clearErrors('file');
  if (form.file && form.file.size > props.uploadLimit) form.setError('file', `Ukuran file melebihi batas server ${formatSize(props.uploadLimit)}.`);
  if (form.file && !form.name) form.name = form.file.name.slice(0, 150);
}
function submit() {
  if (!editing.value && form.file?.size > props.uploadLimit) return;
  form.transform(data => ({ ...data, tags: data.tags.split(',').map(s => s.trim()).filter(Boolean) }));
  const options = { preserveScroll: true, onSuccess: () => { open.value = false; form.reset(); } };
  if (editing.value) form.put(route('admin.media.update', editing.value.id), options);
  else form.post(route('admin.media.store'), { ...options, forceFormData: true });
}
function remove(asset) {
  if (confirm(`Hapus media ${asset.name}?`)) router.delete(route('admin.media.destroy', asset.id), { preserveScroll: true });
}
</script>

<template>
  <Head title="Media Library" />
  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4"><div><h2 class="text-2xl font-bold">Media Library</h2><p class="mt-1 text-sm text-muted">Aset gambar, video dan dokumen privat per brand.</p></div><PrimaryButton :disabled="!brands.length" class="gap-2" @click="edit()"><Upload class="h-4 w-4" /> Upload media</PrimaryButton></div>
      <form class="grid gap-3 rounded-2xl border border-line bg-surface p-4 sm:grid-cols-2 xl:grid-cols-[2fr_1fr_1fr_auto]" @submit.prevent="apply"><input v-model="filter.search" class="hub-field" aria-label="Cari media" placeholder="Cari nama atau tag..." /><select v-model="filter.brand" aria-label="Filter brand" class="hub-field" @change="apply"><option value="">Semua brand</option><option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option></select><select v-model="filter.type" aria-label="Filter jenis" class="hub-field" @change="apply"><option value="">Semua jenis</option><option value="image">Gambar</option><option value="video">Video</option><option value="pdf">PDF</option></select><button class="inline-flex items-center justify-center gap-2 rounded-xl border border-line bg-subtle px-4 py-3 text-sm font-semibold"><Search class="h-4 w-4" /> Cari</button></form>
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
        <article v-for="asset in assets.data" :key="asset.id" class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
          <button type="button" class="flex aspect-[4/3] w-full items-center justify-center overflow-hidden bg-subtle" :aria-label="`Preview ${asset.name}`" @click="preview = asset"><img v-if="asset.mime_type.startsWith('image/')" :src="route('admin.media.file', asset.id)" :alt="asset.name" class="h-full w-full object-contain" loading="lazy" /><Video v-else-if="asset.mime_type === 'video/mp4'" class="h-12 w-12 text-violet-ink" /><FileText v-else class="h-12 w-12 text-accent" /></button>
          <div class="flex flex-1 flex-col gap-2 p-4"><p class="text-xs font-semibold text-accent">{{ asset.brand.name }}</p><h3 class="truncate font-semibold" :title="asset.name">{{ asset.name }}</h3><p class="text-xs text-muted">{{ formatSize(asset.size_bytes) }} <span v-if="asset.width">· {{ asset.width }} × {{ asset.height }}</span> · {{ asset.mime_type.split('/')[1].toUpperCase() }}</p><div class="flex flex-wrap gap-1"><span v-for="tag in asset.tags || []" :key="tag" class="max-w-full break-all rounded-md bg-subtle px-2 py-1 text-xs text-muted">{{ tag }}</span></div><button type="button" class="w-fit text-xs text-muted hover:text-accent" @click="preview = asset">Digunakan pada {{ asset.contents_count }} konten</button><div class="mt-auto flex justify-end gap-1 border-t border-line pt-3"><a :href="route('admin.media.file', { media: asset.id, download: 1 })" aria-label="Unduh media" class="rounded-lg p-2 text-accent hover:bg-accent-soft"><Download class="h-4 w-4" /></a><button type="button" aria-label="Edit media" class="rounded-lg p-2 text-accent hover:bg-accent-soft" @click="edit(asset)"><Edit2 class="h-4 w-4" /></button><button type="button" :disabled="asset.contents_count > 0" :title="asset.contents_count ? 'Media sedang digunakan' : 'Hapus media'" aria-label="Hapus media" class="rounded-lg p-2 text-danger disabled:opacity-40" @click="remove(asset)"><Trash2 class="h-4 w-4" /></button></div></div>
        </article>
      </div>
      <div v-if="!assets.data.length" class="rounded-2xl border border-line bg-surface p-12 text-center"><Upload class="mx-auto mb-3 h-8 w-8 text-accent" /><p class="font-semibold">Belum ada media</p><p class="mt-2 text-sm text-muted">{{ brands.length ? 'Unggah aset brand atau ubah filter pencarian.' : 'Tambahkan brand terlebih dahulu.' }}</p></div>
      <Pagination :paginator="assets" />
      <Modal :show="open" max-width="lg" @close="open = false"><form class="space-y-5 p-5 sm:p-6" @submit.prevent="submit"><h3 class="text-lg font-bold">{{ editing ? 'Edit informasi media' : 'Upload media' }}</h3><div><InputLabel for="media-brand" value="Brand" /><select id="media-brand" v-model="form.brand_id" required :disabled="!!editing" class="hub-field"><option value="">Pilih brand</option><option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option></select><InputError :message="error('brand_id')" /></div><div v-if="!editing"><InputLabel for="media-file" value="File" /><input id="media-file" type="file" required accept="image/png,image/jpeg,image/webp,video/mp4,application/pdf" class="block w-full max-w-full rounded-xl border border-line bg-subtle p-3 text-sm" @change="selectFile" /><p class="mt-2 text-xs text-muted">PNG, JPG, WEBP, MP4, PDF · Maksimal {{ formatSize(uploadLimit) }} pada server ini.</p><InputError :message="error('file')" /></div><div><InputLabel for="media-name" value="Nama media" /><TextInput id="media-name" v-model="form.name" required maxlength="150" /><InputError :message="error('name')" /></div><div><InputLabel for="media-tags" value="Tags (pisahkan koma)" /><TextInput id="media-tags" v-model="form.tags" /><InputError :message="error('tags')" /></div><div v-if="form.progress" class="text-xs text-muted">Upload {{ form.progress.percentage }}%</div><div class="flex justify-end gap-2 border-t border-line pt-4"><SecondaryButton :disabled="form.processing" @click="open = false">Batal</SecondaryButton><PrimaryButton :disabled="form.processing || !!form.errors.file">{{ form.processing ? 'Menyimpan...' : 'Simpan media' }}</PrimaryButton></div></form></Modal>
      <Modal :show="!!preview" max-width="2xl" @close="preview = null"><div v-if="preview" class="space-y-4 p-5 sm:p-6"><h3 class="break-words text-lg font-bold">{{ preview.name }}</h3><img v-if="preview.mime_type.startsWith('image/')" :src="route('admin.media.file', preview.id)" :alt="preview.name" class="max-h-[55vh] w-full rounded-xl bg-subtle object-contain" /><video v-else-if="preview.mime_type === 'video/mp4'" :src="route('admin.media.file', preview.id)" controls class="max-h-[55vh] w-full rounded-xl bg-subtle" /><a v-else :href="route('admin.media.file', preview.id)" target="_blank" rel="noopener" class="block rounded-xl bg-subtle p-5 text-center text-accent">Buka preview PDF</a><p class="break-all text-xs text-muted">{{ preview.original_name }} · {{ formatSize(preview.size_bytes) }}</p><div class="space-y-2"><h4 class="font-semibold">Penggunaan konten</h4><div v-for="content in preview.contents" :key="content.id" class="text-sm"><Link v-if="page.props.auth.can.contents" :href="route('admin.contents.edit', content.id)" class="text-accent hover:underline">{{ content.title }}</Link><span v-else>{{ content.title }}</span></div><p v-if="!preview.contents.length" class="text-sm text-muted">Belum digunakan.</p></div><div class="flex justify-end"><SecondaryButton @click="preview = null">Tutup</SecondaryButton></div></div></Modal>
    </div>
  </AdminLayout>
</template>