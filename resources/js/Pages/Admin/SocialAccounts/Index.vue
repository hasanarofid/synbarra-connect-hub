<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import DataTable from '@/Components/DataTable.vue';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import Checkbox from '@/Components/Checkbox.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { Plus, Link2 } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = defineProps({ accounts: Array, brands: Array, platforms: Object });
const filter = ref('');
const filtered = computed(() => props.accounts.filter(account => !filter.value || String(account.brand_id) === filter.value));
const open = ref(false);
const editing = ref(null);
const form = useForm({ brand_id: '', platform: 'instagram', account_name: '', handle: '', profile_url: '', is_active: true });
const headers = [{ text: 'Akun', value: 'account_name' }, { text: 'Brand', value: 'brand' }, { text: 'Platform', value: 'platform' }, { text: 'Status', value: 'is_active' }, { text: 'Koneksi API', value: 'connection' }];
function edit(account = null) {
  editing.value = account?.id ?? null;
  form.reset(); form.clearErrors();
  if (account) Object.keys(form.data()).forEach(key => { form[key] = account[key] ?? ''; });
  else form.brand_id = filter.value || props.brands[0]?.id || '';
  open.value = true;
}
function submit() {
  const options = { preserveScroll: true, onSuccess: () => { open.value = false; } };
  if (editing.value) form.put(route('admin.social-accounts.update', editing.value), options);
  else form.post(route('admin.social-accounts.store'), options);
}
function remove(account) {
  if (confirm(`Hapus akun ${account.account_name}?`)) router.delete(route('admin.social-accounts.destroy', account.id), { preserveScroll: true });
}
</script>

<template>
  <Head title="Social Accounts" />
  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4"><div><h2 class="text-2xl font-bold">Social Accounts</h2><p class="mt-1 text-sm text-muted">Daftar akun resmi per brand dan kesiapan koneksi.</p></div><PrimaryButton :disabled="!brands.length" class="gap-2" @click="edit()"><Plus class="h-4 w-4" /> Tambah akun</PrimaryButton></div>
      <div class="flex items-start gap-3 rounded-2xl border border-line bg-surface p-4 text-sm"><Link2 class="h-5 w-5 shrink-0 text-accent" /><div><p class="font-semibold">Manual publishing</p><p class="mt-1 text-muted">Akun tersimpan sebagai registrasi internal. OAuth dan token belum terhubung. {{ !brands.length ? 'Tambahkan brand terlebih dahulu.' : '' }}</p></div></div>
      <DataTable :items="filtered" :headers="headers" search-key="account_name" search-placeholder="Cari nama akun..." @edit="edit" @delete="remove">
        <template #actions-header><select v-model="filter" aria-label="Filter brand" class="hub-field"><option value="">Semua brand</option><option v-for="brand in brands" :key="brand.id" :value="String(brand.id)">{{ brand.name }}</option></select></template>
        <template #cell(account_name)="{item}"><a v-if="item.profile_url" :href="item.profile_url" target="_blank" rel="noopener noreferrer" class="font-semibold text-accent hover:underline">{{ item.account_name }}</a><span v-else class="font-semibold">{{ item.account_name }}</span><p class="mt-1 text-xs text-muted">@{{ item.handle }}</p></template>
        <template #cell(brand)="{item}">{{ item.brand.name }}</template>
        <template #cell(platform)="{item}">{{ platforms[item.platform] }}</template>
        <template #cell(is_active)="{item}"><span :class="item.is_active ? 'bg-accent-soft text-accent' : 'bg-subtle text-muted'" class="rounded-full px-2.5 py-1 text-xs font-semibold">{{ item.is_active ? 'Aktif' : 'Nonaktif' }}</span></template>
        <template #cell(connection)><span class="rounded-full bg-subtle px-2.5 py-1 text-xs font-medium text-muted">Belum terhubung</span></template>
      </DataTable>
      <Modal :show="open" max-width="2xl" @close="open = false">
        <form class="space-y-5 p-5 sm:p-6" @submit.prevent="submit">
          <h3 class="text-lg font-bold">{{ editing ? 'Edit akun sosial' : 'Tambah akun sosial' }}</h3>
          <div class="grid gap-4 sm:grid-cols-2">
            <div><InputLabel for="brand_id" value="Brand" /><select id="brand_id" v-model="form.brand_id" required class="hub-field"><option value="">Pilih brand</option><option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option></select><InputError :message="form.errors.brand_id" /></div>
            <div><InputLabel for="platform" value="Platform" /><select id="platform" v-model="form.platform" class="hub-field"><option v-for="(name, key) in platforms" :key="key" :value="key">{{ name }}</option></select><InputError :message="form.errors.platform" /></div>
            <div><InputLabel for="account_name" value="Nama akun" /><TextInput id="account_name" v-model="form.account_name" required maxlength="120" /><InputError :message="form.errors.account_name" /></div>
            <div><InputLabel for="handle" value="Handle / ID akun" /><TextInput id="handle" v-model="form.handle" required maxlength="150" /><InputError :message="form.errors.handle" /></div>
          </div>
          <div><InputLabel for="profile_url" value="URL profil" /><TextInput id="profile_url" v-model="form.profile_url" type="url" placeholder="https://" /><InputError :message="form.errors.profile_url" /></div>
          <label class="flex items-center gap-2 text-sm"><Checkbox v-model:checked="form.is_active" /> Akun aktif untuk perencanaan konten</label><InputError :message="form.errors.is_active" />
          <div class="flex justify-end gap-2 border-t border-line pt-4"><SecondaryButton @click="open = false">Batal</SecondaryButton><PrimaryButton :disabled="form.processing">{{ form.processing ? 'Menyimpan...' : 'Simpan akun' }}</PrimaryButton></div>
        </form>
      </Modal>
    </div>
  </AdminLayout>
</template>