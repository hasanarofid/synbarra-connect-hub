<script setup>
import { Link } from '@inertiajs/vue3';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { CalendarDays, Sparkles, ChartNoAxesCombined } from '@lucide/vue';
</script>

<template>
  <div class="min-h-screen bg-canvas text-ink lg:grid lg:grid-cols-[1fr_1fr]">
    <aside class="relative hidden overflow-hidden bg-gradient-to-br from-[#173d47] via-[#203247] to-[#39304f] p-12 text-white lg:flex lg:flex-col lg:justify-between xl:p-16">
      <Link href="/" class="relative flex w-fit items-center gap-3">
        <img src="/synbarra-icon.png" alt="" class="h-12 w-12 rounded-xl" />
        <div><p class="text-lg font-bold">Synbarra</p><p class="text-sm text-teal-200">Content Hub</p></div>
      </Link>
      <div class="relative max-w-lg py-16">
        <span class="rounded-full border border-teal-200/25 bg-teal-200/10 px-3 py-1.5 text-xs font-semibold text-teal-100">MARKETING WORKSPACE</span>
        <h2 class="mt-7 text-4xl font-extrabold leading-tight tracking-tight xl:text-5xl">Ide yang terarah.<br />Konten yang <span class="text-teal-200">berdampak.</span></h2>
        <p class="mt-5 text-base leading-relaxed text-slate-200">Satu ruang kerja untuk aktivitas marketing Synbarra Technologies dan InvoiceRapi.</p>
        <div class="mt-10 space-y-4 text-sm text-slate-100">
          <div class="flex items-center gap-3"><CalendarDays class="h-5 w-5 text-teal-200" /> Rencanakan konten dengan konsisten</div>
          <div class="flex items-center gap-3"><Sparkles class="h-5 w-5 text-violet-200" /> Kembangkan ide sesuai identitas brand</div>
          <div class="flex items-center gap-3"><ChartNoAxesCombined class="h-5 w-5 text-teal-200" /> Ukur dampak aktivitas marketing</div>
        </div>
        <p class="mt-5 text-xs text-slate-300">Visi workspace · modul dikembangkan bertahap</p>
      </div>
      <p class="relative text-xs text-slate-300">Synbarra Technologies · Internal workspace</p>
    </aside>

    <main class="flex min-h-screen flex-col px-5 py-6 sm:px-12 lg:px-10 xl:px-20">
      <header class="flex items-center justify-between gap-3">
        <Link href="/" class="flex items-center gap-2 text-sm font-semibold text-muted hover:text-ink">
          <img src="/synbarra-icon.png" alt="" class="h-9 w-9 rounded-lg lg:hidden" />
          <span>Synbarra Content Hub</span>
        </Link>
        <ThemeToggle />
      </header>
      <div class="flex flex-1 items-center justify-center py-10">
        <div class="w-full max-w-md space-y-7 rounded-3xl border border-line bg-surface p-6 shadow-sm sm:p-9">
          <Link href="/" class="block w-fit max-w-full rounded-xl bg-white p-3">
            <img src="/synbarra-content-hub.png" alt="Synbarra Content Hub" class="w-52 max-w-full" />
          </Link>
          <slot />
        </div>
      </div>
      <footer class="text-center text-xs text-muted">© {{ new Date().getFullYear() }} Synbarra Technologies · Akses internal</footer>
    </main>
  </div>
</template>
