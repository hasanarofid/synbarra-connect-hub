<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Sparkles, Save, AlertTriangle, CheckCircle2, Settings2 } from '@lucide/vue';
import axios from 'axios';
import { computed, ref, watch } from 'vue';

const props = defineProps({
  brands: Array,
  providers: Array,
  platforms: Object,
});

const defaultProvider = props.providers.find(p => p.configured)?.key ?? props.providers[0]?.key ?? 'gemini';

const brief = ref({
  brand_id: props.brands[0]?.id ?? '',
  provider: defaultProvider,
  topic: '',
  product: '',
  objective: '',
  pillar: '',
  language: 'id',
  tone: props.brands[0]?.tone_of_voice ?? '',
  platforms: ['instagram', 'linkedin'],
  notes: '',
});

const selectedBrand = computed(() => props.brands.find(b => b.id === Number(brief.value.brand_id)) ?? null);
const selectedProvider = computed(() => props.providers.find(p => p.key === brief.value.provider) ?? null);

watch(() => brief.value.brand_id, () => {
  if (selectedBrand.value) {
    brief.value.tone = selectedBrand.value.tone_of_voice ?? '';
    brief.value.pillar = selectedBrand.value.content_pillars?.[0] ?? '';
  }
});

const generating = ref(false);
const aiError = ref('');
const hasResult = ref(false);

const draftForm = useForm({
  brand_id: brief.value.brand_id,
  title: '',
  topic: '',
  product: '',
  objective: '',
  pillar: '',
  language: 'id',
  tone: '',
  hook: '',
  caption: '',
  hashtags: [],
  cta: '',
  image_prompt: '',
  video_script: '',
  publications: [],
});

const hashtagsText = computed({
  get: () => draftForm.hashtags.join(', '),
  set: val => {
    draftForm.hashtags = val.split(/[\s,]+/).map(s => s.trim()).filter(Boolean);
  },
});

const togglePlatform = key => {
  const idx = brief.value.platforms.indexOf(key);
  if (idx >= 0) {
    if (brief.value.platforms.length > 1) brief.value.platforms.splice(idx, 1);
  } else {
    brief.value.platforms.push(key);
  }
};

const generateContent = async () => {
  aiError.value = '';
  if (!brief.value.brand_id || !brief.value.topic.trim()) {
    aiError.value = 'Pilih brand dan isi topik konten terlebih dahulu.';
    return;
  }

  generating.value = true;
  try {
    const { data } = await axios.post(route('admin.ai-generator.generate'), brief.value);
    const g = data.generated;

    draftForm.brand_id = brief.value.brand_id;
    draftForm.title = g.title ?? '';
    draftForm.topic = brief.value.topic;
    draftForm.product = brief.value.product;
    draftForm.objective = brief.value.objective;
    draftForm.pillar = brief.value.pillar;
    draftForm.language = brief.value.language;
    draftForm.tone = brief.value.tone;
    draftForm.hook = g.hook ?? '';
    draftForm.caption = g.caption ?? '';
    draftForm.hashtags = g.hashtags ?? [];
    draftForm.cta = g.cta ?? '';
    draftForm.image_prompt = g.image_prompt ?? '';
    draftForm.video_script = g.video_script ?? '';
    draftForm.publications = brief.value.platforms.map(platform => ({
      platform,
      caption: g.variants?.[platform]?.caption ?? g.caption ?? '',
      hashtags: g.variants?.[platform]?.hashtags ?? g.hashtags ?? [],
      cta: g.variants?.[platform]?.cta ?? g.cta ?? '',
    }));

    hasResult.value = true;
  } catch (err) {
    aiError.value = err.response?.data?.message || 'Gagal menghubungi layanan AI. Input Anda tetap aman.';
  } finally {
    generating.value = false;
  }
};

const saveDraft = () => {
  draftForm.post(route('admin.ai-generator.save-draft'));
};
</script>

