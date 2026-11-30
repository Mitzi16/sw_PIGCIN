import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

// Detectamos la clave (puede ser de Pusher o de Reverb)
const appKey = import.meta.env.VITE_PUSHER_APP_KEY || import.meta.env.VITE_REVERB_APP_KEY;

if (appKey) {
    console.log('[echo.js] Inicializando Echo correctamente...');
    window.Echo = new Echo({
        broadcaster: 'pusher', // Si usas Reverb, cambia esto a 'reverb'
        key: appKey,
        cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER ?? 'mt1',
        wsHost: import.meta.env.VITE_PUSHER_HOST ?? `ws-${import.meta.env.VITE_PUSHER_APP_CLUSTER}.pusher.com`,
        wsPort: import.meta.env.VITE_PUSHER_PORT ?? 80,
        wssPort: import.meta.env.VITE_PUSHER_PORT ?? 443,
        forceTLS: (import.meta.env.VITE_PUSHER_SCHEME ?? 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
    });
} else {
    console.warn('[echo.js] ADVERTENCIA: Faltan las variables de entorno para WebSockets. Echo no se inicializó.');
}