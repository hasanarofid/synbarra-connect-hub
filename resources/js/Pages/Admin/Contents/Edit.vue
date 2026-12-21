<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ChevronLeft, Save, Plus, X, Image as ImageIcon, FileText, Copy } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = defineProps({ content: Object, brands: Array, assets: Array, platforms: Object, statuses: Object });
const page = usePage();
const content = props.content;
const form = useForm({
  brand_id: content?.brand_id ?? '', title: content?.title ?? '', topic: content?.topic ?? '', product: content?.product ?? '',
  objective: content?.objective ?? '', pillar: content?.pillar ?? '', language: content?.language ?? 'id', tone: content?.tone ?? '',
  status: content?.status ?? 'draft', hook: content?.hook ?? '', caption: content?.caption ?? '', cta: content?.cta ?? '',
  hashtags: (content?.hashtags ?? []).join(', '), image_prompt: content?.image_prompt ?? '', video_script: content?.video_script ?? '',
  media_ids: (content?.media ?? []).map(asset => asset.id),
  publications: (content?.publications ?? []).map(p => ({ platform: p.platform, caption: p.caption ?? '', hashtags: (p.hashtags ?? []).join(', '), cta: p.cta ?? '' })),
});
const brand = computed(() => props.brands.find(item => item.id === Number(form.brand_id)));
const available = computed(() => props.assets.filter(asset => asset.brand_id === Number(form.brand_id)));
const selected = computed(() => form.media_ids.map(id => available.value.find(asset => asset.id === id)).filter(Boolean));
const newPlatform = ref('');
const assetSearch = ref('');
const filteredAssets = computed(() => available.value.filter(a => a.name.toLowerCase().includes(assetSearch.value.toLowerCase())));
const split = value => value.split(',').map(tag => tag.trim()).filter(Boolean);
const error = key => form.errors[key] || Object.entries(form.errors).find(([name]) => name.startsWith(key + '.'))?.[1];
function changeBrand() {
  form.media_ids = [];
  form.tone = '';
  form.pillar = '';
  form.hashtags = '';
  form.cta = '';
  form.publications = [];
}
function useGuideline() {
  if (!brand.value) return;
  form.tone = brand.value.tone_of_voice ?? '';
  form.hashtags = (brand.value.default_hashtags ?? []).join(', ');
  form.cta = brand.value.default_cta ?? '';
}
function addPlatform() {
  if (!newPlatform.value || form.publications.some(p => p.platform === newPlatform.value)) return;
  form.publications.push({ platform: newPlatform.value, caption: '', hashtags: '', cta: '' });
  newPlatform.value = '';
}
function submit() {
  form.transform(data => ({ ...data, hashtags: split(data.hashtags), publications: data.publications.map(p => ({ ...p, hashtags: split(p.hashtags) })) }));
  if (content) form.put(route('admin.contents.update', content.id), { preserveScroll: true });
  else form.post(route('admin.contents.store'));
}
const briefFields = [{ key: 'topic', label: 'Topik' }, { key: 'product', label: 'Produk / layanan' }, { key: 'objective', label: 'Objective' }, { key: 'tone', label: 'Tone of voice', max: 2000 }];
</script>

