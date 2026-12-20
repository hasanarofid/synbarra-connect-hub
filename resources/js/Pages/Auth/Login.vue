<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Eye, EyeOff, ArrowRight } from '@lucide/vue';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});
const showPassword = ref(false);

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Masuk" />

        <div>
            <p class="mb-2 text-xs font-bold uppercase tracking-widest text-accent">Internal workspace</p>
            <h1 class="text-3xl font-bold tracking-tight text-ink">Selamat datang</h1>
            <p class="mt-2 text-sm leading-relaxed text-muted">Masuk dengan akun internal untuk melanjutkan ke workspace.</p>
        </div>

        <div v-if="status" role="status" class="rounded-xl bg-success/10 p-3 text-sm font-medium text-success">
            {{ status }}
        </div>

        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Email" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="nama@synbarra.com"
                    :aria-invalid="!!form.errors.email"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="password" value="Password" />

                <div class="relative mt-1">
                    <TextInput
                        id="password"
                        :type="showPassword ? 'text' : 'password'"
                        class="block w-full pr-12"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan password"
                        :aria-invalid="!!form.errors.password"
                    />
                    <button type="button" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-xl text-muted hover:text-ink" :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'" @click="showPassword = !showPassword">
                        <EyeOff v-if="showPassword" class="h-5 w-5" aria-hidden="true" />
                        <Eye v-else class="h-5 w-5" aria-hidden="true" />
                    </button>
                </div>

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <label class="flex items-center">
                    <Checkbox name="remember" v-model:checked="form.remember" />
                    <span class="ms-2 text-sm text-muted">Ingat saya</span>
                </label>
                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="text-sm font-semibold text-accent hover:underline"
                >
                    Lupa password?
                </Link>
            </div>
            <PrimaryButton
                class="w-full gap-2 py-3.5"
                :class="{ 'opacity-25': form.processing }"
                :disabled="form.processing"
            >
                {{ form.processing ? 'Memproses…' : 'Masuk' }}
                <ArrowRight v-if="!form.processing" class="h-4 w-4" aria-hidden="true" />
            </PrimaryButton>
        </form>
    </GuestLayout>
</template>
