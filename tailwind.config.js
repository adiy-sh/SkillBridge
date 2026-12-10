import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                'landing-bg': '#F5F6FA',
                'landing-navy': '#0F172A',
                'landing-eyebrow': '#1E293B',
                'landing-muted': '#64748B',
                'landing-lavender': '#ECE9FA',
                'landing-border': '#E2E8F0',
                'landing-glow-pink': '#F5D0FE',
                'landing-glow-lavender': '#DDD6FE',
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['"Unbounded"', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
