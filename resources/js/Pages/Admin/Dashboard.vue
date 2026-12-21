<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Users, FileText, Layers, Settings, ArrowRight, CalendarDays, ChartNoAxesCombined, CircleDot, Building2, Share2, Image as ImageIcon } from '@lucide/vue';

defineProps({ stats: Object, recent_posts: Array, brands: Array, recent_contents: Array });
const page = usePage();
const cmsMetrics = [
  { key: 'users_count', label: 'Pengguna', icon: Users },
  { key: 'pages_count', label: 'Halaman CMS', icon: Layers },
  { key: 'posts_count', label: 'Artikel CMS', icon: FileText },
  { key: 'settings_count', label: 'Pengaturan CMS', icon: Settings },
];
const marketingMetrics = [{ key: 'brands_count', label: 'Total brand', icon: Building2, route: 'admin.brands.index' }, { key: 'social_accounts_count', label: 'Akun sosial terdaftar', icon: Share2, route: 'admin.social-accounts.index' }, { key: 'contents_count', label: 'Total konten', icon: FileText, route: 'admin.contents.index' }, { key: 'drafts_count', label: 'Draft konten', icon: FileText, route: 'admin.contents.index' }, { key: 'media_count', label: 'Media library', icon: ImageIcon, route: 'admin.media.index' }];
</script>