<template>
  <Head title="AI Generator" />
  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 class="text-2xl font-bold">AI Content Generator</h2>
          <p class="mt-1 text-sm text-muted">Generate ide, caption, prompt visual, skrip video, dan varian platform sesuai guideline brand.</p>
        </div>
        <Link :href="route('admin.integrations.index')" class="inline-flex items-center gap-2 rounded-xl border border-line bg-surface px-4 py-2.5 text-sm font-semibold text-ink hover:bg-subtle">
          <Settings2 class="h-4 w-4 text-accent" /> Kelola API Key
        </Link>
      </div>

      <div v-if="aiError" class="flex items-start gap-3 rounded-2xl border border-danger/30 bg-danger/10 p-4 text-sm text-danger">
        <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0" />
        <div>
          <p class="font-semibold">Proses AI gagal</p>
          <p class="mt-0.5">{{ aiError }}</p>
        </div>
      </div>

      <div class="grid gap-6 xl:grid-cols-[420px_1fr]">
        <!-- Brief Form -->
        <section class="space-y-4 rounded-2xl border border-line bg-surface p-5 shadow-sm">
          <h3 class="text-base font-bold">Brief Konten</h3>

          <div>
            <InputLabel for="ai-brand" value="Brand" />
            <select id="ai-brand" v-model="brief.brand_id" class="hub-field mt-1">
              <option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option>
            </select>
          </div>

          <div>
            <InputLabel for="ai-provider" value="AI Provider" />
            <select id="ai-provider" v-model="brief.provider" class="hub-field mt-1">
              <option v-for="p in providers" :key="p.key" :value="p.key">
                {{ p.name }} ({{ p.model }}) — {{ p.configured ? (p.source === 'database' ? 'DB Key' : 'Server Env') : 'Belum dikonfigurasi' }}
              </option>
            </select>
            <p v-if="selectedProvider && !selectedProvider.configured" class="mt-1.5 text-xs text-danger">
              Provider ini belum punya API key. Atur di <Link :href="route('admin.integrations.index')" class="underline">Integrations</Link>.
            </p>
            <p v-else-if="selectedProvider" class="mt-1.5 flex items-center gap-1 text-xs text-accent">
              <CheckCircle2 class="h-3.5 w-3.5" /> Siap digunakan ({{ selectedProvider.source === 'database' ? 'Credential DB' : 'Env Server' }})
            </p>
          </div>

          <div>
            <InputLabel for="ai-topic" value="Topik Utama *" />
            <input id="ai-topic" v-model="brief.topic" type="text" class="hub-field mt-1" placeholder="Contoh: Tips mengelola invoice otomatis untuk UMKM" />
          </div>

          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <InputLabel for="ai-product" value="Produk / Layanan" />
              <input id="ai-product" v-model="brief.product" type="text" class="hub-field mt-1" placeholder="Opsional" />
            </div>
            <div>
              <InputLabel for="ai-objective" value="Objective" />
              <input id="ai-objective" v-model="brief.objective" type="text" class="hub-field mt-1" placeholder="Awareness / Leads" />
            </div>
          </div>

          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <InputLabel for="ai-pillar" value="Content Pillar" />
              <input id="ai-pillar" v-model="brief.pillar" type="text" class="hub-field mt-1" :placeholder="selectedBrand?.content_pillars?.[0] || 'Edukasi / Promo'" />
            </div>
            <div>
              <InputLabel for="ai-language" value="Bahasa" />
              <select id="ai-language" v-model="brief.language" class="hub-field mt-1">
                <option value="id">Bahasa Indonesia</option>
                <option value="en">English</option>
              </select>
            </div>
          </div>

          <div>
            <InputLabel for="ai-tone" value="Tone of Voice" />
            <input id="ai-tone" v-model="brief.tone" type="text" class="hub-field mt-1" placeholder="Profesional, santai, solutif" />
          </div>

          <div>
            <InputLabel value="Target Platform" />
            <div class="mt-2 flex flex-wrap gap-2">
              <button
                v-for="(label, key) in platforms"
                :key="key"
                type="button"
                @click="togglePlatform(key)"
                :class="brief.platforms.includes(key) ? 'border-accent bg-accent-soft text-accent' : 'border-line bg-subtle text-muted'"
                class="rounded-xl border px-3 py-1.5 text-xs font-semibold transition"
              >
                {{ label }}
              </button>
            </div>
          </div>

          <div>
            <InputLabel for="ai-notes" value="Catatan Tambahan" />
            <textarea id="ai-notes" v-model="brief.notes" rows="2" class="hub-field mt-1" placeholder="Target audiens khusus, promo, atau larangan kata..."></textarea>
          </div>

          <PrimaryButton class="w-full justify-center gap-2 py-3" :disabled="generating" @click="generateContent">
            <Sparkles class="h-4 w-4" />
            {{ generating ? 'Sedang generate...' : 'Generate Konten AI' }}
          </PrimaryButton>
        </section>

        <!-- Result & Save Draft -->
        <section class="space-y-5 rounded-2xl border border-line bg-surface p-5 shadow-sm">
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
            <div>
              <h3 class="text-base font-bold">Hasil & Preview Draft</h3>
              <p class="text-xs text-muted">Edit hasil sebelum disimpan sebagai draft di Content Studio.</p>
            </div>
            <PrimaryButton v-if="hasResult" class="gap-2" :disabled="draftForm.processing" @click="saveDraft">
              <Save class="h-4 w-4" />
              {{ draftForm.processing ? 'Menyimpan...' : 'Simpan sebagai Draft' }}
            </PrimaryButton>
          </div>

          <div v-if="!hasResult" class="flex min-h-[360px] flex-col items-center justify-center rounded-xl border border-dashed border-line bg-subtle/40 p-8 text-center">
            <Sparkles class="h-10 w-10 text-accent/70" />
            <p class="mt-3 font-semibold text-ink">Belum ada output AI</p>
            <p class="mt-1 max-w-md text-sm text-muted">Isi brief di sebelah kiri dan klik "Generate Konten AI". Hasil akan muncul di sini dan bisa diedit sebelum disimpan ke database.</p>
          </div>

          <div v-else class="space-y-4">
            <div>
              <InputLabel for="res-title" value="Judul Internal" />
              <input id="res-title" v-model="draftForm.title" type="text" class="hub-field mt-1" />
              <InputError :message="draftForm.errors.title" />
            </div>

            <div>
              <InputLabel for="res-hook" value="Hook" />
              <input id="res-hook" v-model="draftForm.hook" type="text" class="hub-field mt-1" />
            </div>

            <div>
              <InputLabel for="res-caption" value="Caption Utama" />
              <textarea id="res-caption" v-model="draftForm.caption" rows="4" class="hub-field mt-1"></textarea>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
              <div>
                <InputLabel for="res-hashtags" value="Hashtags (pisah koma/spasi)" />
                <input id="res-hashtags" v-model="hashtagsText" type="text" class="hub-field mt-1" />
              </div>
              <div>
                <InputLabel for="res-cta" value="Call to Action (CTA)" />
                <input id="res-cta" v-model="draftForm.cta" type="text" class="hub-field mt-1" />
              </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
              <div>
                <InputLabel for="res-img" value="Image Prompt" />
                <textarea id="res-img" v-model="draftForm.image_prompt" rows="3" class="hub-field mt-1"></textarea>
              </div>
              <div>
                <InputLabel for="res-vid" value="Video Script" />
                <textarea id="res-vid" v-model="draftForm.video_script" rows="3" class="hub-field mt-1"></textarea>
              </div>
            </div>

            <div class="space-y-3 border-t border-line pt-4">
              <h4 class="text-sm font-bold">Varian per Platform</h4>
              <div class="grid gap-4 lg:grid-cols-2">
                <div v-for="pub in draftForm.publications" :key="pub.platform" class="space-y-2 rounded-xl border border-line bg-subtle/40 p-4">
                  <p class="text-xs font-bold uppercase tracking-wider text-accent">{{ platforms[pub.platform] || pub.platform }}</p>
                  <textarea v-model="pub.caption" rows="3" class="hub-field text-sm" placeholder="Caption platform"></textarea>
                  <input v-model="pub.cta" type="text" class="hub-field text-sm" placeholder="CTA platform" />
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>
    </div>
  </AdminLayout>
</template>
