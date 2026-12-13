import { createAuthClient } from '@neon/auth';

const authBaseUrl = import.meta.env.VITE_NEON_AUTH_URL;

export const neonAuthClient = authBaseUrl ? createAuthClient(authBaseUrl) : null;

export async function signUpWithNeon({ email, password, name }) {
    if (!neonAuthClient) {
        throw new Error('VITE_NEON_AUTH_URL belum dikonfigurasi.');
    }

    const result = await neonAuthClient.signUp.email({ email, password, name });
    if (result?.error) {
        throw new Error(result.error.message || 'Gagal mendaftar di Neon Auth.');
    }

    return result.data;
}

export async function signInWithNeon({ email, password }) {
    if (!neonAuthClient) {
        throw new Error('VITE_NEON_AUTH_URL belum dikonfigurasi.');
    }

    const result = await neonAuthClient.signIn.email({ email, password });
    if (result?.error) {
        throw new Error(result.error.message || 'Gagal login di Neon Auth.');
    }

    return result.data;
}

export async function exchangeNeonToken() {
    if (!neonAuthClient) {
        throw new Error('VITE_NEON_AUTH_URL belum dikonfigurasi.');
    }

    const { data, error } = await neonAuthClient.token();
    if (error || !data?.token) {
        throw new Error(error?.message || 'Token Neon Auth tidak tersedia.');
    }

    const response = await fetch('/auth/neon/exchange', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Authorization: `Bearer ${data.token}`,
            Accept: 'application/json',
        },
    });

    if (!response.ok) {
        throw new Error(`Gagal menukar token Neon Auth (${response.status}).`);
    }

    return response.json();
}
