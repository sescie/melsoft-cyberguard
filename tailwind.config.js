/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        './resources/js/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                primary: {
                    50: '#f0f4ff',
                    100: '#e0e9ff',
                    200: '#c7d6ff',
                    300: '#a4b8ff',
                    400: '#7a8fff',
                    500: '#1a2b5e',
                    600: '#152347',
                    700: '#101b36',
                    800: '#0b1225',
                    900: '#060914',
                },
                danger: {
                    50: '#fff1f0',
                    100: '#ffdedb',
                    200: '#ffc0bb',
                    300: '#ff9289',
                    400: '#ff5247',
                    500: '#e02d22',
                    600: '#c41f15',
                    700: '#a31a10',
                    800: '#861910',
                    900: '#6f1c12',
                },
                warning: {
                    400: '#f59e0b',
                    500: '#d97706',
                },
                success: {
                    400: '#34d399',
                    500: '#10b981',
                },
            },
            fontFamily: {
                sans: ['Inter var', 'Inter', 'system-ui', 'sans-serif'],
                mono: ['JetBrains Mono', 'Fira Code', 'monospace'],
                display: ['Syne', 'Inter', 'sans-serif'],
            },
            boxShadow: {
                'card': '0 1px 3px 0 rgba(0,0,0,0.08), 0 1px 2px -1px rgba(0,0,0,0.06)',
                'card-hover': '0 4px 12px 0 rgba(0,0,0,0.10), 0 2px 4px -1px rgba(0,0,0,0.06)',
                'alert': '0 0 0 1px rgba(224,45,34,0.15), 0 4px 16px rgba(224,45,34,0.1)',
            },
        },
    },
    plugins: [],
};
