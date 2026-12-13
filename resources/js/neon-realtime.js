import { createRealtimeClient } from '@neon/realtime/client';

const realtimeUrl = import.meta.env.VITE_NEON_REALTIME_URL;

export const neonRealtimeClient = realtimeUrl
    ? createRealtimeClient({
        url: realtimeUrl,
        logLevel: import.meta.env.DEV ? 'warn' : 'error',
    })
    : null;

export async function fetchSealedPengajuanQuery() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const response = await fetch('/realtime/seal', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
        },
    });

    if (!response.ok) {
        throw new Error(`Gagal meminta sealed query (${response.status}).`);
    }

    return response.json();
}

export function renewBeforeExpiry(subscription, sealedQuery, fetchSealedQuery) {
    const RENEW_EARLY_MS = 10_000;
    const RETRY_MS = 1_000;
    let timer;
    let stopped = false;

    const schedule = (delay) => {
        clearTimeout(timer);
        if (!stopped) {
            timer = setTimeout(renew, delay);
        }
    };

    const scheduleBeforeExpiry = (expiresAt) => {
        schedule(Math.max(0, expiresAt - Date.now() - RENEW_EARLY_MS));
    };

    const stop = () => {
        stopped = true;
        clearTimeout(timer);
    };

    const renew = async () => {
        try {
            const next = await fetchSealedQuery();
            scheduleBeforeExpiry(next.expiresAt);
            subscription.renew(next).catch(stop);
        } catch {
            schedule(RETRY_MS);
        }
    };

    scheduleBeforeExpiry(sealedQuery.expiresAt);
    return stop;
}

export async function subscribePengajuanLive(onSnapshot) {
    if (!neonRealtimeClient) {
        return null;
    }

    const sealedQuery = await fetchSealedPengajuanQuery();
    const subscription = neonRealtimeClient.subscribe(sealedQuery);
    const stopRenewing = renewBeforeExpiry(subscription, sealedQuery, fetchSealedPengajuanQuery);
    const removeListener = onSnapshot ? subscription.onChange(onSnapshot) : null;

    const cleanup = () => {
        stopRenewing();
        removeListener?.();
        subscription.unsubscribe();
    };

    window.addEventListener('beforeunload', () => {
        cleanup();
        neonRealtimeClient.close();
    }, { once: true });

    return { subscription, cleanup };
}
