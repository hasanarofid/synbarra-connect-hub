<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { KeyRound, ExternalLink, ShieldCheck, Settings2 } from '@lucide/vue';
import { ref } from 'vue';

defineProps({ providers: Array });
const current = ref(null);
const form = useForm({ client_id: '', client_secret: '', api_key: '', model: '' });

function configure(provider) {
  form.reset(); form.clearErrors();
  form.client_id = provider.client_id ?? '';
  form.model = provider.model ?? '';
  current.value = provider;
}
function close() {
  if (form.processing) return;
  form.reset(); form.clearErrors(); current.value = null;
}
function save() {
  const isOAuth = current.value.type === 'oauth';
  form.transform(data => isOAuth ? { client_id: data.client_id, client_secret: data.client_secret } : { api_key: data.api_key, model: data.model })
    .put(route('admin.integrations.update', current.value.key), {
      preserveScroll: true,
      onSuccess: () => { current.value = null; },
      onFinish: () => form.reset('client_secret', 'api_key'),
    });
}
function remove(provider) {
  if (confirm(`Hapus credential lokal ${provider.name}? Ini tidak mencabut akses pada provider.`)) router.delete(route('admin.integrations.destroy', provider.key), { preserveScroll: true });
}
</script>

<template>
  <Head title="Integrations" />
  <AdminLayout>
    <div class="space-y-6">
      <div><h2 class="text-2xl font-bold">Integrations</h2><p class="mt-1 text-sm text-muted">Kelola credential aplikasi sosial dan AI untuk organisasi Anda.</p></div>
      <div class="flex gap-3 rounded-2xl border border-line bg-surface p-4"><ShieldCheck class="h-6 w-6 shrink-0 text-accent" /><div><p class="font-semibold">Penyimpanan terenkripsi</p><p class="mt-1 text-sm text-muted">Key dan secret tidak ditampilkan kembali. Menyimpan credential tidak menghubungkan akun atau mengaktifkan AI. OAuth, verifikasi dan generator menyusul pada fase integrasi.</p></div></div>
      <section v-for="group in [{ type: 'oauth', name: 'Social media' }, { type: 'ai', name: 'AI providers' }]" :key="group.type" class="space-y-3">
        <h3 class="font-bold">{{ group.name }}</h3>
        <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
          <article v-for="provider in providers.filter(p => p.type === group.type)" :key="provider.key" class="flex min-w-0 flex-col gap-4 rounded-2xl border border-line bg-surface p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-2"><div class="rounded-xl bg-accent-soft p-3 text-accent"><KeyRound class="h-5 w-5" /></div><span :class="provider.configured ? 'bg-accent-soft text-accent' : 'bg-subtle text-muted'" class="rounded-full px-2.5 py-1 text-xs font-semibold">{{ provider.configured ? 'Tersimpan · belum diverifikasi' : 'Belum dikonfigurasi' }}</span></div>
            <div><h4 class="font-bold">{{ provider.name }}</h4><p class="mt-1 text-sm text-muted">{{ provider.type === 'ai' ? 'API key dan model' : 'App / Client ID dan secret' }}</p><p v-if="provider.key === 'tiktok'" class="mt-2 text-xs text-muted">Publishing internal tetap manual.</p><p v-if="provider.updated_at" class="mt-2 text-xs text-muted">Diperbarui {{ new Date(provider.updated_at).toLocaleString('id-ID') }}</p></div>
            <div class="mt-auto flex flex-wrap items-center gap-2 border-t border-line pt-4"><PrimaryButton class="gap-2" @click="configure(provider)"><Settings2 class="h-4 w-4" /> {{ provider.configured ? 'Edit' : 'Konfigurasi' }}</PrimaryButton><a :href="provider.portal" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-lg border border-line px-3 py-2 text-sm text-accent">Portal <ExternalLink class="h-3.5 w-3.5" /></a><button v-if="provider.configured" type="button" class="ml-auto p-2 text-sm text-danger" @click="remove(provider)">Hapus</button></div>
          </article>
        </div>
      </section>
      <Modal :show="!!current" :closeable="!form.processing" @close="close" max-width="lg">
        <form v-if="current" class="space-y-5 p-5 sm:p-6" @submit.prevent="save">
          <div><h3 class="text-lg font-bold">{{ current.name }}</h3><p class="mt-1 text-sm text-muted">Salin credential dari portal developer resmi.</p></div>
          <template v-if="current.type === 'oauth'"><div><InputLabel for="client-id" :value="current.id_label" /><TextInput id="client-id" v-model="form.client_id" required maxlength="500" autocomplete="off" /><InputError :message="form.errors.client_id" /></div><div><InputLabel for="client-secret" value="App / Client Secret" /><TextInput id="client-secret" v-model="form.client_secret" type="password" :required="!current.configured" autocomplete="new-password" maxlength="4000" :placeholder="current.configured ? 'Kosongkan untuk mempertahankan secret' : 'Paste secret'" /><InputError :message="form.errors.client_secret" /></div><p class="text-xs text-muted">OAuth redirect URI didaftarkan saat adapter provider tersedia. Tidak ada token akun yang dibuat dari form ini.</p></template>
          <template v-else><div><InputLabel for="api-key" value="API key" /><TextInput id="api-key" v-model="form.api_key" type="password" :required="!current.configured" autocomplete="new-password" maxlength="4000" :placeholder="current.configured ? 'Kosongkan untuk mempertahankan key' : 'Paste API key'" /><InputError :message="form.errors.api_key" /></div><div><InputLabel for="model" value="Model ID" /><TextInput id="model" v-model="form.model" required maxlength="150" placeholder="Model ID dari katalog provider" /><InputError :message="form.errors.model" /></div></template>
          <div class="flex justify-end gap-2 border-t border-line pt-4"><SecondaryButton :disabled="form.processing" @click="close">Batal</SecondaryButton><PrimaryButton :disabled="form.processing">{{ form.processing ? 'Menyimpan...' : 'Simpan credential' }}</PrimaryButton></div>
        </form>
      </Modal>
    </div>
  </AdminLayout>
</template>