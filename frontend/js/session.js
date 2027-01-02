import { ApiError, call, callInTime, logOut, NoConnection } from './api.js';
import { deviceLanguage, language, t } from './i18n.js';

const CODE_REQUEST = 'buurtpreventie.code-request';
const CODE_VALIDITY_IN_MS = 60 * 60 * 1000;
const LOGIN = 'buurtpreventie.logged-in';
const LOGOUT = 'buurtpreventie.logged-out';
/** In place of an id when the app could not ask who logged in: no tab shows this member. */
const UNKNOWN_MEMBER = 'unknown';

/** The member logged in, or null for a visitor. */
export async function loadMember() {
    try {
        return await callInTime('me');
    } catch (error) {
        if (error instanceof ApiError && error.status === 401) {
            return null;
        }
        throw error;
    }
}

/** A member who chose no language yet reads the app in that of the phone, as a visitor does. */
function languageOf(member) {
    return member.language || deviceLanguage();
}

/**
 * Keeps the language on the screen for a member who has none, so their mail comes in it too. A failure is told to
 * nobody: the member did not ask for this, and the next start tries it.
 */
function keepLanguage(member) {
    if (member.language === null) {
        call('changeMe', { body: { language: language() } }).catch(() => {});
    }
}

/**
 * A phone belongs to one person and stays logged in. A wider screen may be shared, so there the session is short. Zoom
 * makes the window of a computer as narrow as a phone, so the width counts only with a touch screen.
 */
export function remembersDevice() {
    return window.matchMedia('(max-width: 767px) and (pointer: coarse)').matches;
}

// A browser that refuses storage still gets to log in, as long as the page stays open.
let requestInMemory = null;

/**
 * Keeps the request for a code on the device: a phone may close the app while its owner reads the mail, and the code
 * opens nothing without this request. A code to confirm a session is a login code too, so both have this one place.
 */
export function keepCodeRequest(request) {
    requestInMemory = request;
    try {
        localStorage.setItem(CODE_REQUEST, JSON.stringify(request));
    } catch {
        // The copy in memory remains.
    }
}

function keptCodeRequest() {
    try {
        return JSON.parse(localStorage.getItem(CODE_REQUEST)) || requestInMemory;
    } catch {
        return requestInMemory;
    }
}

/** The request for a code: { challengeId, email, returnTo, requestedAt }, or null when there is none that can work. */
export function codeRequest() {
    forgetExpiredCodeRequest();

    return keptCodeRequest();
}

/** It holds an email address, and for a member who is logged in no screen asks for it. */
function forgetExpiredCodeRequest() {
    const request = keptCodeRequest();
    if (request && Date.now() - request.requestedAt > CODE_VALIDITY_IN_MS) {
        forgetCodeRequest();
    }
}

export function forgetCodeRequest() {
    requestInMemory = null;
    try {
        localStorage.removeItem(CODE_REQUEST);
    } catch {
        // Nothing was stored either.
    }
}

/**
 * Tells the other tabs that a member logged in or out, as they share the session. The browser hands them the value
 * although it is gone at once, so the device keeps nothing of the member.
 */
function announce(key, memberId) {
    try {
        localStorage.setItem(key, memberId);
        localStorage.removeItem(key);
    } catch {
        // Without storage the other tabs find out when they are loaded.
    }
}

// Until when the API refuses each way to log in. The screens for it replace each other, so this is kept outside them.
const refusedUntil = { login: 0, requestCode: 0 };

/** Makes one of these requests, and keeps how long to wait after too many of them. */
async function callLimited(operation, body) {
    try {
        return await call(operation, { body });
    } catch (error) {
        if (error.status === 429) {
            refusedUntil[operation] = Date.now() + error.retryAfter * 1000;
        }
        throw error;
    }
}

/** Whether a screen can offer the password: not after too many wrong ones, until the wait is over. */
export function canUsePassword() {
    return refusedUntil.login <= Date.now();
}

/** Whether a screen can offer a code: not after too many requests for one, until the wait is over. */
export function canRequestCode() {
    return refusedUntil.requestCode <= Date.now();
}

export async function logInWithPassword(email, password) {
    await callLimited('login', { email, password, rememberMe: remembersDevice() });
}

