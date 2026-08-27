/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./index.html",
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
    "./src/**/*.{vue,js,ts,jsx,tsx}",
  ],
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        taskpulse: {
          navy: '#0B163D',
          navyDark: '#070F2B',
          navyLight: '#14235A',
          blue: '#0073E1',
          blueHover: '#005BB5',
          blueLight: '#EBF5FF',
          blueBorder: '#BAE6FD',
          gold: '#C5A869',
          goldDark: '#9A7B38',
          goldLight: '#FBF7EE',
          muted: '#5C727D',
          border: '#E2E8F0',
          bg: '#F8FAFC',
          surface: '#FFFFFF',
          darkText: '#1E293B',
        },
        brand: {
          50: '#ebf5ff',
          100: '#e1effe',
          200: '#c3ddfd',
          300: '#a4cafe',
          400: '#76a9fa',
          500: '#0073e1',
          600: '#005bb5',
          700: '#004c99',
          800: '#003e7d',
          900: '#0B163D',
        }
      },
      fontFamily: {
        sans: ['Poppins', 'Roboto', 'Cairo', 'system-ui', 'sans-serif'],
        mono: ['JetBrains Mono', 'Fira Code', 'monospace'],
      },
      boxShadow: {
        'corporate-sm': '0 1px 3px 0 rgba(11, 22, 61, 0.06), 0 1px 2px -1px rgba(11, 22, 61, 0.04)',
        'corporate': '0 4px 6px -1px rgba(11, 22, 61, 0.08), 0 2px 4px -2px rgba(11, 22, 61, 0.06)',
        'corporate-lg': '0 10px 15px -3px rgba(11, 22, 61, 0.08), 0 4px 6px -4px rgba(11, 22, 61, 0.04)',
        'card-hover': '0 10px 25px -5px rgba(11, 22, 61, 0.1), 0 8px 10px -6px rgba(11, 22, 61, 0.06)',
      }
    },
  },
  plugins: [],
}
