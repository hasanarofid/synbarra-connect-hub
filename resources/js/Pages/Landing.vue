<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, CalendarDays, Layers, Sparkles, ChartNoAxesCombined } from '@lucide/vue';

const page = usePage();
const destination = computed(() => page.props.auth.user
    ? route(page.props.auth.can.workspace ? 'admin.dashboard' : 'profile.edit')
    : route('login'));

const workflow = [
    { title: 'Plan', description: 'Strategi dan kalender konten', icon: CalendarDays, color: 'bg-teal-50 text-teal-700' },
    { title: 'Create', description: 'Ide, caption dan materi kreatif', icon: Sparkles, color: 'bg-violet-50 text-violet-700' },
    { title: 'Publish', description: 'Distribusi konten lintas platform', icon: Layers, color: 'bg-blue-50 text-blue-700' },
    { title: 'Grow', description: 'Evaluasi performa dan hasil bisnis', icon: ChartNoAxesCombined, color: 'bg-emerald-50 text-emerald-700' },
];
</script>

<template>
    <Head title="Marketing Workspace" />
    <div class="min-h-screen flex flex-col bg-slate-50 text-slate-900">
        <header class="border-b border-slate-200 bg-white">
            <nav class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-5 py-4 sm:px-8">
                <Link href="/" aria-label="Synbarra Content Hub — Beranda">
                    <img src="/synbarra-content-hub.png" alt="Synbarra Content Hub" class="w-40 sm:w-56" />
                </Link>
                <Link :href="destination" class="rounded-xl bg-teal-700 px-4 py-3 text-xs font-bold text-white transition hover:bg-teal-800 focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2 sm:text-sm">
                    {{ page.props.auth.user ? 'Workspace' : 'Masuk' }}
                </Link>
            </nav>
        </header>

        <main class="flex-1">
            <section class="relative overflow-hidden border-b border-slate-200 bg-white">
                <div aria-hidden="true" class="pointer-events-none absolute -right-40 -top-40 h-[32rem] w-[32rem] rounded-full bg-teal-100/70 blur-3xl"></div>
                <div aria-hidden="true" class="pointer-events-none absolute -bottom-48 left-1/3 h-96 w-96 rounded-full bg-violet-100/80 blur-3xl"></div>
                <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-5 py-16 sm:px-8 lg:grid-cols-2 lg:gap-20 lg:py-24">
                    <div class="space-y-7">
                        <span class="inline-flex items-center gap-2 rounded-full border border-teal-200 bg-teal-50 px-3 py-1.5 text-xs font-bold text-teal-800">
                            <span class="h-2 w-2 rounded-full bg-teal-600"></span> Internal marketing workspace
                        </span>
                        <h1 class="text-5xl font-extrabold leading-[1.08] tracking-tight sm:text-6xl">
                            Plan. Create.<br />Publish. <span class="text-teal-700">Grow.</span>
                        </h1>
                        <p class="max-w-lg text-base leading-relaxed text-slate-600 sm:text-lg">Satu workspace untuk merencanakan, membuat, dan mengelola aktivitas content marketing Synbarra Technologies dan InvoiceRapi.</p>
                        <Link :href="destination" class="inline-flex items-center gap-3 rounded-xl bg-teal-700 px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-teal-700/15 transition hover:bg-teal-800 focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2">
                            Masuk ke Workspace <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </Link>
                        <p class="text-xs text-slate-500">Akses khusus tim internal Synbarra.</p>
                    </div>

                    <div class="rounded-3xl border border-slate-800 bg-slate-950 p-5 text-white shadow-2xl sm:p-8">
                        <div class="mb-7 flex items-center gap-3">
                            <img src="/synbarra-icon.png" alt="" class="h-12 w-12 rounded-xl" />
                            <div>
                                <p class="font-bold">Content Hub</p>
                                <p class="mt-1 text-xs text-slate-400">Rencana alur kerja marketing</p>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <div v-for="item in workflow" :key="item.title" class="flex items-center gap-4 rounded-2xl border border-slate-800 bg-slate-900 p-4">
                                <span :class="item.color" class="rounded-xl p-2.5"><component :is="item.icon" class="h-5 w-5" aria-hidden="true" /></span>
                                <div>
                                    <p class="text-sm font-bold">{{ item.title }}</p>
                                    <p class="mt-1 text-xs text-slate-400">{{ item.description }}</p>
                                </div>
                            </div>
                        </div>
                        <p class="mt-6 text-xs leading-relaxed text-slate-400">Pengembangan bertahap — fitur tersedia sesuai fase implementasi.</p>
                    </div>
                </div>
            </section>
            <section class="mx-auto grid max-w-7xl gap-5 px-5 py-10 sm:grid-cols-2 sm:px-8">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <span class="text-xs font-bold uppercase tracking-wider text-teal-700">Brand internal</span>
                    <h2 class="mt-2 font-bold">Synbarra Technologies</h2>
                    <p class="mt-1 text-sm text-slate-600">Software House & Custom Development</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <span class="text-xs font-bold uppercase tracking-wider text-violet-700">Produk SaaS</span>
                    <h2 class="mt-2 font-bold">InvoiceRapi</h2>
                    <p class="mt-1 text-sm text-slate-600">Invoice digital dan manajemen piutang</p>
                </div>
            </section>
        </main>
        <footer class="border-t border-slate-200 px-5 py-5 text-center text-xs text-slate-500">© {{ new Date().getFullYear() }} Synbarra Technologies · Internal workspace</footer>
    </div>
</template>