import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            colors: {
                canvas: 'rgb(var(--hub-canvas) / <alpha-value>)',
                surface: 'rgb(var(--hub-surface) / <alpha-value>)',
                subtle: 'rgb(var(--hub-subtle) / <alpha-value>)',
                line: 'rgb(var(--hub-line) / <alpha-value>)',
                ink: 'rgb(var(--hub-ink) / <alpha-value>)',
                muted: 'rgb(var(--hub-muted) / <alpha-value>)',
                accent: 'rgb(var(--hub-accent) / <alpha-value>)',
                'accent-soft': 'rgb(var(--hub-accent-soft) / <alpha-value>)',
                'violet-ink': 'rgb(var(--hub-violet) / <alpha-value>)',
                danger: 'rgb(var(--hub-danger) / <alpha-value>)',
                success: 'rgb(var(--hub-success) / <alpha-value>)',
            },
            fontFamily: {
                sans: ['Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
