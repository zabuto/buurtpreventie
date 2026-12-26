import { html, nothing } from '../../vendor/lit-core.min.js';
import { call, NoConnection } from '../api.js';
import { hasTexts, loadTexts, t } from '../i18n.js';
import { replacePage, routeOf } from '../router.js';
import { codeRequest, Session } from '../session.js';
import { applyTheme } from '../theme.js';
import { Announcements } from './announcements.js';
import { Element } from './element.js';
import { FocusInView } from './focus.js';
import { icon } from './icons.js';
import '../screens/dead-end.js';
import '../screens/login.js';
import '../screens/login-code.js';
import '../screens/start.js';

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
 * Everything around a screen: the settings of the association and which screen the address asks for. `session` knows who
 * is logged in, `announcements` what to tell outside a screen.
 *
 * A screen tells what happened with an event: "signed-in" ({ returnTo }), "code-requested", "session-ended", "log-out",
 * "notice" ({ text, action }), "problem" ({ text, isOffline }), "failure" ({ error }) and "retry".
 */
class App extends Element {
    static get properties() {
        return {
            config: { state: true },
            route: { state: true },
            failure: { state: true },
            isReady: { state: true },
        };
    }

    constructor() {
        super();
        this.isReady = false;
        this.tab = null;
        this.session = new Session(this);
        this.announcements = new Announcements(this);
        new FocusInView(this);
        this.openRoute = this.openRoute.bind(this);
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
        super.disconnectedCallback();
    }

    openRoute() {
        this.route = routeOf(location.hash);
        if (this.route.tab !== 'origin') {
            this.tab = this.route.tab || null;
        }
        this.announcements.clear();
        if (this.session.member) {
            this.failure = null;
            this.session.leaveLogin();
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
            await this.session.restore();
        } catch (error) {
            if (!hasTexts()) {
                await this.loadFallbackTexts();
            }
            this.showFailure(error);
        }
        this.isReady = true;
    }

    showFailure(error) {
        this.failure = error instanceof NoConnection ? 'error-offline' : 'error';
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

        return this.session.member ? this.renderPage() : this.renderSignedOut();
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
            ${this.announcements.renderProblem()}
            <main>${this.renderScreen()}</main>
            <div class="bottom">${this.announcements.renderNotice()}${this.renderTabs()}</div>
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
        const letters = initials(this.session.member.displayName);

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
        if (!this.session.member && !(this.route.signedOut && this.route.screen === 'under-construction')) {
            return this.renderLogin();
        }

        switch (this.route.screen) {
            case 'start':
                return html`<bp-start .config=${this.config} .member=${this.session.member}></bp-start>`;
            case 'under-construction':
                return this.renderDeadEnd('under-construction', this.route.name, this.route.offersLogout);
            default:
                return this.renderDeadEnd('page-not-found');
        }
    }

    renderLogin() {
        const { expiredEmail } = this.session;
        const request = codeRequest();
        if (this.route.screen === 'login-code' && request) {
            return html`<bp-login-code .config=${this.config}></bp-login-code>`;
        }

        return html`
            <bp-login .config=${this.config} .email=${expiredEmail || (request && request.email) || ''}
                .returnTo=${this.session.returnPath()} .hasExpired=${expiredEmail !== ''}></bp-login>
        `;
    }

    renderDeadEnd(kind, name, offersLogout = false) {
        return html`
            <bp-dead-end .kind=${kind} .name=${name && t(name)} .offersLogout=${offersLogout} .config=${this.config}
                .member=${this.session.member}></bp-dead-end>
        `;
    }
}
customElements.define('bp-app', App);
