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
                "4xl": "1920px",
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
            "2xl": "1440px",
            "3xl": "1680px",
            "4xl": "1920px",
        },

        extend: {
            colors: {
                brandColor: "var(--brand-color)",

                /*
                 * SIJILNA TOKEN MAP - direction A "Register" (bead crm-7qu.3).
                 *
                 * The admin's 206 view files name Tailwind palette utilities 3,625
                 * times. Rather than rewrite them, each family they actually use
                 * is redefined here to read the brand package's CSS variables
                 * (`packages/Sijilna/Brand/resources/assets/css/sijilna-tokens.css`),
                 * so `bg-gray-300` keeps its class name and renders the token.
                 *
                 * THE MECHANISM IS CHANNELS, NOT HEX. Each variable holds
                 * space-separated sRGB channels ("18 38 58") and is wrapped in
                 * `rgb(... / <alpha-value>)`, because a variable holding a hex
                 * cannot carry an opacity modifier - `bg-gray-900/50` would lose
                 * its alpha. A sweep of the views found zero alpha modifiers in
                 * use today; this keeps the first one any later bead writes from
                 * breaking silently.
                 *
                 * TWO RULES, in order of precedence:
                 *   1. Neutral family  -> the same step of --sijilna-neutral-*
                 *      (gray, slate, neutral: the same role and the same ramp).
                 *   2. Brand family    -> the same step of --sijilna-primary-*
                 *      (blue, sky, cyan: accents, never a state).
                 * The four semantic families cannot keep 11 steps, because the
                 * direction defines one text, one background and one border per
                 * state. They map by ROLE instead: 50-200 -> the state's
                 * background, 300-400 -> its border, 500-950 -> its text. Light
                 * shades stay backgrounds and dark shades stay ink in both colour
                 * modes, so `bg-green-200 text-green-900` and its `dark:`
                 * counterpart both keep their relationship. Every family and
                 * shade, with its target, is tabulated in
                 * `.agents/context/guides/palette-token-map.md`.
                 *
                 * MERGE RULE for upstream 2.2: keep this map on top of upstream's
                 * new defaults. When upstream adds a family or a step, map it too
                 * (add a variable to the token stylesheet and a row to the table)
                 * instead of leaving a literal Tailwind colour in the build.
                 */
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
            },

            /*
             * Direction A elevation (crm-7qu.13). Tailwind's own shadow scale is black at 10-25%;
             * the recorded tiers are navy at 4-10%, and each token restates itself in `.dark`, so
             * a surface that names an elevation follows the colour mode without a `dark:` class.
             */
            boxShadow: {
                "elevation-1": "var(--sijilna-elevation-1)",
                "elevation-2": "var(--sijilna-elevation-2)",
                "elevation-3": "var(--sijilna-elevation-3)",
            },
        },
    },
    
    darkMode: 'class',

    plugins: [
        /**
         * The admin's card containers name a `box-shadow` class that app.css never defines, so every
         * card shipped with its border and no elevation at all. Defining the class here resolves
         * the existing name to the elevation token instead of rewriting the 55 core views that
         * carry it.
         */
        function ({ addComponents }) {
            addComponents({
                ".box-shadow": { boxShadow: "var(--sijilna-elevation-1)" },
            });
        },
    ],

    safelist: [
        {
            pattern: /icon-/,
        }
    ]
};