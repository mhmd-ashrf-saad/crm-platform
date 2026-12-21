// The non-Twenty surfaces compile their own small utility set: same prefix and
// token-driven theme as the kit, but only the classes those views carry.
export default {
    prefix: 'tw-',
    darkMode: 'class',
    content: [
        './resources/views/**/*.blade.php',
        '../../Webkul/WebForm/src/Resources/views/**/*.blade.php',
        '../../Webkul/Installer/src/Resources/views/**/*.blade.php',
        '../Brand/resources/views/web_form/**/*.blade.php',
        '../Brand/resources/views/installer/**/*.blade.php',
        '../Brand/resources/views/marketing/**/*.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                surface: { primary: 'var(--t-background-primary)', secondary: 'var(--t-background-secondary)' },
                ink: { primary: 'var(--t-font-color-primary)', secondary: 'var(--t-font-color-secondary)', tertiary: 'var(--t-font-color-tertiary)', danger: 'var(--t-font-color-danger)' },
                accent: { primary: 'var(--t-accent-accent9)', hover: 'var(--t-accent-accent10)' },
                line: { light: 'var(--t-border-color-light)', medium: 'var(--t-border-color-medium)' },
            },
            borderRadius: { sm: 'var(--t-border-radius-sm)', md: 'var(--t-border-radius-md)', lg: 'var(--t-border-radius-lg)' },
        },
    },
    plugins: [],
};
