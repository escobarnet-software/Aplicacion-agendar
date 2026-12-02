// Genera capacitor.config.json con la URL del servidor (variable APP_URL).
import { readFileSync, writeFileSync } from 'node:fs';

const base = (process.env.APP_URL || 'https://puntual-demo.onrender.com').replace(/\/$/, '');
const host = new URL(base).host;

const config = {
  appId: process.env.APP_ID || 'sv.escobarnet.puntual',
  appName: process.env.APP_NAME || 'Puntual',
  webDir: 'www',
  // La app abre primero www/index.html: revisa que el servidor esté despierto y luego entra a /mi.
  // Así, si el servidor está arrancando, se ve «Conectando…» en vez de un error 502.
  server: {
    cleartext: false,
    allowNavigation: [host, 'wa.me', 'api.whatsapp.com'],
  },
  android: {
    allowMixedContent: false,
    backgroundColor: '#F6F7F9',
  },
  plugins: {
    SplashScreen: {
      launchShowDuration: 1200,
      launchAutoHide: true,
      backgroundColor: '#FFFFFF',
      showSpinner: false,
    },
  },
};

writeFileSync('capacitor.config.json', JSON.stringify(config, null, 2));

// Inserta la dirección del servidor en la pantalla de arranque.
const index = readFileSync('www/index.template.html', 'utf8').replaceAll('__APP_URL__', base);
writeFileSync('www/index.html', index);
console.log(`App → ${base}/mi`);
