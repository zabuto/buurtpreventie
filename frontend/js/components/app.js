import { html, nothing } from '../../vendor/lit-core.min.js';
import { call, NoConnection } from '../api.js';
import { loadTexts, t } from '../i18n.js';
import { routeOf } from '../router.js';
import { loadMember } from '../session.js';
import { applyTheme } from '../theme.js';
import { Element } from './element.js';
import { icon } from './icons.js';
import '../screens/dead-end.js';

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

/** Everything around a screen: the settings of the association, who is logged in, and which screen the address asks for. */
class App extends Element {
    static get properties() {
        return {
            config: { state: true },
            member: { state: true },
            route: { state: true },
            failure: { state: true },
            isReady: { state: true },
        };
    }

    constructor() {
        super();
        this.isReady = false;
        this.tab = null;
        this.openRoute = this.openRoute.bind(this);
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
    }

    async start() {
        this.failure = null;
        try {
            this.config = await call('config');
            applyTheme(this.config);
            await loadTexts(this.config.language);
            this.member = await loadMember();
        } catch (error) {
            this.failure = error instanceof NoConnection ? 'error-offline' : 'error';
            await this.loadFallbackTexts();
        }
        this.isReady = true;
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
        if (!this.isReady) {
            return nothing;
        }

        return this.member || this.failure ? this.renderPage() : this.renderSignedOut();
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
                ${this.member ? this.renderAccountLink() : nothing}
            </header>
            <main>${this.renderScreen()}</main>
            ${this.member ? this.renderTabs() : nothing}
        `;
    }

    renderSignedOut() {
        return html`
            <div class="signed-out">
                <header class="brand-block">
                    ${this.renderLogo()}
                    <span class="brand-kind">${t('app.name')}</span>
                    <span class="brand-name">${this.config.associationShortName}</span>
                </header>
                <main>${this.renderScreen()}</main>
                <footer class="signed-out-footer">
                    <p>${t('signed_out.help')}</p>
                    <p>${t('signed_out.emergency')}</p>
                </footer>
            </div>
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
        const { screen, name } = this.route;
        if (!this.member) {
            return this.renderDeadEnd('under-construction', name || 'page.login');
        }

        return screen === 'page-not-found' ? this.renderDeadEnd(screen) : this.renderDeadEnd('under-construction', name || 'page.start');
    }

    renderDeadEnd(kind, name) {
        return html`
            <bp-dead-end .kind=${kind} .name=${name && t(name)} .config=${this.config} .member=${this.member} @retry=${this.start}></bp-dead-end>
        `;
    }
}
customElements.define('bp-app', App);
