import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
    ],
    theme: {
        fontWeight: {
            light: '300',
            normal: '400',
            medium: '500'
        },
        fontFamily: {
            sans: ['Rubik', ...defaultTheme.fontFamily.sans],
        },
        extend: {
            colors: {
                'eink-gray': {
                    '100': 'var(--color-eink-gray-100)',
                    '300': 'var(--color-eink-gray-300)',
                    '400': 'var(--color-eink-gray-400)',
                    '500': 'var(--color-eink-gray-500)',
                    '700': 'var(--color-eink-gray-700)',
                    '900': 'var(--color-eink-gray-900)',
                },
                foreground: {
                    DEFAULT: 'var(--theme-foreground)',
                    muted: 'var(--theme-muted-foreground)',
                },
                background: {
                    DEFAULT: 'var(--theme-background)',
                    subtle: 'var(--theme-surface)',
                },
                panel: {
                    border: 'var(--theme-border)',
                    divider: 'var(--theme-subtle-border)',
                },
            },
        },
    },
    plugins: [],
};
