import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                canvas: '#F5F6F8',
                surface: '#FFFFFF',
                ink: '#20252D',
                slateblue: '#414B59',
                silver: '#8299B8',
                accent: {
                    DEFAULT: '#477DE0',
                    soft: '#6B9AF0',
                    muted: '#EBF1FA',
                    ink: '#18294A',
                    text: '#2A56B0',
                },
                muted: '#5C6778',
                line: {
                    DEFAULT: '#E2E5EA',
                    dark: '#343B45',
                },
                night: '#15191F',
                panel: '#20252D',
                elevated: '#272E38',
                mist: '#F0F2F5',
                haze: '#A7B0BC',
                income: {
                    DEFAULT: '#269B68',
                    text: '#1F7A52',
                    bright: '#34B87E',
                    soft: '#E6F4ED',
                    ink: '#0B462C',
                    dark: '#163327',
                },
                expense: {
                    DEFAULT: '#D65B5B',
                    text: '#B93E3E',
                    bright: '#EB7373',
                    soft: '#FCEBEB',
                    ink: '#6E1414',
                    dark: '#3B1F22',
                },
                warning: {
                    DEFAULT: '#D69A3C',
                    text: '#8A5E14',
                    bright: '#E6AD4D',
                    soft: '#FDF4E3',
                    ink: '#5C3D0A',
                    dark: '#382B16',
                },
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: {
                sm: '8px',
                DEFAULT: '8px',
                md: '10px',
                lg: '14px',
                xl: '14px',
            },
            boxShadow: {
                card: '0 1px 2px rgba(32, 37, 45, 0.05)',
            },
        },
    },

    plugins: [forms],
};
