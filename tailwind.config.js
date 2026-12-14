/** Tailwind untuk tampilan prototipe (dikompilasi ke public/css/app.css). */
module.exports = {
  content: ['./resources/views/**/*.blade.php', './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php'],
  theme: {
    extend: {
      colors: {
        pln: { 50: '#eef8fb', 100: '#d5eef5', 500: '#00a2b9', 600: '#0088a3', 700: '#006b85', 800: '#0b4f6c', 900: '#0a3550' },
        kuning: { 400: '#ffd23f', 500: '#f9b800' },
      },
    },
  },
  plugins: [],
};