/** Asks for a mail with a code; the answer is the same for an address the association does not know. */
export async function requestCode(email, returnTo) {
    const { challengeId } = await callLimited('requestCode', { email });
    keepCodeRequest({ challengeId, email, returnTo, requestedAt: Date.now() });
}

/** The pages for logging in, which have nothing for a member who is logged in. */
const LOGIN_SCREENS = ['login', 'login-code'];

/**
 * Who is logged in, and the way in and out. The app around the screens gives its `route`, and this class moves it to
 * another page where a login starts or ends.
 */
export class Session {
    constructor(app) {
        this.app = app;
        this.member = null;
        /** Whether the API said that nobody is logged in; without a member and without this, it could not be asked. */
        this.isVisitor = false;
        this.expiredEmail = '';
        this.endedInvitation = '';
        this.isLoggingOut = false;
        /** Whether a login just succeeded, also with an invitation, and the page of the member is on its way. */
        this.isOpening = false;
        /** How many logouts there were: an answer asked for before one tells nothing about who is there after it. */
        this.logouts = 0;
        app.addEventListener('signed-in', (event) => this.open(event.detail));
        app.addEventListener('invitation-ended', (event) => this.refuseInvitation(event.detail.text));
        app.addEventListener('code-requested', () => this.openCodePage());
        app.addEventListener('session-ended', () => this.expire());
        app.addEventListener('member-changed', (event) => this.changeMember(event.detail));
        app.addEventListener('log-out', () => this.logOut());
        window.addEventListener('storage', (event) => this.followOtherTab(event));
    }

    /**
     * Reads who is logged in, at the start of a visit and with "Try again". The member is known before the settings in
     * their language arrive, and without any settings: a failure of those leaves the way to SOS and contact.
     * GET /me is not for a visitor: every browser writes its answer, a 401, in the console as an error.
     */
    async restore({ isVisitor, isOutdated }) {
        forgetExpiredCodeRequest();
        const { logouts } = this;
        try {
            const member = isVisitor ? null : await loadMember();
            this.member = this.logouts === logouts ? member : null;
        } catch (error) {
            if (!isOutdated()) {
                this.isVisitor = false;
                this.app.requestUpdate();
            }
            throw error;
        }
        if (!this.member) {
            this.welcomeVisitor();
            return;
        }
        this.isVisitor = false;
        const own = languageOf(this.member);
        if (this.app.config && own !== language()) {
            const settings = await this.app.loadSettings(own);
            if (this.logouts !== logouts) {
                this.welcomeVisitor();
                return;
            }
            this.app.applySettings(settings);
        }
        this.app.clearFailure();
        this.app.requestUpdate();
        keepLanguage(this.member);
        this.leaveLogin();
    }

    /** A phone that closed the app while its owner read the mail opens it at the first page. */
    welcomeVisitor() {
        this.showVisitor();
        this.app.clearFailure();
        if (this.app.route.path === '/' && codeRequest()) {
            this.app.moveTo('/login/code');
        }
    }

    /**
     * Opens the page a visitor asked for, which is in the address or, for a login with a code, in the request. The
     * settings are fetched once more, as only a member gets all of them. Everything is there before the screen changes,
     * so the page of the login never shows in the language of the member. An invitation can take the place of the session
     * of another member, whose details must not show on that of the new one when a request fails. The other tabs hear of
     * the login then too, as their requests are those of the new member already. A logout there ends the login here,
     * so an answer that arrives after it shows nothing of the member.
     */
    async open(detail) {
        const { logouts } = this;
        const path = (detail && detail.returnTo) || this.returnPath();
        this.member = null;
        this.isVisitor = false;
        this.isOpening = true;
        let memberId = UNKNOWN_MEMBER;
        try {
            const member = await loadMember();
            if (!member) {
                throw new Error('The API does not know the session it opened.');
            }
            memberId = member.id;
            const settings = await this.app.loadSettings(languageOf(member));
            if (this.logouts !== logouts) {
                return;
            }
            forgetCodeRequest();
            this.expiredEmail = '';
            this.endedInvitation = '';
            this.app.moveTo(path);
            this.app.applySettings(settings);
            this.member = member;
            this.app.requestUpdate();
            keepLanguage(member);
        } catch (error) {
            if (this.logouts !== logouts) {
                return;
            }
            this.app.showFailure(error);
        } finally {
            this.isOpening = false;
        }
        announce(LOGIN, memberId);
    }

