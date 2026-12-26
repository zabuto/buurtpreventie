import { html, nothing } from '../../vendor/lit-core.min.js';
import { call, NoConnection } from '../api.js';
import { hasTexts, loadTexts, t } from '../i18n.js';
import { replacePage, routeOf } from '../router.js';
import { codeRequest, forgetCodeRequest, loadMember } from '../session.js';
import { applyTheme } from '../theme.js';
import { Element } from './element.js';
import { FocusInView } from './focus.js';
import { icon } from './icons.js';
import { noticeArea, problemBar } from './message.js';
import '../screens/dead-end.js';
import '../screens/login.js';
import '../screens/login-code.js';
import '../screens/start.js';

/** How long a notice without a button stays. */
const NOTICE_TIME = 6000;

const TABS = [
    { name: 'start', icon: 'home', href: '#/', label: 'page.start' },
    { name: 'calendar', icon: 'calendar', href: '#/calendar', label: 'page.calendar' },
    { name: 'my-rounds', icon: 'check', href: '#/my-rounds', label: 'page.my_rounds' },
];

/** The first letters of the first and the last word: "Mary V." is MV. */
function initials(name) {
    const words = (name || '').trim().split(/\s+/);
    const letters = words.length > 1 ? [words[0], words[words.length - 1]] : words;

    return letters.map((word) => word.charAt(0).toUpperCase()).join('');
}

/**
 * Everything around a screen: the settings of the association, who is logged in, and which screen the address asks for.
 *
 * A screen tells what happened with an event: "signed-in" ({ returnTo }), "code-requested", "session-ended", "notice"
 * ({ text, action }), "problem" ({ text, isOffline }), "failure" ({ error }) and "retry".
 */
class App extends Element {
    static get properties() {
        return {
            config: { state: true },
            member: { state: true },
            route: { state: true },
            failure: { state: true },
            isReady: { state: true },
            notice: { state: true },
            problem: { state: true },
        };
    }

    constructor() {
        super();
        this.isReady = false;
        this.tab = null;
        this.notice = null;
        this.problem = null;
        this.expiredEmail = '';
        new FocusInView(this);
        this.openRoute = this.openRoute.bind(this);
        this.addEventListener('signed-in', (event) => this.signIn(event.detail));
        this.addEventListener('code-requested', () => this.openCodePage());
        this.addEventListener('session-ended', () => this.endSession());
        this.addEventListener('notice', (event) => this.showNotice(event.detail));
        this.addEventListener('problem', (event) => this.showProblem(event.detail));
        this.addEventListener('failure', (event) => this.showFailure(event.detail.error));
        this.addEventListener('retry', () => this.start());
        this.openRoute();
    }

    connectedCallback() {
        super.connectedCallback();
        window.addEventListener('hashchange', this.openRoute);
        this.start();
    }

    disconnectedCallback() {
        window.removeEventListener('hashchange', this.openRoute);
        clearTimeout(this.noticeTimer);
        super.disconnectedCallback();
    }

    openRoute() {
        this.route = routeOf(location.hash);
        if (this.route.tab !== 'origin') {
            this.tab = this.route.tab || null;
        }
        this.notice = null;
        this.problem = null;
        if (this.member) {
            this.failure = null;
            this.leaveLogin();
        }
    }

    /** The login pages have nothing for a member who is logged in. */
    leaveLogin() {
        if (['login', 'login-code'].includes(this.route.screen)) {
            const path = this.returnPath();
            forgetCodeRequest();
            this.moveTo(path);
        }
    }

    /** The address may be that of the code page already, for a visitor whose request ended. */
    openCodePage() {
        if (this.route.screen === 'login-code') {
            this.openRoute();
        } else {
            location.hash = '#/login/code';
        }
    }

    moveTo(path) {
        if (path !== this.route.path) {
            replacePage(path);
            this.openRoute();
        }
    }

    async start() {
        try {
            this.config = await call('config');
            applyTheme(this.config);
            await loadTexts(this.config.language);
            this.member = await loadMember();
            this.failure = null;
            if (this.member) {
                this.leaveLogin();
            } else if (this.route.path === '/' && codeRequest()) {
                // A phone that closed the app while its owner read the mail opens it at the first page.
                this.moveTo('/login/code');
            }
        } catch (error) {
            if (!hasTexts()) {
                await this.loadFallbackTexts();
            }
            this.showFailure(error);
        }
        this.isReady = true;
    }

    /** Opens the page a visitor asked for, which is in the address or, for a login with a code, in the request. */
    async signIn(detail) {
        const path = (detail && detail.returnTo) || this.returnPath();
        try {
            const member = await loadMember();
            if (!member) {
                throw new Error('The API does not know the session it opened.');
            }
            forgetCodeRequest();
            this.expiredEmail = '';
            this.moveTo(path);
            this.member = member;
        } catch (error) {
            this.showFailure(error);
        }
    }

