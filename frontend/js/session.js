import { ApiError, call } from './api.js';

const CODE_REQUEST = 'buurtpreventie.code-request';
const CODE_VALIDITY = 60 * 60 * 1000;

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

/** A phone belongs to one person and stays logged in. A wider screen may be shared, so there the session is short. */
export function remembersDevice() {
    return window.matchMedia('(max-width: 767px)').matches;
}

// A browser that refuses storage still gets to log in, as long as the page stays open.
let requestInMemory = null;

/**
 * Keeps the request for a login code on the device: a phone may close the app while its owner reads the mail, and the
 * code opens nothing without this request.
 */
export function keepCodeRequest(request) {
    requestInMemory = request;
    try {
        localStorage.setItem(CODE_REQUEST, JSON.stringify(request));
    } catch {
        // The copy in memory remains.
    }
}

/** The request for a code: { challengeId, email, returnTo, requestedAt }, or null when there is none that can work. */
export function codeRequest() {
    let request = requestInMemory;
    try {
        request = JSON.parse(localStorage.getItem(CODE_REQUEST)) || request;
    } catch {
        // The copy in memory counts.
    }
    if (request && Date.now() - request.requestedAt > CODE_VALIDITY) {
        forgetCodeRequest();
        return null;
    }

    return request;
}

export function forgetCodeRequest() {
    requestInMemory = null;
    try {
        localStorage.removeItem(CODE_REQUEST);
    } catch {
        // Nothing was stored either.
    }
}

/** Asks for a mail with a code; the answer is the same for an address the association does not know. */
export async function requestCode(email, returnTo) {
    const { challengeId } = await call('requestCode', { body: { email } });
    keepCodeRequest({ challengeId, email, returnTo, requestedAt: Date.now() });
}
