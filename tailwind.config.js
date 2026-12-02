import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/Support/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Inter Variable"', 'Inter', ...defaultTheme.fontFamily.sans],
                display: ['"Fraunces Variable"', 'Fraunces', 'Georgia', ...defaultTheme.fontFamily.serif],
            },
            colors: {
                // Warm off-white surfaces
                canvas: '#faf9f5',
                sand: { DEFAULT: '#f3f0e7', 200: '#ebe6d9', 300: '#ddd6c4' },
                // Deep navy / ink text
                ink: {
                    50: '#f3f5f9', 100: '#e3e8f1', 200: '#c6cfe0', 300: '#9aa8c4', 400: '#6b7ca2',
                    500: '#4c5d84', 600: '#3a496b', 700: '#2c3955', 800: '#1d2840', 900: '#121b2e', 950: '#0a1020',
                },
                // Single accent: deep teal (700 on white ≈ 7:1 contrast)
                accent: {
                    50: '#effaf8', 100: '#d7f1ec', 200: '#b0e3da', 300: '#7ecdc1', 400: '#4bb0a3',
                    500: '#2c9487', 600: '#1f776d', 700: '#1b5f58', 800: '#194d48', 900: '#17403c', 950: '#072624',
                },
            },
            maxWidth: { prose: '68ch' },
            boxShadow: {
                card: '0 1px 2px rgb(18 27 46 / 0.04), 0 8px 24px -12px rgb(18 27 46 / 0.12)',
            },
        },
    },

    plugins: [forms, typography],
};
