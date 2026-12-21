<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft, Save } from '@lucide/vue';
import { ref, onBeforeUnmount } from 'vue';

const props = defineProps({ brand: { type: Object, default: null }, logoUrl: { type: String, default: null } });
const form = useForm({
  name: props.brand?.name ?? '', slug: props.brand?.slug ?? '', website: props.brand?.website ?? '',
  description: props.brand?.description ?? '', tone_of_voice: props.brand?.tone_of_voice ?? '',
  target_audience: props.brand?.target_audience ?? '', default_cta: props.brand?.default_cta ?? '',
  colors: (props.brand?.colors ?? []).join(', '), content_pillars: (props.brand?.content_pillars ?? []).join('\n'),
  default_hashtags: (props.brand?.default_hashtags ?? []).join(', '), logo: null,
});
const preview = ref(props.logoUrl);
let objectUrl;
function selectLogo(event) {
  if (objectUrl) URL.revokeObjectURL(objectUrl);
  form.logo = event.target.files[0] ?? null;
  objectUrl = form.logo ? URL.createObjectURL(form.logo) : null;
  preview.value = objectUrl || props.logoUrl;
}
onBeforeUnmount(() => { if (objectUrl) URL.revokeObjectURL(objectUrl); });
const split = (value, separator) => value.split(separator).map(item => item.trim()).filter(Boolean);
function submit() {
  form.transform(data => ({ ...data, _method: props.brand ? 'PUT' : 'POST', colors: split(data.colors, ','), content_pillars: split(data.content_pillars, '\n'), default_hashtags: split(data.default_hashtags, ',') }))
      .post(props.brand ? route('admin.brands.update', props.brand.id) : route('admin.brands.store'), { forceFormData: true, preserveScroll: true });
}
const guidance = [
  { key: 'tone_of_voice', label: 'Tone of voice', placeholder: 'Gaya komunikasi brand' },
  { key: 'target_audience', label: 'Target audience', placeholder: 'Siapa audiens utama?' },
  { key: 'content_pillars', label: 'Content pillars (satu per baris)', placeholder: 'Edukasi\nProblem solving' },
  { key: 'default_cta', label: 'CTA default', placeholder: 'Ajakan tindakan' },
];
</script>

<template>
  <Head :title="brand ? 'Edit brand' : 'Brand baru'" />
  <AdminLayout>
    <form class="space-y-6" @submit.prevent="submit">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3"><Link :href="route('admin.brands.index')" aria-label="Kembali ke brands" class="rounded-xl border border-line bg-surface p-2.5 text-muted"><ChevronLeft class="h-5 w-5" /></Link><div><h2 class="text-2xl font-bold">{{ brand ? 'Edit brand' : 'Brand baru' }}</h2><p class="mt-1 text-sm text-muted">Identitas dan panduan konten brand.</p></div></div>
        <PrimaryButton :disabled="form.processing" class="gap-2"><Save class="h-4 w-4" /> {{ form.processing ? 'Menyimpan...' : 'Simpan brand' }}</PrimaryButton>
      </div>
      <div class="grid gap-5 xl:grid-cols-2 items-stretch">
        <section class="min-w-0 space-y-5 rounded-2xl border border-line bg-surface p-5 sm:p-6">
          <h3 class="font-bold border-b border-line pb-3">Identitas brand</h3>
          <div class="grid gap-4 sm:grid-cols-2">
            <div><InputLabel for="name" value="Nama brand" /><TextInput id="name" v-model="form.name" required maxlength="100" @input="!brand && (form.slug = form.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, ''))" /><InputError :message="form.errors.name" /></div>
            <div><InputLabel for="slug" value="Slug" /><TextInput id="slug" v-model="form.slug" required maxlength="120" /><InputError :message="form.errors.slug" /></div>
          </div>
          <div><InputLabel for="website" value="Website" /><TextInput id="website" v-model="form.website" type="url" placeholder="https://" /><InputError :message="form.errors.website" /></div>
          <div><InputLabel for="description" value="Deskripsi" /><textarea id="description" v-model="form.description" rows="4" class="hub-field" /><InputError :message="form.errors.description" /></div>
          <div><InputLabel for="logo" value="Logo brand" /><div class="flex flex-wrap items-center gap-4 rounded-xl border border-line bg-subtle p-4"><img v-if="preview" :src="preview" alt="Preview logo" class="h-20 max-w-full rounded-lg bg-white object-contain p-2" /><input id="logo" type="file" accept="image/png,image/jpeg,image/webp" class="min-w-0 max-w-full text-sm text-muted" @change="selectLogo" /></div><p class="mt-1 text-xs text-muted">PNG, JPG, WEBP · maksimal 2 MB.</p><InputError :message="form.errors.logo" /></div>
          <div><InputLabel for="colors" value="Warna brand (HEX, pisahkan koma)" /><TextInput id="colors" v-model="form.colors" placeholder="#0D9488, #7C3AED" /><div class="mt-2 flex flex-wrap gap-2"><span v-for="(color, index) in split(form.colors, ',').filter(value => /^#[0-9a-f]{6}$/i.test(value))" :key="index" class="h-7 w-7 rounded-lg border border-line" :style="{backgroundColor: color}" :title="color" /></div><InputError :message="form.errors.colors || Object.entries(form.errors).find(([key]) => key.startsWith('colors.'))?.[1]" /></div>
        </section>
        <section class="min-w-0 space-y-5 rounded-2xl border border-line bg-surface p-5 sm:p-6">
          <h3 class="font-bold border-b border-line pb-3">Brand guideline</h3>
          <div v-for="field in guidance" :key="field.key"><InputLabel :for="field.key" :value="field.label" /><textarea :id="field.key" v-model="form[field.key]" rows="3" :placeholder="field.placeholder" class="hub-field" /><InputError :message="form.errors[field.key] || Object.entries(form.errors).find(([key]) => key.startsWith(field.key + '.'))?.[1]" /></div>
          <div><InputLabel for="default_hashtags" value="Hashtags default (pisahkan koma)" /><TextInput id="default_hashtags" v-model="form.default_hashtags" placeholder="#Brand, #Marketing" /><InputError :message="form.errors.default_hashtags || Object.entries(form.errors).find(([key]) => key.startsWith('default_hashtags.'))?.[1]" /></div>
        </section>
      </div>
    </form>
  </AdminLayout>
</template>