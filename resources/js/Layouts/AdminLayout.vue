<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { 
  LayoutDashboard, 
  Settings as SettingsIcon, 
  FileText, 
  Menu, 
  X, 
  LogOut, 
  Layers,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  Building2,
  Share2,
  Image as ImageIcon,
  Sparkles,
  Calendar
} from '@lucide/vue';

const page = usePage();
const user = page.props.auth.user;

const isSidebarOpen = ref(false);
const isSidebarCollapsed = ref(false);
const isUserMenuOpen = ref(false);

const navigation = computed(() => [
  { name: 'Dashboard', group: 'Workspace', href: route('admin.dashboard'), icon: LayoutDashboard, current: route().current('admin.dashboard') },
  ...(page.props.auth.can.brands ? [{ name: 'Brands', group: 'Workspace', href: route('admin.brands.index'), icon: Building2, current: route().current('admin.brands.*') }] : []),
  ...(page.props.auth.can.socialAccounts ? [{ name: 'Social Accounts', group: 'Workspace', href: route('admin.social-accounts.index'), icon: Share2, current: route().current('admin.social-accounts.*') }] : []),
  ...(page.props.auth.can.contents ? [{ name: 'All Content', group: 'Content Studio', href: route('admin.contents.index'), icon: FileText, current: route().current('admin.contents.*') }] : []),
  ...(page.props.auth.can.contents ? [{ name: 'AI Generator', group: 'Content Studio', href: route('admin.ai-generator.index'), icon: Sparkles, current: route().current('admin.ai-generator.*') }] : []),
  ...(page.props.auth.can.contents ? [{ name: 'Calendar', group: 'Content Studio', href: route('admin.calendar.index'), icon: Calendar, current: route().current('admin.calendar.*') }] : []),
  ...(page.props.auth.can.media ? [{ name: 'Media Library', group: 'Content Studio', href: route('admin.media.index'), icon: ImageIcon, current: route().current('admin.media.*') }] : []),
  ...(page.props.auth.can.pages ? [{ name: 'Pages & Sections', group: 'Website & CMS', href: route('admin.pages.index'), icon: Layers, current: route().current('admin.pages.*') }] : []),
  ...(page.props.auth.can.posts ? [{ name: 'Posts & Categories', group: 'Website & CMS', href: route('admin.posts.index'), icon: FileText, current: route().current('admin.posts.*') }] : []),
  ...(page.props.auth.can.integrations ? [{ name: 'Integrations', group: 'Pengaturan', href: route('admin.integrations.index'), icon: Share2, current: route().current('admin.integrations.*') }] : []),
  ...(page.props.auth.can.settings ? [{ name: 'Web Settings', group: 'Pengaturan', href: route('admin.settings.index'), icon: SettingsIcon, current: route().current('admin.settings.index') }] : []),
]);

const logout = () => {
  router.post(route('logout'));
};
</script>