<template>
  <Head :title="content ? 'Edit konten' : 'Buat konten'" />
  <AdminLayout>
    <form class="space-y-6" @submit.prevent="submit">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex min-w-0 items-center gap-3"><Link :href="route('admin.contents.index')" aria-label="Kembali ke konten" class="rounded-xl border border-line bg-surface p-2.5 text-muted"><ChevronLeft class="h-5 w-5" /></Link><div><h2 class="text-2xl font-bold">{{ content ? 'Edit konten' : 'Buat konten' }}</h2><p class="mt-1 text-sm text-muted">Siapkan brief, caption, media dan variasi platform.</p></div></div>
        <PrimaryButton :disabled="form.processing || !brands.length" class="gap-2"><Save class="h-4 w-4" /> {{ form.processing ? 'Menyimpan...' : 'Simpan konten' }}</PrimaryButton>
      </div>
      <div v-if="!brands.length" class="rounded-xl border border-line bg-surface p-4 text-sm text-muted">Belum ada brand. Hubungi admin untuk menambahkan brand.</div>
      <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="min-w-0 space-y-5">
          <section class="space-y-5 rounded-2xl border border-line bg-surface p-5 sm:p-6">
            <h3 class="border-b border-line pb-3 font-bold">Brief konten</h3>
            <div><InputLabel for="title" value="Judul konten" /><TextInput id="title" v-model="form.title" required maxlength="180" placeholder="Judul ide atau konten" /><InputError :message="error('title')" /></div>
            <div class="grid gap-4 sm:grid-cols-2">
              <div v-for="field in briefFields" :key="field.key"><InputLabel :for="field.key" :value="field.label" /><TextInput :id="field.key" v-model="form[field.key]" :maxlength="field.max ?? 255" /><InputError :message="error(field.key)" /></div>
              <div><InputLabel for="pillar" value="Content pillar" /><TextInput id="pillar" v-model="form.pillar" list="brand-pillars" maxlength="255" /><datalist id="brand-pillars"><option v-for="pillar in brand?.content_pillars ?? []" :key="pillar" :value="pillar" /></datalist><InputError :message="error('pillar')" /></div>
              <div><InputLabel for="language" value="Bahasa" /><TextInput id="language" v-model="form.language" required maxlength="30" placeholder="id / en" /><InputError :message="error('language')" /></div>
            </div>
            <div><InputLabel for="hook" value="Hook" /><textarea id="hook" v-model="form.hook" rows="2" class="hub-field" maxlength="2000" /><InputError :message="error('hook')" /></div>
            <div><InputLabel for="caption" value="Caption utama" /><textarea id="caption" v-model="form.caption" rows="7" class="hub-field resize-y" maxlength="20000" placeholder="Tulis caption konten..." /><InputError :message="error('caption')" /></div>
            <div class="grid gap-4 sm:grid-cols-2"><div><InputLabel for="hashtags" value="Hashtags (pisahkan koma)" /><TextInput id="hashtags" v-model="form.hashtags" placeholder="#Synbarra, #Marketing" /><InputError :message="error('hashtags')" /></div><div><InputLabel for="cta" value="CTA" /><TextInput id="cta" v-model="form.cta" maxlength="1000" /><InputError :message="error('cta')" /></div></div>
          </section>
          <section class="space-y-4 rounded-2xl border border-line bg-surface p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2"><div><h3 class="font-bold">Variasi platform</h3><p class="mt-1 text-xs text-muted">Caption berbeda per platform. Belum merupakan jadwal publikasi.</p></div></div>
            <div class="flex flex-wrap gap-2"><select v-model="newPlatform" aria-label="Pilih platform" class="hub-field flex-1 min-w-32"><option value="">Pilih platform</option><option v-for="(label, key) in platforms" :key="key" :value="key" :disabled="form.publications.some(p => p.platform === key)">{{ label }}</option></select><button type="button" :disabled="!newPlatform" class="inline-flex items-center gap-2 rounded-xl border border-line px-3 py-2 text-sm font-semibold text-accent disabled:opacity-50" @click="addPlatform"><Plus class="h-4 w-4" /> Tambah</button></div>
            <InputError :message="error('publications')" />
            <div v-for="(variant, index) in form.publications" :key="variant.platform" class="space-y-3 rounded-xl border border-line p-4">
              <div class="flex flex-wrap items-center justify-between gap-2"><h4 class="font-semibold text-accent">{{ platforms[variant.platform] }}</h4><div class="flex gap-2"><button type="button" class="inline-flex items-center gap-1 rounded-lg bg-subtle px-2 py-1.5 text-xs text-muted" @click="Object.assign(variant, { caption: form.caption, hashtags: form.hashtags, cta: form.cta })"><Copy class="h-3 w-3" /> Salin dasar</button><button type="button" aria-label="Hapus variasi" class="p-1.5 text-danger" @click="form.publications.splice(index, 1)"><X class="h-4 w-4" /></button></div></div>
              <div><InputLabel :for="`variant-caption-${index}`" value="Caption platform" /><textarea :id="`variant-caption-${index}`" v-model="variant.caption" rows="4" maxlength="20000" class="hub-field" /><InputError :message="error(`publications.${index}.caption`)" /></div>
              <div class="grid gap-3 sm:grid-cols-2"><div><InputLabel :for="`variant-tags-${index}`" value="Hashtag" /><TextInput :id="`variant-tags-${index}`" v-model="variant.hashtags" /><InputError :message="error(`publications.${index}.hashtags`)" /></div><div><InputLabel :for="`variant-cta-${index}`" value="CTA" /><TextInput :id="`variant-cta-${index}`" v-model="variant.cta" maxlength="1000" /><InputError :message="error(`publications.${index}.cta`)" /></div></div>
            </div>
            <p v-if="!form.publications.length" class="rounded-xl bg-subtle p-4 text-sm text-muted">Belum ada variasi. Pilih platform untuk membuat caption khusus.</p>
          </section>
          <section class="grid gap-4 rounded-2xl border border-line bg-surface p-5 sm:grid-cols-2 sm:p-6"><div><InputLabel for="image_prompt" value="Image prompt" /><textarea id="image_prompt" v-model="form.image_prompt" rows="5" maxlength="10000" class="hub-field" /><InputError :message="error('image_prompt')" /></div><div><InputLabel for="video_script" value="Video script" /><textarea id="video_script" v-model="form.video_script" rows="5" maxlength="20000" class="hub-field" /><InputError :message="error('video_script')" /></div></section>
        </div>
        <div class="min-w-0 space-y-5">
          <section class="space-y-4 rounded-2xl border border-line bg-surface p-5"><h3 class="font-bold">Pengaturan konten</h3><div><InputLabel for="brand_id" value="Brand" /><select id="brand_id" v-model="form.brand_id" required :disabled="!!content" class="hub-field disabled:opacity-70" @change="changeBrand"><option value="">Pilih brand</option><option v-for="b in brands" :key="b.id" :value="b.id">{{ b.name }}</option></select><InputError :message="error('brand_id')" /></div><button v-if="brand" type="button" class="text-sm font-semibold text-accent hover:underline" @click="useGuideline">Terapkan guideline brand</button><div><InputLabel for="status" value="Status editorial" /><select id="status" v-model="form.status" class="hub-field"><option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option></select><InputError :message="error('status')" /></div><p class="text-xs text-muted">Approval dan publikasi belum aktif. Status ini hanya untuk pekerjaan editorial.</p></section>
          <section class="space-y-4 rounded-2xl border border-line bg-surface p-5"><div class="flex items-center justify-between gap-2"><h3 class="font-bold">Media terkait · {{ selected.length }}</h3><a v-if="page.props.auth.can.media" :href="route('admin.media.index')" target="_blank" rel="noopener" class="text-xs font-semibold text-accent">Buka library</a></div><p class="text-xs text-muted">Hanya aset dari brand yang dipilih. Simpan draft sebelum menambah media di library.</p><input v-model="assetSearch" aria-label="Cari media" class="hub-field" placeholder="Cari aset..." /><div class="max-h-72 space-y-2 overflow-y-auto"><label v-for="asset in filteredAssets" :key="asset.id" class="flex cursor-pointer items-center gap-3 rounded-xl border border-line p-2"><input v-model="form.media_ids" type="checkbox" :value="asset.id" class="rounded border-line text-teal-700 focus:ring-accent" /><img v-if="page.props.auth.can.media && asset.mime_type.startsWith('image/')" :src="route('admin.media.file', asset.id)" alt="" class="h-12 w-12 shrink-0 rounded-lg object-cover" loading="lazy" /><ImageIcon v-else class="h-5 w-5 shrink-0 text-accent" /><span class="min-w-0 break-words text-sm">{{ asset.name }}</span></label><p v-if="!filteredAssets.length" class="rounded-xl bg-subtle p-3 text-sm text-muted">{{ form.brand_id ? 'Tidak ada aset yang sesuai.' : 'Pilih brand terlebih dahulu.' }}</p></div><InputError :message="error('media_ids')" /></section>
          <section class="space-y-3 rounded-2xl border border-line bg-surface p-5"><h3 class="flex items-center gap-2 font-bold"><FileText class="h-4 w-4 text-accent" /> Preview caption</h3><div class="whitespace-pre-wrap break-words rounded-xl bg-subtle p-4 text-sm leading-relaxed"><p>{{ form.hook }}</p><p class="mt-2">{{ form.caption || 'Caption belum diisi.' }}</p><p v-if="form.cta" class="mt-3 font-semibold">{{ form.cta }}</p><p class="mt-2 text-accent">{{ split(form.hashtags).join(' ') }}</p></div></section>
        </div>
      </div>
    </form>
  </AdminLayout>
</template>