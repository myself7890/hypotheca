import { createApp } from 'vue';
import App from './App.vue';
// Polices auto-hébergées (servies depuis /dist, sans aller-retour vers Google Fonts)
import '@fontsource-variable/montserrat';
import '@fontsource-variable/montserrat/wght-italic.css'; // titre du hero en italique
import '@fontsource-variable/open-sans';
import '@fontsource-variable/caveat';
import './styles/main.css';

const el = document.getElementById('app');
const page = JSON.parse(el.dataset.page);

createApp(App, { page }).mount(el);
