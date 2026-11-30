import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },

            colors: {
                barvelio: {
                    dark: '#0C0B09',
                    surface: '#151411',
                    'surface-muted': '#1E1C18',
                    border: '#302D27',

                    gold: '#DAAE57',
                    'gold-soft': '#E8C77E',
                    'gold-dark': '#B88D3F',

                    ivory: '#F7F3EB',
                    muted: '#BDB6AA',
                    subtle: '#A39D91',
                },
            },
        },
    },

    plugins: [forms],
};