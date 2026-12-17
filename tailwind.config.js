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
                sans: ['Figtree', 'sans-serif'], // Font bawaan Laravel
            },
            // Kaeggie Quiet-Luxury Pastel & Calming Teal/Toska Palette:
            colors: {
                'theme-bg': '#F7FAF9',    // Warm Cloud Cream
                'theme-soft': '#D2EAE7',  // Soft Pastel Toska
                'theme-main': '#2E9E98',  // Calming Teal / Toska
                'theme-dark': '#1B4D4B',  // Deep Serene Teal
            },
        },
    },

    plugins: [import('@tailwindcss/forms')],
};