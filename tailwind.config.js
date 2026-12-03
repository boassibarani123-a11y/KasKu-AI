import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

// Token desain diambil dari design/kasku_ai_design_system.md (Google Stitch).
// Warna dari CSS variable (lihat resources/css/app.css) agar mode gelap cukup mengganti nilai variabel.
const c = (name) => `rgb(var(--c-${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    darkMode: 'class',

    theme: {
        extend: {
            colors: {
                background: c('background'),
                'on-background': c('on-background'),
                surface: c('surface'),
                'on-surface': c('on-surface'),
                'surface-subtle': c('surface-subtle'),
                'on-surface-subtle': c('on-surface-subtle'),
                muted: c('muted'),
                border: c('border'),
                primary: c('primary'),
                'on-primary': c('on-primary'),
                'primary-soft': c('primary-soft'),
                'on-primary-soft': c('on-primary-soft'),
                'ai-accent': c('ai-accent'),
                'on-ai-accent': c('on-ai-accent'),
                'ai-surface': c('ai-surface'),
                'on-ai-surface': c('on-ai-surface'),
                'ai-border': c('ai-border'),
                expense: c('expense'),
                'on-expense': c('on-expense'),
                'expense-soft': c('expense-soft'),
                'on-expense-soft': c('on-expense-soft'),
                income: c('income'),
                'on-income': c('on-income'),
                'income-soft': c('income-soft'),
                'on-income-soft': c('on-income-soft'),
            },
            borderRadius: {
                sm: '8px',
                DEFAULT: '12px',
                md: '12px',
                lg: '16px',
                xl: '20px',
            },
            spacing: {
                xs: '4px',
                sm: '8px',
                md: '12px',
                lg: '16px',
                xl: '20px',
                '2xl': '24px',
                '3xl': '32px',
                section: '48px',
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            fontSize: {
                'display-lg': ['44px', { lineHeight: '52px', letterSpacing: '-0.5px', fontWeight: '800' }],
                'display-lg-mobile': ['30px', { lineHeight: '38px', letterSpacing: '-0.4px', fontWeight: '800' }],
                'headline-lg': ['32px', { lineHeight: '40px', letterSpacing: '-0.3px', fontWeight: '700' }],
                'headline-lg-mobile': ['24px', { lineHeight: '32px', letterSpacing: '-0.2px', fontWeight: '700' }],
                'headline-md': ['22px', { lineHeight: '28px', letterSpacing: '-0.2px', fontWeight: '700' }],
                'title-lg': ['18px', { lineHeight: '24px', letterSpacing: '-0.1px', fontWeight: '700' }],
                'title-md': ['16px', { lineHeight: '22px', fontWeight: '600' }],
                'body-lg': ['16px', { lineHeight: '24px', fontWeight: '400' }],
                'body-md': ['14px', { lineHeight: '20px', fontWeight: '400' }],
                'label-lg': ['14px', { lineHeight: '20px', fontWeight: '600' }],
                'label-md': ['13px', { lineHeight: '18px', fontWeight: '600' }],
                'label-sm': ['12px', { lineHeight: '16px', fontWeight: '500' }],
                'metric-lg': ['32px', { lineHeight: '38px', letterSpacing: '-0.4px', fontWeight: '800' }],
                'metric-md': ['20px', { lineHeight: '26px', letterSpacing: '-0.2px', fontWeight: '700' }],
            },
            transitionDuration: { 'state-change': '150ms', 'surface-enter': '220ms' },
        },
    },

    plugins: [forms],
};
