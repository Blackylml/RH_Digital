/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class',
  content: [
    "./*.{html,php}",
    "./modules/**/*.{html,php}",
    "./auth/**/*.{html,php}",
    "./includes/**/*.{html,php}"
  ],
  theme: {
    extend: {
      colors: {
        'rh-red': '#DC2626',
        'rh-red-dark': '#B91C1C',
        'rh-red-light': '#FEE2E2'
      },
      fontFamily: {
        'inter': ['Inter', 'system-ui', 'sans-serif'],
      }
    },
  },
  plugins: [],
}