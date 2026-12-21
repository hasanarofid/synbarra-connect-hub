<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Calendar as CalendarIcon, ChevronLeft, ChevronRight, Clock, Copy, ExternalLink, List } from '@lucide/vue';
import { computed, reactive, ref } from 'vue';

const props = defineProps({
  month: String,
  scheduled: Array,
  unscheduled: Array,
  brands: Array,
  socialAccounts: Array,
  platforms: Object,
  publishStatuses: Object,
  filters: Object,
});

const viewMode = ref('month');
const filter = reactive({
  month: props.month,
  brand: props.filters.brand ?? '',
  platform: props.filters.platform ?? '',
});

const applyFilter = () => {
  router.get(route('admin.calendar.index'), filter, { preserveState: true, replace: true });
};

const shiftMonth = delta => {
  const [y, m] = filter.month.split('-').map(Number);
  const d = new Date(y, m - 1 + delta, 1);
  filter.month = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
  applyFilter();
};

const monthLabel = computed(() => {
  const [y, m] = props.month.split('-').map(Number);
  return new Date(y, m - 1, 1).toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
});

const calendarDays = computed(() => {
  const [y, m] = props.month.split('-').map(Number);
  const firstDay = new Date(y, m - 1, 1);
  const lastDay = new Date(y, m, 0);
  const startOffset = (firstDay.getDay() + 6) % 7; // Monday = 0
  const startDate = new Date(y, m - 1, 1 - startOffset);
  const totalCells = Math.ceil((startOffset + lastDay.getDate()) / 7) * 7;

  const days = [];
  for (let i = 0; i < totalCells; i++) {
    const d = new Date(startDate.getFullYear(), startDate.getMonth(), startDate.getDate() + i);
    const key = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    days.push({
      key,
      dayNumber: d.getDate(),
      inMonth: d.getMonth() === m - 1,
      items: props.scheduled.filter(item => item.scheduled_at && item.scheduled_at.slice(0, 10) === key),
    });
  }
  return days;
});

const editing = ref(null);
const scheduleForm = useForm({
  scheduled_at: '',
  social_account_id: '',
  publish_status: 'scheduled',
});

const availableAccounts = computed(() => {
  if (!editing.value) return [];
  const brandId = editing.value.content?.brand_id;
  const platform = editing.value.platform;
  return props.socialAccounts.filter(a => a.brand_id === brandId && a.platform === platform);
});

const openScheduleModal = pub => {
  editing.value = pub;
  scheduleForm.clearErrors();
  scheduleForm.scheduled_at = pub.scheduled_at ? pub.scheduled_at.slice(0, 16) : '';
  scheduleForm.social_account_id = pub.social_account_id ?? '';
  scheduleForm.publish_status = pub.publish_status === 'scheduled' ? 'scheduled' : (pub.scheduled_at ? 'scheduled' : 'draft');
};

const closeModal = () => {
  if (scheduleForm.processing) return;
  editing.value = null;
};

const saveSchedule = () => {
  scheduleForm.patch(route('admin.calendar.publications.update', editing.value.id), {
    preserveScroll: true,
    onSuccess: () => { editing.value = null; },
  });
};

const duplicateContent = contentId => {
  router.post(route('admin.contents.duplicate', contentId));
};

const formatTime = dt => dt ? new Date(dt).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : '';
</script>

