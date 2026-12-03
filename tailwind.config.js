import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

// Token desain diambil dari design/kasku_ai_design_system.md (Google Stitch).
/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            colors: {
                background: '#EEF1F6',
                'on-background': '#181A20',
                surface: '#EEF1F6',
                'on-surface': '#181A20',
                'surface-subtle': '#E3E7F0',
                'on-surface-subtle': '#464B5B',
                muted: '#565C6E',
                border: '#D8DCE6',
                primary: '#6D5BD0',
                'on-primary': '#FFFFFF',
                'primary-soft': '#E4E0FA',
                'on-primary-soft': '#43319E',
                'ai-accent': '#F59E0B',
                'on-ai-accent': '#181A20',
                'ai-surface': '#FFFBEB',
                'on-ai-surface': '#78350F',
                'ai-border': '#FDE68A',
                expense: '#C62828',
                'on-expense': '#FFFFFF',
                'expense-soft': '#FEF2F2',
                'on-expense-soft': '#991B1B',
                income: '#0D9488',
                'on-income': '#1D1D1D',
                'income-soft': '#CCFBF1',
                'on-income-soft': '#115E59',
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
