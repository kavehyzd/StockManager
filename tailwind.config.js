module.exports = {
    content: [
        "./templates/**/*.html.twig",
        "./assets/**/*.js"
    ],
    darkMode: 'class',
    theme: {
        extend: {
            fontFamily: {
                'sans': ['iranyekan', 'Vazir', 'Tahoma', 'Arial', 'sans-serif'],
            },
            fontSize: {
                'xs': ['0.75rem', { lineHeight: '1.5' }],
                'sm': ['0.875rem', { lineHeight: '1.5' }],
                'base': ['0.9375rem', { lineHeight: '1.6' }],
                'lg': ['1.0625rem', { lineHeight: '1.6' }],
                'xl': ['1.1875rem', { lineHeight: '1.6' }],
                '2xl': ['1.375rem', { lineHeight: '1.5' }],
                '3xl': ['1.625rem', { lineHeight: '1.4' }],
                '4xl': ['1.875rem', { lineHeight: '1.3' }],
            },
            animation: {
                'fade-in': 'fadeIn 0.5s ease-in-out',
                'fade-in-up': 'fadeInUp 0.5s ease-out',
                'slide-in': 'slideIn 0.3s ease-out',
                'spin-slow': 'spin 3s linear infinite',
                'pulse-slow': 'pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite',
            },
            keyframes: {
                fadeIn: {
                    '0%': { opacity: '0' },
                    '100%': { opacity: '1' },
                },
                fadeInUp: {
                    '0%': { opacity: '0', transform: 'translateY(20px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                slideIn: {
                    '0%': { transform: 'translateX(-100%)' },
                    '100%': { transform: 'translateX(0)' },
                },
            },
            transitionDuration: {
                '400': '400ms',
                '600': '600ms',
            },
        },
    },
    plugins: [],
}
