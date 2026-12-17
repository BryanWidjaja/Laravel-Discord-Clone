import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const DEFAULT_PUSHER_CLUSTER = 'ap1';
const DEFAULT_REVERB_PORT = 8080;

function createPusherEcho() {
    return new Echo({
        broadcaster: 'pusher',
        key: import.meta.env.VITE_PUSHER_APP_KEY,
        cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER || DEFAULT_PUSHER_CLUSTER,
        forceTLS: true
    });
}

function createReverbEcho(reverbKey) {
    const reverbScheme = import.meta.env.VITE_REVERB_SCHEME || 'http';
    const reverbPort = Number(import.meta.env.VITE_REVERB_PORT || DEFAULT_REVERB_PORT);

    return new Echo({
        broadcaster: 'reverb',
        key: reverbKey,
        wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
        wsPort: reverbPort,
        wssPort: reverbPort,
        forceTLS: reverbScheme === 'https',
        enabledTransports: ['ws', 'wss']
    });
}

export function initEcho() {
    if (window.Echo) {
        return window.Echo;
    }

    const driver = import.meta.env.VITE_BROADCAST_DRIVER || 'reverb';

    if (driver !== 'reverb' && driver !== 'pusher') {
        return null;
    }

    window.Pusher = Pusher;

    if (driver === 'pusher' && import.meta.env.VITE_PUSHER_APP_KEY) {
        window.Echo = createPusherEcho();

        return window.Echo;
    }

    const reverbKey = import.meta.env.VITE_REVERB_APP_KEY;

    if (! reverbKey) {
        return null;
    }

    window.Echo = createReverbEcho(reverbKey);

    return window.Echo;
}