<template>
  <Head title="Content Calendar" />
  <AdminLayout>
    <div class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 class="text-2xl font-bold">Content Calendar</h2>
          <p class="mt-1 text-sm text-muted">Jadwalkan, reschedule, dan pantau distribusi varian konten per platform.</p>
        </div>
        <div class="flex items-center gap-2">
          <button
            type="button"
            @click="viewMode = 'month'"
            :class="viewMode === 'month' ? 'bg-accent-soft text-accent border-accent' : 'bg-surface text-muted border-line'"
            class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-sm font-semibold"
          >
            <CalendarIcon class="h-4 w-4" /> Bulan
          </button>
          <button
            type="button"
            @click="viewMode = 'list'"
            :class="viewMode === 'list' ? 'bg-accent-soft text-accent border-accent' : 'bg-surface text-muted border-line'"
            class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-sm font-semibold"
          >
            <List class="h-4 w-4" /> List
          </button>
        </div>
      </div>

      <!-- Toolbar & Filters -->
      <section class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-surface p-4 shadow-sm">
        <div class="flex items-center gap-2">
          <button type="button" aria-label="Bulan sebelumnya" class="rounded-xl border border-line p-2 hover:bg-subtle" @click="shiftMonth(-1)">
            <ChevronLeft class="h-4 w-4" />
          </button>
          <span class="min-w-40 text-center text-sm font-bold capitalize">{{ monthLabel }}</span>
          <button type="button" aria-label="Bulan berikutnya" class="rounded-xl border border-line p-2 hover:bg-subtle" @click="shiftMonth(1)">
            <ChevronRight class="h-4 w-4" />
          </button>
        </div>
        <div class="flex flex-wrap gap-3">
          <select v-model="filter.brand" aria-label="Filter brand" class="hub-field w-44" @change="applyFilter">
            <option value="">Semua brand</option>
            <option v-for="b in brands" :key="b.id" :value="b.id">{{ b.name }}</option>
          </select>
          <select v-model="filter.platform" aria-label="Filter platform" class="hub-field w-44" @change="applyFilter">
            <option value="">Semua platform</option>
            <option v-for="(label, key) in platforms" :key="key" :value="key">{{ label }}</option>
          </select>
        </div>
      </section>

      <!-- Month Grid View -->
      <section v-if="viewMode === 'month'" class="overflow-x-auto rounded-2xl border border-line bg-surface shadow-sm">
        <div class="min-w-[840px]">
          <div class="grid grid-cols-7 border-b border-line bg-subtle text-center text-xs font-semibold uppercase text-muted">
            <div v-for="day in ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']" :key="day" class="p-3">{{ day }}</div>
          </div>
          <div class="grid grid-cols-7 divide-x divide-y divide-line">
            <div
              v-for="cell in calendarDays"
              :key="cell.key"
              :class="cell.inMonth ? 'bg-surface' : 'bg-subtle/40 text-muted'"
              class="min-h-[120px] p-2"
            >
              <p class="text-right text-xs font-semibold">{{ cell.dayNumber }}</p>
              <div class="mt-1.5 space-y-1.5">
                <button
                  v-for="item in cell.items"
                  :key="item.id"
                  type="button"
                  @click="openScheduleModal(item)"
                  class="w-full rounded-lg border border-line bg-subtle/70 p-1.5 text-left text-xs transition hover:border-accent"
                >
                  <div class="flex items-center justify-between gap-1">
                    <span class="font-bold text-accent">{{ platforms[item.platform] }}</span>
                    <span class="text-[11px] text-muted">{{ formatTime(item.scheduled_at) }}</span>
                  </div>
                  <p class="mt-0.5 truncate font-semibold text-ink">{{ item.content?.title }}</p>
                  <p class="truncate text-[11px] text-muted">{{ item.content?.brand?.name }}</p>
                </button>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- List View -->
      <section v-else class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="bg-subtle text-xs font-semibold uppercase text-muted">
              <tr>
                <th class="p-4">Jadwal</th>
                <th class="p-4">Konten</th>
                <th class="p-4">Brand</th>
                <th class="p-4">Platform & Akun</th>
                <th class="p-4">Status</th>
                <th class="p-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-line">
              <tr v-for="item in scheduled" :key="item.id" class="hover:bg-subtle">
                <td class="p-4 whitespace-nowrap">{{ new Date(item.scheduled_at).toLocaleString('id-ID') }}</td>
                <td class="p-4 font-semibold text-ink">{{ item.content?.title }}</td>
                <td class="p-4">{{ item.content?.brand?.name }}</td>
                <td class="p-4">
                  <span class="font-semibold text-accent">{{ platforms[item.platform] }}</span>
                  <span v-if="item.social_account" class="block text-xs text-muted">{{ item.social_account.account_name }}</span>
                </td>
                <td class="p-4"><span class="rounded-full bg-accent-soft px-2.5 py-1 text-xs font-semibold text-accent">{{ publishStatuses[item.publish_status] || item.publish_status }}</span></td>
                <td class="p-4 text-right">
                  <button type="button" class="text-sm font-semibold text-accent hover:underline" @click="openScheduleModal(item)">Reschedule</button>
                </td>
              </tr>
              <tr v-if="!scheduled.length">
                <td colspan="6" class="p-10 text-center text-muted">Belum ada konten terjadwal pada bulan ini.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Unscheduled Variants -->
      <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
        <h3 class="text-base font-bold">Varian Belum Dijadwalkan</h3>
        <p class="mt-1 text-xs text-muted">Klik varian di bawah untuk menetapkan jadwal dan akun target.</p>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
          <button
            v-for="item in unscheduled"
            :key="item.id"
            type="button"
            @click="openScheduleModal(item)"
            class="flex items-start justify-between gap-3 rounded-xl border border-line bg-subtle/50 p-3.5 text-left transition hover:border-accent"
          >
            <div class="min-w-0">
              <span class="inline-block rounded-md bg-accent-soft px-2 py-0.5 text-[11px] font-bold text-accent">{{ platforms[item.platform] }}</span>
              <p class="mt-1.5 truncate text-sm font-semibold text-ink">{{ item.content?.title }}</p>
              <p class="truncate text-xs text-muted">{{ item.content?.brand?.name }}</p>
            </div>
            <Clock class="mt-1 h-4 w-4 shrink-0 text-muted" />
          </button>
          <p v-if="!unscheduled.length" class="col-span-full py-6 text-center text-sm text-muted">Semua varian sudah memiliki jadwal atau belum ada varian konten.</p>
        </div>
      </section>

      <!-- Schedule / Reschedule Modal -->
      <Modal :show="!!editing" :closeable="!scheduleForm.processing" max-width="lg" @close="closeModal">
        <form v-if="editing" class="space-y-4 p-5 sm:p-6" @submit.prevent="saveSchedule">
          <div class="flex items-start justify-between gap-3">
            <div>
              <h3 class="text-lg font-bold">{{ editing.content?.title }}</h3>
              <p class="mt-0.5 text-xs text-muted">{{ editing.content?.brand?.name }} · {{ platforms[editing.platform] }}</p>
            </div>
            <div class="flex items-center gap-2">
              <button type="button" title="Duplikasi konten" class="inline-flex items-center gap-1 rounded-lg border border-line px-2.5 py-1.5 text-xs font-semibold hover:bg-subtle" @click="duplicateContent(editing.content_id)">
                <Copy class="h-3.5 w-3.5" /> Duplikasi
              </button>
              <Link :href="route('admin.contents.edit', editing.content_id)" class="inline-flex items-center gap-1 rounded-lg border border-line px-2.5 py-1.5 text-xs font-semibold text-accent hover:bg-subtle">
                <ExternalLink class="h-3.5 w-3.5" /> Editor
              </Link>
            </div>
          </div>

          <div>
            <InputLabel for="sched-at" value="Tanggal & Jam Publikasi" />
            <input id="sched-at" v-model="scheduleForm.scheduled_at" type="datetime-local" class="hub-field mt-1" />
            <InputError :message="scheduleForm.errors.scheduled_at" />
          </div>

          <div>
            <InputLabel for="sched-account" value="Akun Sosial Target (Opsional)" />
            <select id="sched-account" v-model="scheduleForm.social_account_id" class="hub-field mt-1">
              <option value="">Belum dipilih</option>
              <option v-for="acc in availableAccounts" :key="acc.id" :value="acc.id">{{ acc.account_name }} ({{ acc.handle }})</option>
            </select>
            <InputError :message="scheduleForm.errors.social_account_id" />
          </div>

          <div>
            <InputLabel for="sched-status" value="Status Jadwal" />
            <select id="sched-status" v-model="scheduleForm.publish_status" class="hub-field mt-1">
              <option value="draft">Draft</option>
              <option value="scheduled">Scheduled</option>
            </select>
            <InputError :message="scheduleForm.errors.publish_status" />
          </div>

          <div class="flex justify-end gap-2 border-t border-line pt-4">
            <SecondaryButton :disabled="scheduleForm.processing" @click="closeModal">Batal</SecondaryButton>
            <PrimaryButton :disabled="scheduleForm.processing">{{ scheduleForm.processing ? 'Menyimpan...' : 'Simpan Jadwal' }}</PrimaryButton>
          </div>
        </form>
      </Modal>
    </div>
  </AdminLayout>
</template>
