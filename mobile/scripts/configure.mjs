// Genera capacitor.config.json con la URL del servidor (variable APP_URL).
import { writeFileSync } from 'node:fs';

const base = (process.env.APP_URL || 'https://puntual-demo.onrender.com').replace(/\/$/, '');
const host = new URL(base).host;

const config = {
  appId: process.env.APP_ID || 'sv.escobarnet.puntual',
  appName: process.env.APP_NAME || 'Puntual',
  webDir: 'www',
  server: {
    url: `${base}/mi`,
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
console.log(`capacitor.config.json → ${config.server.url}`);
