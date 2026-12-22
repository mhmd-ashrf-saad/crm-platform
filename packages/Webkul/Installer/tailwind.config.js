/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        "./src/Resources/**/*.blade.php",
        "./src/Resources/**/*.js",
        "./../../Sijilna/Brand/resources/views/**/*.blade.php",
    ],

    theme: {
        container: {
            center: true,

            screens: {
                "2xl": "1920px",
            },

            padding: {
                DEFAULT: "16px",
            },
        },

        screens: {
            sm: "525px",
            md: "768px",
            lg: "1024px",
            xl: "1240px",
            "2xl": "1920px",
        },

        extend: {
            colors: {
                brandColor: '#0E90D9',

                /* tokens:palette:start */
                gray: {
                    50: "rgb(var(--sijilna-neutral-50-rgb) / <alpha-value>)",
                    100: "rgb(var(--sijilna-neutral-100-rgb) / <alpha-value>)",
                    200: "rgb(var(--sijilna-neutral-200-rgb) / <alpha-value>)",
                    300: "rgb(var(--sijilna-neutral-300-rgb) / <alpha-value>)",
                    400: "rgb(var(--sijilna-neutral-400-rgb) / <alpha-value>)",
                    500: "rgb(var(--sijilna-neutral-500-rgb) / <alpha-value>)",
                    600: "rgb(var(--sijilna-neutral-600-rgb) / <alpha-value>)",
                    700: "rgb(var(--sijilna-neutral-700-rgb) / <alpha-value>)",
                    800: "rgb(var(--sijilna-neutral-800-rgb) / <alpha-value>)",
                    900: "rgb(var(--sijilna-neutral-900-rgb) / <alpha-value>)",
                    950: "rgb(var(--sijilna-neutral-950-rgb) / <alpha-value>)",
                },

                slate: {
                    50: "rgb(var(--sijilna-neutral-50-rgb) / <alpha-value>)",
                    100: "rgb(var(--sijilna-neutral-100-rgb) / <alpha-value>)",
                    200: "rgb(var(--sijilna-neutral-200-rgb) / <alpha-value>)",
                    300: "rgb(var(--sijilna-neutral-300-rgb) / <alpha-value>)",
                    400: "rgb(var(--sijilna-neutral-400-rgb) / <alpha-value>)",
                    500: "rgb(var(--sijilna-neutral-500-rgb) / <alpha-value>)",
                    600: "rgb(var(--sijilna-neutral-600-rgb) / <alpha-value>)",
                    700: "rgb(var(--sijilna-neutral-700-rgb) / <alpha-value>)",
                    800: "rgb(var(--sijilna-neutral-800-rgb) / <alpha-value>)",
                    900: "rgb(var(--sijilna-neutral-900-rgb) / <alpha-value>)",
                    950: "rgb(var(--sijilna-neutral-950-rgb) / <alpha-value>)",
                },

                neutral: {
                    50: "rgb(var(--sijilna-neutral-50-rgb) / <alpha-value>)",
                    100: "rgb(var(--sijilna-neutral-100-rgb) / <alpha-value>)",
                    200: "rgb(var(--sijilna-neutral-200-rgb) / <alpha-value>)",
                    300: "rgb(var(--sijilna-neutral-300-rgb) / <alpha-value>)",
                    400: "rgb(var(--sijilna-neutral-400-rgb) / <alpha-value>)",
                    500: "rgb(var(--sijilna-neutral-500-rgb) / <alpha-value>)",
                    600: "rgb(var(--sijilna-neutral-600-rgb) / <alpha-value>)",
                    700: "rgb(var(--sijilna-neutral-700-rgb) / <alpha-value>)",
                    800: "rgb(var(--sijilna-neutral-800-rgb) / <alpha-value>)",
                    900: "rgb(var(--sijilna-neutral-900-rgb) / <alpha-value>)",
                    950: "rgb(var(--sijilna-neutral-950-rgb) / <alpha-value>)",
                },

                blue: {
                    50: "rgb(var(--sijilna-primary-50-rgb) / <alpha-value>)",
                    100: "rgb(var(--sijilna-primary-100-rgb) / <alpha-value>)",
                    200: "rgb(var(--sijilna-primary-200-rgb) / <alpha-value>)",
                    300: "rgb(var(--sijilna-primary-300-rgb) / <alpha-value>)",
                    400: "rgb(var(--sijilna-primary-400-rgb) / <alpha-value>)",
                    500: "rgb(var(--sijilna-primary-500-rgb) / <alpha-value>)",
                    600: "rgb(var(--sijilna-primary-600-rgb) / <alpha-value>)",
                    700: "rgb(var(--sijilna-primary-700-rgb) / <alpha-value>)",
                    800: "rgb(var(--sijilna-primary-800-rgb) / <alpha-value>)",
                    900: "rgb(var(--sijilna-primary-900-rgb) / <alpha-value>)",
                    950: "rgb(var(--sijilna-primary-950-rgb) / <alpha-value>)",
                },

                sky: {
                    50: "rgb(var(--sijilna-primary-50-rgb) / <alpha-value>)",
                    100: "rgb(var(--sijilna-primary-100-rgb) / <alpha-value>)",
                    200: "rgb(var(--sijilna-primary-200-rgb) / <alpha-value>)",
                    300: "rgb(var(--sijilna-primary-300-rgb) / <alpha-value>)",
                    400: "rgb(var(--sijilna-primary-400-rgb) / <alpha-value>)",
                    500: "rgb(var(--sijilna-primary-500-rgb) / <alpha-value>)",
                    600: "rgb(var(--sijilna-primary-600-rgb) / <alpha-value>)",
                    700: "rgb(var(--sijilna-primary-700-rgb) / <alpha-value>)",
                    800: "rgb(var(--sijilna-primary-800-rgb) / <alpha-value>)",
                    900: "rgb(var(--sijilna-primary-900-rgb) / <alpha-value>)",
                    950: "rgb(var(--sijilna-primary-950-rgb) / <alpha-value>)",
                },

                cyan: {
                    50: "rgb(var(--sijilna-primary-50-rgb) / <alpha-value>)",
                    100: "rgb(var(--sijilna-primary-100-rgb) / <alpha-value>)",
                    200: "rgb(var(--sijilna-primary-200-rgb) / <alpha-value>)",
                    300: "rgb(var(--sijilna-primary-300-rgb) / <alpha-value>)",
                    400: "rgb(var(--sijilna-primary-400-rgb) / <alpha-value>)",
                    500: "rgb(var(--sijilna-primary-500-rgb) / <alpha-value>)",
                    600: "rgb(var(--sijilna-primary-600-rgb) / <alpha-value>)",
                    700: "rgb(var(--sijilna-primary-700-rgb) / <alpha-value>)",
                    800: "rgb(var(--sijilna-primary-800-rgb) / <alpha-value>)",
                    900: "rgb(var(--sijilna-primary-900-rgb) / <alpha-value>)",
                    950: "rgb(var(--sijilna-primary-950-rgb) / <alpha-value>)",
                },

                green: {
                    50: "rgb(var(--sijilna-success-bg-rgb) / <alpha-value>)",
                    100: "rgb(var(--sijilna-success-bg-rgb) / <alpha-value>)",
                    200: "rgb(var(--sijilna-success-bg-rgb) / <alpha-value>)",
                    300: "rgb(var(--sijilna-success-border-rgb) / <alpha-value>)",
                    400: "rgb(var(--sijilna-success-border-rgb) / <alpha-value>)",
                    500: "rgb(var(--sijilna-success-text-rgb) / <alpha-value>)",
                    600: "rgb(var(--sijilna-success-text-rgb) / <alpha-value>)",
                    700: "rgb(var(--sijilna-success-text-rgb) / <alpha-value>)",
                    800: "rgb(var(--sijilna-success-text-rgb) / <alpha-value>)",
                    900: "rgb(var(--sijilna-success-text-rgb) / <alpha-value>)",
                    950: "rgb(var(--sijilna-success-text-rgb) / <alpha-value>)",
                },

                red: {
                    50: "rgb(var(--sijilna-danger-bg-rgb) / <alpha-value>)",
                    100: "rgb(var(--sijilna-danger-bg-rgb) / <alpha-value>)",
                    200: "rgb(var(--sijilna-danger-bg-rgb) / <alpha-value>)",
                    300: "rgb(var(--sijilna-danger-border-rgb) / <alpha-value>)",
                    400: "rgb(var(--sijilna-danger-border-rgb) / <alpha-value>)",
                    500: "rgb(var(--sijilna-danger-text-rgb) / <alpha-value>)",
                    600: "rgb(var(--sijilna-danger-text-rgb) / <alpha-value>)",
                    700: "rgb(var(--sijilna-danger-text-rgb) / <alpha-value>)",
                    800: "rgb(var(--sijilna-danger-text-rgb) / <alpha-value>)",
                    900: "rgb(var(--sijilna-danger-text-rgb) / <alpha-value>)",
                    950: "rgb(var(--sijilna-danger-text-rgb) / <alpha-value>)",
                },

                rose: {
                    50: "rgb(var(--sijilna-danger-bg-rgb) / <alpha-value>)",
                    100: "rgb(var(--sijilna-danger-bg-rgb) / <alpha-value>)",
                    200: "rgb(var(--sijilna-danger-bg-rgb) / <alpha-value>)",
                    300: "rgb(var(--sijilna-danger-border-rgb) / <alpha-value>)",
                    400: "rgb(var(--sijilna-danger-border-rgb) / <alpha-value>)",
                    500: "rgb(var(--sijilna-danger-text-rgb) / <alpha-value>)",
                    600: "rgb(var(--sijilna-danger-text-rgb) / <alpha-value>)",
                    700: "rgb(var(--sijilna-danger-text-rgb) / <alpha-value>)",
                    800: "rgb(var(--sijilna-danger-text-rgb) / <alpha-value>)",
                    900: "rgb(var(--sijilna-danger-text-rgb) / <alpha-value>)",
                    950: "rgb(var(--sijilna-danger-text-rgb) / <alpha-value>)",
                },

                orange: {
                    50: "rgb(var(--sijilna-warning-bg-rgb) / <alpha-value>)",
                    100: "rgb(var(--sijilna-warning-bg-rgb) / <alpha-value>)",
                    200: "rgb(var(--sijilna-warning-bg-rgb) / <alpha-value>)",
                    300: "rgb(var(--sijilna-warning-border-rgb) / <alpha-value>)",
                    400: "rgb(var(--sijilna-warning-border-rgb) / <alpha-value>)",
                    500: "rgb(var(--sijilna-warning-text-rgb) / <alpha-value>)",
                    600: "rgb(var(--sijilna-warning-text-rgb) / <alpha-value>)",
                    700: "rgb(var(--sijilna-warning-text-rgb) / <alpha-value>)",
                    800: "rgb(var(--sijilna-warning-text-rgb) / <alpha-value>)",
                    900: "rgb(var(--sijilna-warning-text-rgb) / <alpha-value>)",
                    950: "rgb(var(--sijilna-warning-text-rgb) / <alpha-value>)",
                },

                yellow: {
                    50: "rgb(var(--sijilna-warning-bg-rgb) / <alpha-value>)",
                    100: "rgb(var(--sijilna-warning-bg-rgb) / <alpha-value>)",
                    200: "rgb(var(--sijilna-warning-bg-rgb) / <alpha-value>)",
                    300: "rgb(var(--sijilna-warning-border-rgb) / <alpha-value>)",
                    400: "rgb(var(--sijilna-warning-border-rgb) / <alpha-value>)",
                    500: "rgb(var(--sijilna-warning-text-rgb) / <alpha-value>)",
                    600: "rgb(var(--sijilna-warning-text-rgb) / <alpha-value>)",
                    700: "rgb(var(--sijilna-warning-text-rgb) / <alpha-value>)",
                    800: "rgb(var(--sijilna-warning-text-rgb) / <alpha-value>)",
                    900: "rgb(var(--sijilna-warning-text-rgb) / <alpha-value>)",
                    950: "rgb(var(--sijilna-warning-text-rgb) / <alpha-value>)",
                },

                pink: {
                    50: "rgb(var(--sijilna-info-bg-rgb) / <alpha-value>)",
                    100: "rgb(var(--sijilna-info-bg-rgb) / <alpha-value>)",
                    200: "rgb(var(--sijilna-info-bg-rgb) / <alpha-value>)",
                    300: "rgb(var(--sijilna-info-border-rgb) / <alpha-value>)",
                    400: "rgb(var(--sijilna-info-border-rgb) / <alpha-value>)",
                    500: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    600: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    700: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    800: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    900: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    950: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                },

                purple: {
                    50: "rgb(var(--sijilna-info-bg-rgb) / <alpha-value>)",
                    100: "rgb(var(--sijilna-info-bg-rgb) / <alpha-value>)",
                    200: "rgb(var(--sijilna-info-bg-rgb) / <alpha-value>)",
                    300: "rgb(var(--sijilna-info-border-rgb) / <alpha-value>)",
                    400: "rgb(var(--sijilna-info-border-rgb) / <alpha-value>)",
                    500: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    600: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    700: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    800: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    900: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    950: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                },

                violet: {
                    50: "rgb(var(--sijilna-info-bg-rgb) / <alpha-value>)",
                    100: "rgb(var(--sijilna-info-bg-rgb) / <alpha-value>)",
                    200: "rgb(var(--sijilna-info-bg-rgb) / <alpha-value>)",
                    300: "rgb(var(--sijilna-info-border-rgb) / <alpha-value>)",
                    400: "rgb(var(--sijilna-info-border-rgb) / <alpha-value>)",
                    500: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    600: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    700: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    800: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    900: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    950: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                },

                lime: {
                    50: "rgb(var(--sijilna-info-bg-rgb) / <alpha-value>)",
                    100: "rgb(var(--sijilna-info-bg-rgb) / <alpha-value>)",
                    200: "rgb(var(--sijilna-info-bg-rgb) / <alpha-value>)",
                    300: "rgb(var(--sijilna-info-border-rgb) / <alpha-value>)",
                    400: "rgb(var(--sijilna-info-border-rgb) / <alpha-value>)",
                    500: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    600: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    700: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    800: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    900: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                    950: "rgb(var(--sijilna-info-text-rgb) / <alpha-value>)",
                },
                /* tokens:palette:end */
            },

            fontFamily: {
                inter: ['Inter'],
                icon: ['icomoon']
            }
        },
    },
    
    darkMode: 'class',

    plugins: [],

    safelist: [
        {
            pattern: /icon-/,
        }
    ]
};