    /**
     * Somebody logged in elsewhere in this browser: every request is theirs from then on, so the page is too. After a
     * logout there, nothing of the member stays here either, also while this tab still asks who is there. An invitation
     * in the address is for whoever reads it, so that page stays.
     */
    followOtherTab({ key, newValue }) {
        if (!newValue) {
            return;
        }
        if (key === LOGIN && newValue !== (this.member && this.member.id)) {
            location.reload();
        } else if (key === LOGOUT && (!this.isVisitor || this.expiredEmail)) {
            this.app.announcements.clear();
            if (this.app.route.screen === 'welcome' && !this.isOpening) {
                this.forgetMember();
            } else {
                this.leave();
            }
        }
    }

    /** A member who is logged in needs no invitation; `moveTo()` leads them on to Start. */
    refuseInvitation(reason) {
        this.endedInvitation = this.member ? '' : reason;
        this.app.moveTo('/login');
    }

    /** Why the login page shows, when a visitor did not ask for it. */
    get loginReason() {
        return this.endedInvitation || (this.expiredEmail ? t('login.expired') : '');
    }

    /**
     * Shows the app in another language and keeps it for the mails. Nothing changes when the texts, the settings or the
     * saving fail.
     */
    async chooseLanguage(wanted) {
        const settings = await this.app.loadSettings(wanted);
        await call('changeMe', { body: { language: wanted } });
        // A member who logged out in the meantime keeps the settings of a visitor.
        if (this.member) {
            this.app.applySettings(settings);
            this.changeMember({ language: wanted });
        }
    }

    /** Takes over what the member changed, so the next screen has it without another request. */
    changeMember(changes) {
        if (this.member) {
            this.member = { ...this.member, ...changes };
            this.app.requestUpdate();
        }
    }

    /** The page and the email address stay, so the same member can log in and go on. */
    expire() {
        if (!this.member) {
            return;
        }
        this.expiredEmail = this.member.email;
        this.app.announcements.clear();
        this.showVisitor();
    }

    /** The settings and texts in the language of the phone are there since the start. */
    showVisitor() {
        this.member = null;
        this.isVisitor = true;
        this.app.showVisitorSettings();
        this.app.requestUpdate();
    }

    /**
     * The next person on this device may be another one, so the login page has nothing filled in and leads to Start.
     */
    leave() {
        this.forgetMember();
        this.app.moveTo('/login');
        this.app.startPageAfresh();
    }

    forgetMember() {
        this.logouts += 1;
        forgetCodeRequest();
        this.expiredEmail = '';
        this.showVisitor();
    }

    /** Logs out at the walker's own request. */
    async logOut() {
        if (this.isLoggingOut) {
            return;
        }
        this.isLoggingOut = true;
        try {
            const { id } = this.member;
            await logOut();
            announce(LOGOUT, id);
            this.leave();
        } catch (error) {
            this.showLogoutFailure(error);
        } finally {
            this.isLoggingOut = false;
        }
    }

    showLogoutFailure(error) {
        const isOffline = error instanceof NoConnection;
        const state = t('account.still_logged_in');
        const text = isOffline ? t('failure.no_connection_change', { state }) : t('failure.app_change', { state });
        this.app.announcements.showProblem({ text, isOffline });
    }

    leaveLogin() {
        if (LOGIN_SCREENS.includes(this.app.route.screen)) {
            const path = this.returnPath();
            forgetCodeRequest();
            this.app.moveTo(path);
        }
    }

    /** The address may be that of the code page already, for a visitor whose request ended. */
    openCodePage() {
        if (this.app.route.screen === 'login-code') {
            this.app.openRoute();
        } else {
            location.hash = '#/login/code';
        }
    }

    /** The page to open after a login. An address the app does not know may hold a secret, so it is not kept. */
    returnPath() {
        const { screen, signedOut, path } = this.app.route;
        if (screen === 'page-not-found') {
            return '/';
        }
        if (!signedOut) {
            return path;
        }
        const request = codeRequest();

        return (request && request.returnTo) || '/';
    }
}
