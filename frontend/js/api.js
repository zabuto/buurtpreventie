// The only file that talks to the API. FrontendApiContractTest reads this table and holds every row to the API
// description, so each endpoint stands on a line of its own.
const ENDPOINTS = {
    config: ['GET', '/config'],
    login: ['POST', '/auth/login'],
    logout: ['POST', '/auth/logout'],
    requestCode: ['POST', '/auth/login-code'],
    acceptInvitation: ['POST', '/auth/invitation'],
    verifyCode: ['POST', '/auth/login-code/verify'],
    confirm: ['POST', '/auth/confirm'],
    me: ['GET', '/me'],
    changeMe: ['PATCH', '/me'],
    setPassword: ['PUT', '/me/password'],
    exportMe: ['GET', '/me/export'],
    integrations: ['GET', '/me/tokens'],
    createIntegration: ['POST', '/me/tokens'],
    revokeIntegration: ['DELETE', '/me/tokens/{tokenId}'],
    activity: ['GET', '/me/activity'],
    myRounds: ['GET', '/me/rounds'],
    staffingGaps: ['GET', '/staffing-gaps'],
    signUp: ['PUT', '/rounds/{roundId}/walkers/me'],
    withdraw: ['DELETE', '/rounds/{roundId}/walkers/me'],
};

// Relative to the page, so the app also works in a folder of a website.
const BASE = '../api/v1';
const PROBLEM_TYPE = 'urn:buurtpreventie:problem:';
const ANSWER_WITHIN_IN_MS = 10_000;

/** The API refused the request; `code` names the reason, as docs/architecture.md lists them. */
export class ApiError extends Error {
    constructor(status, problem, retryAfter) {
        super(`The API answered ${status}.`);
        this.status = status;
        this.code = String(problem.type || '').replace(PROBLEM_TYPE, '');
        this.violations = problem.violations || [];
        this.problem = problem;
        this.retryAfter = retryAfter;
    }
}

/** The request did not reach the API. */
export class NoConnection extends Error {
}

/**
 * Safari on iOS 15 sends neither Origin nor Sec-Fetch-Site, so this header is what tells the API that the request
 * comes from the app itself: another site cannot set it.
 */
function csrfToken() {
    return Array.from(crypto.getRandomValues(new Uint8Array(18)), (byte) => byte.toString(16).padStart(2, '0')).join('');
}

function address(path, parameters, query) {
    const filled = path.replace(/\{(\w+)\}/g, (_, name) => encodeURIComponent(parameters[name]));
    const search = new URLSearchParams(query).toString();

    return BASE + filled + (search ? `?${search}` : '');
}

async function problemOf(response) {
    try {
        return await response.json();
    } catch {
        return {};
    }
}

/** The requests without an answer. */
const waiting = new Set();

/** Every other request waits for this, so none goes out during a logout. */
let logoutSettled = Promise.resolve();

/** As `fetch()`, for a request that a logout can wait for or cancel. */
async function send(url, { signal, ...options }) {
    const canceller = new AbortController();
    if (signal?.aborted) {
        canceller.abort();
    }
    signal?.addEventListener('abort', () => canceller.abort());
    const answer = fetch(url, { ...options, signal: canceller.signal });
    const request = { answer, canceller, isChange: options.method !== 'GET' };
    waiting.add(request);
    try {
        return await answer;
    } finally {
        waiting.delete(request);
    }
}

/** @throws {ApiError|NoConnection} */
async function answerOf(name, { parameters = {}, query = {}, body, language = document.documentElement.lang, signal } = {}) {
    if (name !== 'logout') {
        await logoutSettled;
    }

    const [method, path] = ENDPOINTS[name];
    const headers = { Accept: 'application/json', 'Accept-Language': language };
    if (method !== 'GET') {
        headers['csrf-token'] = csrfToken();
    }
    if (body) {
        headers['Content-Type'] = 'application/json';
    }

    let response;
    try {
        response = await send(address(path, parameters, query), { method, headers, body: body && JSON.stringify(body), signal });
    } catch (error) {
        throw new NoConnection(error.message);
    }
    if (!response.ok) {
        throw new ApiError(response.status, await problemOf(response), Number(response.headers.get('Retry-After')) || 0);
    }

    return response;
}

/**
 * Calls an endpoint of the table and gives its answer, or null for an answer without a body. The API answers in
 * `language`, that of the page unless the caller asks for another.
 *
 * @throws {ApiError|NoConnection}
 */
export async function call(name, options) {
    const response = await answerOf(name, options);

    return response.status === 204 ? null : response.json();
}

/** Waits for the changes that are being saved, but not longer than for the first screen. */
async function changesSaved() {
    const answers = [...waiting].filter(({ isChange }) => isChange).map(({ answer }) => answer);
    let timer;
    const limit = new Promise((resolve) => { timer = setTimeout(resolve, ANSWER_WITHIN_IN_MS); });
    await Promise.race([Promise.allSettled(answers), limit]);
    clearTimeout(timer);
}

function cancelWaiting() {
    waiting.forEach(({ canceller }) => canceller.abort());
}

/**
 * Logs out while no other request of this page is under way: the answer to one that the API handles later brings the
 * cookies of a new session. A browser ignores the cookies of a cancelled request.
 *
 * @throws {ApiError|NoConnection}
 */
export async function logOut() {
    let settle;
    logoutSettled = new Promise((resolve) => { settle = resolve; });
    try {
        await changesSaved();
        cancelWaiting();
        await call('logout');
    } finally {
        settle();
    }
}

/** As `call()`, for a request that the first screen waits for. */
export function callInTime(name, options) {
    return inTime((signal) => call(name, { ...options, signal }));
}

/**
 * Runs a request that the first screen waits for, with the signal that ends it: without an answer in time it counts as
 * no connection, so the button for 112 shows on a poor connection too. Not for a change, which may have been made when
 * the time is over. `AbortSignal.timeout()` is missing in Safari 15.
 *
 * @throws {ApiError|NoConnection}
 */
export async function inTime(request) {
    const limit = new AbortController();
    const timer = setTimeout(() => limit.abort(), ANSWER_WITHIN_IN_MS);
    try {
        return await request(limit.signal);
    } catch (error) {
        throw limit.signal.aborted ? new NoConnection(error.message) : error;
    } finally {
        clearTimeout(timer);
    }
}

/**
 * Fetches a file, with the name the API gives it.
 *
 * @throws {ApiError|NoConnection}
 */
export async function fetchFile(name) {
    const response = await answerOf(name);
    const [, fileName] = /filename="?([^";]+)/.exec(response.headers.get('Content-Disposition')) || [];

    return { fileName, contents: await response.blob() };
}
