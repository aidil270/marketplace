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
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                heading: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Apex Tech Commerce Design System (DESIGN.md)
                primary: {
                    DEFAULT: '#1E3A8A', // Deep Navy / Primary CTA
                    hover: '#172554',
                    50: '#EFF6FF',
                    100: '#DBEAFE',
                    200: '#BFDBFE',
                    300: '#93C5FD',
                    400: '#60A5FA',
                    500: '#3B82F6',
                    600: '#2563EB',
                    700: '#1D4ED8',
                    800: '#1E40AF',
                    900: '#1E3A8A',
                    950: '#172554',
                },
                secondary: {
                    DEFAULT: '#0EA5E9', // Sky / Interactive Accents
                    hover: '#0284C7',
                    50: '#F0F9FF',
                    100: '#E0F2FE',
                    200: '#BAE6FD',
                    300: '#7DD3FC',
                    400: '#38BDF8',
                    500: '#0EA5E9',
                    600: '#0284C7',
                    700: '#0369A1',
                    800: '#075985',
                    900: '#0C4A6E',
                },
                tertiary: {
                    DEFAULT: '#F59E0B', // Amber / Rating & Flash Sale CTA
                    hover: '#D97706',
                    50: '#FFFBEB',
                    100: '#FEF3C7',
                    200: '#FDE68A',
                    300: '#FCD34D',
                    400: '#FBBF24',
                    500: '#F59E0B',
                    600: '#D97706',
                    700: '#B45309',
                    800: '#92400E',
                    900: '#78350F',
                },
                accent: {
                    DEFAULT: '#F59E0B',
                    hover: '#D97706',
                },
                surface: {
                    DEFAULT: '#FFFFFF',
                    alt: '#F8FAFC',
                    dim: '#F1F5F9',
                },
                card: '#FFFFFF',
            },
            boxShadow: {
                sm: '0 1px 2px 0 rgba(15, 23, 42, 0.05)',
                DEFAULT: '0 1px 3px 0 rgba(15, 23, 42, 0.07), 0 1px 2px -1px rgba(15, 23, 42, 0.05)',
                md: '0 4px 6px -1px rgba(15, 23, 42, 0.08), 0 2px 4px -2px rgba(15, 23, 42, 0.04)',
                lg: '0 12px 20px -3px rgba(15, 23, 42, 0.12), 0 4px 6px -4px rgba(15, 23, 42, 0.04)',
                xl: '0 24px 32px -6px rgba(15, 23, 42, 0.16)',
            },
            maxWidth: {
                '8xl': '1360px',
            },
            borderRadius: {
                '2xl': '1rem', // 16px
                '3xl': '1.5rem', // 24px
            },
        },
    },

    plugins: [forms],
};