<template>
  <Head title="Dashboard" />
  <AdminLayout>
    <div class="w-full min-w-0 space-y-6">
      <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
          <p class="text-xs font-bold uppercase tracking-widest text-accent">Marketing workspace</p>
          <h2 class="mt-2 text-2xl font-bold tracking-tight text-ink sm:text-3xl">Halo, {{ page.props.auth.user.name }}</h2>
          <p class="mt-2 text-sm text-muted">Pusat pengelolaan aktivitas konten Synbarra.</p>
        </div>
        <Link v-if="page.props.auth.can.contents" :href="route('admin.contents.create')" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-3 text-sm font-bold text-white hover:bg-teal-800">Buat konten <ArrowRight class="h-4 w-4" /></Link>
        <Link v-else-if="page.props.auth.can.brands" :href="route('admin.brands.create')" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-3 text-sm font-bold text-white hover:bg-teal-800">Tambah brand <ArrowRight class="h-4 w-4" /></Link>
        <Link v-else-if="page.props.auth.can.posts" :href="route('admin.posts.index')" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-3 text-sm font-bold text-white hover:bg-teal-800">Kelola artikel <ArrowRight class="h-4 w-4" /></Link>
      </div>

      <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#234852] via-[#283e50] to-[#45365d] p-6 text-white sm:p-8">
        <div aria-hidden="true" class="absolute -right-20 -top-40 h-80 w-80 rounded-full bg-violet-600/30 blur-3xl"></div>
        <div aria-hidden="true" class="absolute -bottom-32 right-1/4 h-64 w-64 rounded-full bg-teal-500/20 blur-3xl"></div>
        <div class="relative flex flex-wrap items-center justify-between gap-5">
          <div class="max-w-xl">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-teal-400/10 px-3 py-1 text-xs font-semibold text-teal-300"><CircleDot class="h-3 w-3" /> Foundation · Phase 1</span>
            <h3 class="mt-4 text-xl font-bold sm:text-2xl">Plan. Create. Publish. Grow.</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-300">Kelola brand, akun sosial, draft dan materi kreatif dari satu workspace. Kalender dan publishing dikembangkan bertahap.</p>
          </div>
          <img src="/synbarra-icon.png" alt="" class="h-16 w-16 rounded-2xl sm:h-24 sm:w-24" />
        </div>
      </section>

      <section v-if="marketingMetrics.some(metric => stats[metric.key] !== null)">
        <h3 class="mb-3 font-bold">Ringkasan marketing</h3>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-5">
          <Link v-for="metric in marketingMetrics.filter(item => stats[item.key] !== null)" :key="metric.key" :href="route(metric.route)" class="flex items-center gap-4 rounded-2xl border border-line bg-surface p-5 hover:border-accent">
            <span class="rounded-xl bg-accent-soft p-3 text-accent"><component :is="metric.icon" class="h-6 w-6" /></span><div class="flex-1"><p class="text-sm text-muted">{{ metric.label }}</p><p class="text-3xl font-bold">{{ stats[metric.key] }}</p></div><ArrowRight class="h-4 w-4 text-accent" />
          </Link>
        </div>
      </section>
      <section v-if="page.props.auth.can.contents" class="rounded-2xl border border-line bg-surface p-5">
        <div class="flex justify-between gap-3"><h3 class="font-bold">Konten marketing terbaru</h3><Link :href="route('admin.contents.index')" class="text-sm font-semibold text-accent">Lihat semua</Link></div>
        <div class="mt-3 divide-y divide-line"><Link v-for="content in recent_contents" :key="content.id" :href="route('admin.contents.edit', content.id)" class="flex items-center justify-between gap-3 py-3 hover:text-accent"><div class="min-w-0"><p class="truncate text-sm font-semibold">{{ content.title }}</p><p class="text-xs text-muted">{{ content.brand.name }}</p></div><span class="rounded-full bg-subtle px-2 py-1 text-xs capitalize text-muted">{{ content.status }}</span></Link></div>
        <p v-if="!recent_contents.length" class="py-5 text-sm text-muted">Belum ada konten marketing.</p>
      </section>
      <section v-if="page.props.auth.can.brands" class="rounded-2xl border border-line bg-surface p-5">
        <div class="flex justify-between gap-3"><h3 class="font-bold">Brand workspace</h3><Link :href="route('admin.brands.index')" class="text-sm font-semibold text-accent">Kelola brand</Link></div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
          <Link v-for="brand in brands" :key="brand.id" :href="route('admin.brands.edit', brand.id)" class="min-w-0 rounded-xl border border-line p-4 hover:bg-subtle"><p class="font-semibold">{{ brand.name }}</p><p class="mt-1 truncate text-xs text-muted">{{ brand.website || 'Website belum diisi' }}</p><p class="mt-3 text-xs text-accent">{{ brand.social_accounts_count }} akun sosial</p></Link>
        </div>
        <p v-if="!brands.length" class="text-sm text-muted">Belum ada brand.</p>
      </section>

      <section>
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
          <h3 class="text-base font-bold">Ringkasan CMS existing</h3>
          <span class="text-xs text-muted">Data database aktual · bukan statistik marketing</span>
        </div>
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4 sm:gap-4">
          <div v-for="metric in cmsMetrics.filter(item => stats[item.key] !== null)" :key="metric.key" class="rounded-2xl border border-line bg-surface p-4 shadow-sm sm:p-5">
            <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-xl bg-accent-soft text-accent"><component :is="metric.icon" class="h-5 w-5" aria-hidden="true" /></div>
            <p class="text-sm font-medium text-muted">{{ metric.label }}</p>
            <p class="mt-1 text-3xl font-bold tracking-tight">{{ stats[metric.key] }}</p>
          </div>
        </div>
      </section>

      <div class="grid gap-5 xl:grid-cols-2">
        <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
          <CalendarDays class="h-6 w-6 text-violet-ink" aria-hidden="true" />
          <h3 class="mt-3 font-bold">Jadwal publikasi</h3>
          <p class="mt-2 text-sm leading-relaxed text-muted">Kalender konten belum tersedia. Jadwal akan tampil setelah modul Content Calendar diaktifkan.</p>
        </section>
        <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
          <ChartNoAxesCombined class="h-6 w-6 text-accent" aria-hidden="true" />
          <h3 class="mt-3 font-bold">Performa marketing</h3>
          <p class="mt-2 text-sm leading-relaxed text-muted">Belum terhubung ke API sosial. Impressions, engagement, clicks dan leads belum tersedia.</p>
        </section>
      </div>

      <section v-if="page.props.auth.can.posts" class="rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6">
        <div class="flex items-center justify-between gap-3">
          <h3 class="font-bold">Artikel CMS terbaru</h3>
          <Link :href="route('admin.posts.index')" class="text-xs font-semibold text-accent hover:underline">Lihat semua</Link>
        </div>
        <div class="mt-4 divide-y divide-line">
          <div v-for="post in recent_posts" :key="post.id" class="flex items-center justify-between gap-4 py-4">
            <div class="min-w-0">
              <p class="text-xs text-violet-ink">{{ post.category?.name || 'Tanpa kategori' }}</p>
              <Link :href="route('admin.posts.edit', post.id)" class="mt-1 block truncate text-sm font-semibold hover:text-accent hover:underline">{{ post.title }}</Link>
              <p class="mt-1 text-xs text-muted">{{ new Date(post.created_at).toLocaleDateString('id-ID') }}</p>
            </div>
            <span :class="post.status === 'published' ? 'bg-accent-soft text-accent' : 'bg-subtle text-muted'" class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold">{{ post.status === 'published' ? 'Published' : 'Draft' }}</span>
          </div>
          <p v-if="!recent_posts.length" class="py-8 text-center text-sm text-muted">Belum ada artikel.</p>
        </div>
      </section>
    </div>
  </AdminLayout>
</template>