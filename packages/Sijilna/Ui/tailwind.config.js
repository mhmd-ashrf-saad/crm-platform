/** @type {import('tailwindcss').Config} */
export default {
    prefix: 'tw-',
    darkMode: 'class',
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{js,vue}',
        '../Brand/resources/views/**/*.blade.php',
        '../../Webkul/Admin/src/Resources/views/**/*.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                surface: {
                    primary: 'var(--t-background-primary)',
                    secondary: 'var(--t-background-secondary)',
                    tertiary: 'var(--t-background-tertiary)',
                },
                ink: {
                    primary: 'var(--t-font-color-primary)',
                    secondary: 'var(--t-font-color-secondary)',
                    tertiary: 'var(--t-font-color-tertiary)',
                    danger: 'var(--t-font-color-danger)',
                },
                accent: {
                    primary: 'var(--t-accent-accent9)',
                    hover: 'var(--t-accent-accent10)',
                    on: 'var(--t-font-color-on-accent)',
                },
                line: {
                    light: 'var(--t-border-color-light)',
                    medium: 'var(--t-border-color-medium)',
                },
            },
            borderRadius: {
                xs: 'var(--t-border-radius-xs)',
                sm: 'var(--t-border-radius-sm)',
                md: 'var(--t-border-radius-md)',
                lg: 'var(--t-border-radius-lg)',
            },
            boxShadow: {
                light: 'var(--t-box-shadow-light)',
                strong: 'var(--t-box-shadow-strong)',
            },
        },
    },
    plugins: [],
};