<template>
  <div class="min-h-screen bg-canvas text-ink font-sans antialiased" @keydown.esc="isSidebarOpen = false; isUserMenuOpen = false">
    <!-- Mobile Sidebar Backdrop -->
    <div 
      v-if="isSidebarOpen" 
      @click="isSidebarOpen = false" 
      class="fixed inset-0 z-40 bg-slate-950/50 lg:hidden transition-opacity"
    ></div>

    <!-- Sidebar for Mobile and Desktop -->
    <aside 
      :class="[
        isSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
        isSidebarCollapsed ? 'lg:w-20' : 'lg:w-64',
        'fixed top-0 bottom-0 left-0 z-50 w-64 bg-surface border-r border-line transition-all duration-300 ease-in-out flex flex-col justify-between'
      ]"
    >
      <div class="min-h-0 flex flex-1 flex-col">
        <!-- Sidebar Header / Logo -->
        <div :class="[isSidebarCollapsed ? 'lg:px-0 lg:justify-center' : 'px-5 justify-between', 'flex shrink-0 items-center h-16 border-b border-line']">
          <Link :href="route('admin.dashboard')" class="flex items-center gap-3">
            <img src="/synbarra-icon.png" alt="Synbarra Content Hub" class="h-10 w-10 rounded-xl shrink-0" />
            <div :class="[isSidebarCollapsed ? 'lg:hidden' : 'block', 'transition-opacity duration-300']">
              <h1 class="text-sm font-bold tracking-tight text-ink">Synbarra</h1>
              <p class="text-xs text-accent font-semibold tracking-wide">Content Hub</p>
            </div>
          </Link>
          <button 
            @click="isSidebarOpen = false" 
            aria-label="Tutup menu"
            class="p-2 text-muted rounded-lg hover:bg-subtle hover:text-ink lg:hidden"
          >
            <X class="w-5 h-5" />
          </button>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 min-h-0 px-3 py-5 space-y-1 overflow-y-auto">
          <template v-for="(item, index) in navigation" :key="item.name">
          <p v-if="index === 0 || navigation[index - 1].group !== item.group" :class="[isSidebarCollapsed ? 'lg:hidden' : '', index ? 'pt-5' : '']" class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-muted">{{ item.group }}</p>
          <Link 
            :href="item.href"
            :class="[
              item.current 
                ? 'bg-accent-soft text-accent'
                : 'text-muted hover:bg-subtle hover:text-ink',
              isSidebarCollapsed ? 'lg:justify-center lg:px-0' : 'px-4',
              'group flex items-center py-3 text-sm font-semibold rounded-xl transition-colors'
            ]"
            :title="isSidebarCollapsed ? item.name : ''"
            :aria-current="item.current ? 'page' : undefined"
            @click="isSidebarOpen = false"
          >
            <component 
              :is="item.icon" 
              :class="[
                item.current ? 'text-accent' : 'text-muted group-hover:text-ink',
                isSidebarCollapsed ? 'lg:mr-0' : 'mr-3',
                'h-5 w-5 flex-shrink-0 transition-transform duration-300 group-hover:scale-105'
              ]" 
            />
            <span :class="[isSidebarCollapsed ? 'lg:hidden' : 'block', 'whitespace-nowrap']">{{ item.name }}</span>
          </Link>
          </template>
        </nav>
      </div>

      <!-- Sidebar Footer / Template Owner & Profile -->
      <div :class="[isSidebarCollapsed ? 'lg:p-2' : 'p-4', 'shrink-0 border-t border-line bg-surface']">
        <!-- Template Owner & Collapse Toggle Row -->
        <div :class="[isSidebarCollapsed ? 'lg:px-0 lg:justify-center' : 'px-2 justify-between', 'mb-4 flex items-center text-xs text-muted font-semibold']">
          <div v-if="!isSidebarCollapsed" class="flex items-center gap-1">
            <span class="text-accent">Internal workspace</span>
          </div>
          <!-- Collapse Toggle for Desktop -->
          <div class="hidden lg:block">
            <button 
              @click="isSidebarCollapsed = !isSidebarCollapsed"
              :aria-label="isSidebarCollapsed ? 'Perluas sidebar' : 'Ringkas sidebar'"
              :aria-expanded="!isSidebarCollapsed"
              class="p-1.5 bg-subtle hover:bg-canvas border border-line rounded-lg text-muted hover:text-ink transition-colors cursor-pointer"
            >
              <ChevronLeft v-if="!isSidebarCollapsed" class="w-4 h-4" />
              <ChevronRight v-else class="w-4 h-4" />
            </button>
          </div>
        </div>

        <div :class="[isSidebarCollapsed ? 'lg:px-0 lg:justify-center' : 'px-2 gap-3', 'flex items-center pt-3 border-t border-line']">
          <div class="w-10 h-10 rounded-full bg-accent-soft flex items-center justify-center font-bold text-accent shrink-0">
            {{ user.name.charAt(0).toUpperCase() }}
          </div>
          <div :class="[isSidebarCollapsed ? 'lg:hidden' : 'block', 'flex-1 min-w-0 transition-opacity duration-300']">
            <p class="text-sm font-semibold text-ink truncate">{{ user.name }}</p>
            <p class="text-xs text-muted truncate">{{ user.email }}</p>
          </div>
          <button 
            :class="[isSidebarCollapsed ? 'lg:hidden' : 'block']"
            @click="logout" 
            title="Keluar"
            class="p-2 text-muted rounded-lg hover:bg-subtle hover:text-danger transition-colors"
          >
            <LogOut class="w-5 h-5" />
          </button>
        </div>
      </div>
    </aside>

    <!-- Main Content Wrapper -->
    <div 
      :class="[
        isSidebarCollapsed ? 'lg:pl-20' : 'lg:pl-64',
        'flex flex-col min-h-screen w-full min-w-0 transition-all duration-300 ease-in-out'
      ]"
    >
      <!-- Top header bar (Sticky Glassmorphic) -->
      <header class="flex items-center justify-between gap-2 h-16 px-3 md:px-7 border-b border-line bg-surface sticky top-0 z-30">
        <div class="flex items-center gap-2 sm:gap-4 flex-1 min-w-0">
          <button 
            @click="isSidebarOpen = true" 
            aria-label="Buka menu"
            :aria-expanded="isSidebarOpen"
            class="p-2 text-muted rounded-lg hover:bg-subtle hover:text-ink lg:hidden"
          >
            <Menu class="w-6 h-6" />
          </button>
          
          <div class="min-w-0">
            <p class="text-xs text-muted hidden sm:block">Workspace /</p>
            <p class="text-sm font-bold text-ink truncate">{{ navigation.find(item => item.current)?.name || 'Content Hub' }}</p>
          </div>
        </div>

        <!-- Right Header Elements -->
        <div class="flex shrink-0 items-center gap-2 sm:gap-3">
          <span class="hidden xl:inline-flex rounded-full bg-accent-soft px-3 py-1.5 text-xs font-semibold text-accent">Synbarra Internal</span>
          <ThemeToggle />

          <!-- Profile dropdown -->
          <div class="relative">
            <button 
              @click="isUserMenuOpen = !isUserMenuOpen"
              aria-label="Menu profil"
              :aria-expanded="isUserMenuOpen"
              class="flex items-center gap-2 px-2 py-2 rounded-xl hover:bg-subtle transition-colors text-ink"
            >
              <div class="w-8 h-8 rounded-full bg-accent-soft text-accent font-bold flex items-center justify-center text-xs">
                {{ user.name.charAt(0).toUpperCase() }}
              </div>
              <span class="text-xs font-semibold hidden md:inline-block max-w-40 truncate">{{ user.name }}</span>
              <ChevronDown class="w-4 h-4 text-muted transition-transform duration-200" :class="{ 'rotate-180': isUserMenuOpen }" />
            </button>
            <div 
              v-if="isUserMenuOpen" 
              @click="isUserMenuOpen = false" 
              class="fixed inset-0 z-10"
            ></div>
            <div 
              v-if="isUserMenuOpen" 
              class="absolute right-0 mt-2 w-48 rounded-2xl bg-surface border border-line shadow-lg py-1.5 z-20 overflow-hidden"
            >
              <Link 
                :href="route('profile.edit')" 
                class="block px-4 py-2.5 text-sm font-semibold text-ink hover:bg-subtle transition-colors"
              >
                Profil
              </Link>
              <button 
                @click="logout" 
                class="w-full text-left block px-4 py-2.5 text-sm font-semibold text-danger hover:bg-subtle transition-colors border-t border-line"
              >
                Keluar
              </button>
            </div>
          </div>
        </div>
      </header>

      <!-- Main Panel Page -->
      <main class="flex-1 min-w-0 bg-canvas text-ink p-4 md:p-7">
        <!-- Toast Notification Alert if session contains flash success/error -->
        <div v-if="$page.props.flash?.success" role="status" class="mb-6 p-4 bg-success/10 border border-success/30 text-success rounded-xl flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span class="text-sm font-medium">{{ $page.props.flash.success }}</span>
          </div>
        </div>
        <div v-if="$page.props.flash?.error" role="alert" class="mb-6 p-4 bg-danger/10 border border-danger/30 text-danger rounded-xl flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
            <span class="text-sm font-medium">{{ $page.props.flash.error }}</span>
          </div>
        </div>

        <slot />
      </main>
    </div>
  </div>
</template>
