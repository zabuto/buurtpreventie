import { ApiError, call } from './api.js';

/** The member logged in, or null for a visitor. */
export async function loadMember() {
    try {
        return await call('me');
    } catch (error) {
        if (error instanceof ApiError && error.status === 401) {
            return null;
        }
        throw error;
    }
}
