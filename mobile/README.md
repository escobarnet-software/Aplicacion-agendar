# App de Android para clientes

Envuelve la app web de clientes (`/mi`) en una app nativa con [Capacitor](https://capacitorjs.com).
Los clientes la instalan, buscan un negocio, reservan y ven sus citas.

## Descargar el APK

GitHub Actions compila el APK en cada cambio de esta carpeta (o a mano desde **Actions → App Android (clientes) → Run workflow**)
y lo publica en **Releases → «App de clientes (Android)»**. Ábralo desde el teléfono, descargue `puntual-cliente.apk`
e instálelo (Android pedirá permitir apps de esta fuente).

## Cambiar el servidor

La app abre `APP_URL/mi`. Por defecto `https://puntual-demo.onrender.com`. Para producción, en GitHub:
**Settings → Secrets and variables → Actions → Variables → New variable** `APP_URL = https://app.sudominio.com`.

## Compilar en su computadora

Requiere Node 20+, Java 21 y Android Studio.

```bash
cd mobile
npm install
APP_URL=https://app.sudominio.com npm run configure
npm run android:add
npm run android:assets
npm run android:sync
npx cap open android   # Android Studio: Build → Build APK
```

## Publicar en Play Store

El APK de Actions es de depuración (para probar). Para Play Store se genera un AAB firmado:
cree una llave (`keytool`), configure la firma en Android Studio (**Build → Generate Signed Bundle**) y súbalo a Play Console.