    /** The page to open after a login. */
    returnPath() {
        if (!this.route.signedOut) {
            return this.route.path;
        }
        const request = codeRequest();

        return (request && request.returnTo) || '/';
    }

    endSession() {
        if (!this.member) {
            return;
        }
        this.expiredEmail = this.member.email;
        this.member = null;
        this.notice = null;
        this.problem = null;
    }

    showFailure(error) {
        this.failure = error instanceof NoConnection ? 'error-offline' : 'error';
    }

    showNotice(notice) {
        clearTimeout(this.noticeTimer);
        this.problem = null;
        this.notice = notice;
        if (!notice.action) {
            this.noticeTimer = setTimeout(() => { this.notice = null; }, NOTICE_TIME);
        }
    }

    /** Takes the old text away first, so a screen reader also reads the same problem a second time. */
    async showProblem(problem) {
        this.problem = null;
        await this.updateComplete;
        this.problem = problem;
    }

    /** The button that closes the problem goes with it, so the focus needs another place. */
    closeProblem() {
        this.problem = null;
        this.querySelector('h1').focus();
    }

    /** Without the settings the language is unknown, so a failure is told in the language of the page. */
    async loadFallbackTexts() {
        try {
            await loadTexts(document.documentElement.lang);
        } catch {
            document.getElementById('load-failure').hidden = false;
        }
    }

    render() {
        if (!this.isReady || !hasTexts()) {
            return nothing;
        }

        return this.member ? this.renderPage() : this.renderSignedOut();
    }

    renderPage() {
        return html`
            <header class="top-bar">
                <div class="brand">
                    ${this.renderLogo()}
                    <div>
                        <span class="brand-kind">${t('app.name')}</span>
                        <span class="brand-name">${this.config && this.config.associationShortName}</span>
                    </div>
                </div>
                ${this.renderAccountLink()}
            </header>
            ${this.problem ? problemBar(this.problem, () => this.closeProblem()) : nothing}
            <main>${this.renderScreen()}</main>
            <div class="bottom">${noticeArea(this.notice)}${this.renderTabs()}</div>
        `;
    }

    renderSignedOut() {
        return html`
            <div class="signed-out">
                <header class="brand-block">
                    ${this.renderLogo()}
                    <span class="brand-kind">${t('app.name')}</span>
                    <span class="brand-name">${this.config && this.config.associationShortName}</span>
                </header>
                <main>${this.renderScreen()}</main>
                <footer class="signed-out-footer">
                    <p>${t('signed_out.help')}</p>
                    <p>${t('signed_out.emergency')} <strong>112</strong>.</p>
                    ${this.config && this.config.privacyUrl ? this.renderPrivacyLink() : nothing}
                </footer>
            </div>
        `;
    }

    renderPrivacyLink() {
        return html`
            <a href=${this.config.privacyUrl} target="_blank" rel="noopener">
                ${t('signed_out.privacy')}<span class="visually-hidden"> ${t('signed_out.new_tab')}</span>${icon('external')}
            </a>
        `;
    }

    renderLogo() {
        return this.config && this.config.logoUrl ? html`<img class="logo" src=${this.config.logoUrl} alt="">` : nothing;
    }

    renderAccountLink() {
        const letters = initials(this.member.displayName);

        return html`<a class="avatar" href="#/account" aria-label="${t('page.account')}, ${letters}"><span>${letters}</span></a>`;
    }

    renderTabs() {
        return html`
            <nav class="tabs" aria-label=${t('app.main_menu')}>
                ${TABS.map((tab) => html`
                    <a href=${tab.href} aria-current=${tab.name === this.tab ? 'page' : nothing}>${icon(tab.icon)}${t(tab.label)}</a>
                `)}
            </nav>
        `;
    }

    renderScreen() {
        if (this.failure) {
            return this.renderDeadEnd(this.failure);
        }
        if (!this.member && !(this.route.signedOut && this.route.screen === 'under-construction')) {
            return this.renderLogin();
        }

        switch (this.route.screen) {
            case 'start':
                return html`<bp-start .config=${this.config} .member=${this.member}></bp-start>`;
            case 'under-construction':
                return this.renderDeadEnd('under-construction', this.route.name);
            default:
                return this.renderDeadEnd('page-not-found');
        }
    }

    renderLogin() {
        const request = codeRequest();
        if (this.route.screen === 'login-code' && request) {
            return html`<bp-login-code .config=${this.config}></bp-login-code>`;
        }

        return html`
            <bp-login .config=${this.config} .email=${this.expiredEmail || (request && request.email) || ''}
                .returnTo=${this.returnPath()} .hasExpired=${this.expiredEmail !== ''}></bp-login>
        `;
    }

    renderDeadEnd(kind, name) {
        return html`
            <bp-dead-end .kind=${kind} .name=${name && t(name)} .config=${this.config} .member=${this.member}></bp-dead-end>
        `;
    }
}
customElements.define('bp-app', App);
