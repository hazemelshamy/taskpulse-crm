import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Disable noisy Pusher debug logging in production console
Pusher.logToConsole = false;
window.Pusher = Pusher;

const wsHost = window.location.hostname;
const isSecure = window.location.protocol === 'https:';

let echoInstance = null;

// Only initialize WebSocket client if explicitly configured or localhost/development
const enableSockets = import.meta.env.VITE_ENABLE_REVERB === 'true' || wsHost === 'localhost' || wsHost === '127.0.0.1';

if (enableSockets) {
  try {
    echoInstance = new Echo({
      broadcaster: 'reverb',
      key: import.meta.env.VITE_REVERB_APP_KEY || 'taskpulse-reverb-key',
      wsHost: import.meta.env.VITE_REVERB_HOST || wsHost,
      wsPort: import.meta.env.VITE_REVERB_PORT ? Number(import.meta.env.VITE_REVERB_PORT) : (isSecure ? 443 : 8080),
      wssPort: import.meta.env.VITE_REVERB_PORT ? Number(import.meta.env.VITE_REVERB_PORT) : 443,
      forceTLS: isSecure,
      enabledTransports: ['ws', 'wss'],
      disableStats: true,
    });
  } catch (err) {
    // Silent fallback
  }
}

export default echoInstance;
