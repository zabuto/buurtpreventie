import { html, nothing } from '../../vendor/lit-core.min.js';
import { callInTime, NoConnection } from '../api.js';
import { deviceLanguage, hasTexts, language, loadTexts, speak, t } from '../i18n.js';
import { initials } from '../initials.js';
import { replacePage, routeOf } from '../router.js';
import { codeRequest, Session } from '../session.js';
import { applyTheme } from '../theme.js';
import { Announcements } from './announcements.js';
import { RoomBetweenBars } from './bars.js';
import { Element } from './element.js';
import { FocusInView } from './focus.js';
import { icon } from './icons.js';
import { helpWithoutPage } from './message.js';
import '../screens/account.js';
import '../screens/activity.js';
import '../screens/dead-end.js';
import '../screens/details.js';
import '../screens/display.js';
import '../screens/download.js';
import '../screens/help.js';
import '../screens/install-app.js';
import '../screens/integrations.js';
import '../screens/language.js';
import '../screens/login.js';
import '../screens/login-code.js';
import '../screens/new-integration.js';
import '../screens/new-password.js';
import '../screens/notifications.js';
import '../screens/revoke-integration.js';
import '../screens/set-password.js';
import '../screens/start.js';
import '../screens/welcome.js';

const TABS = [
    { name: 'start', icon: 'home', href: '#/', label: 'page.start' },
    { name: 'calendar', icon: 'calendar', href: '#/calendar', label: 'page.calendar' },
    { name: 'my-rounds', icon: 'check', href: '#/my-rounds', label: 'page.my_rounds' },
];

/** The settings as a visitor gets them: GET /config gives these fields to a member alone. */
function forVisitor(config) {
    return { ...config, contact: { name: null, email: null, phone: null }, contactLinks: null, version: null, loggedIn: false };
}

/**
 * Everything around a screen: the settings of the association and which screen the address asks for. `session` knows who
 * is logged in, `announcements` what to tell outside a screen.
 *
 * The page Language alone gets a function, `choose`, as it has to know whether the choice held.
 *
 * A screen tells what happened with an event: "signed-in" ({ returnTo }), "invitation-ended" ({ text }),
 * "code-requested", "session-ended", "log-out", "member-changed" (the fields that changed), "done" ({ path, text }),
 * "notice" ({ text, action }), "problem" ({ text, isOffline }), "attempt", "failure" ({ error }) and "retry".
 */
class App extends Element {
    static get properties() {
        return {
            config: { state: true },
            route: { state: true },
            failure: { state: true },
            hasFailedAgain: { state: true },
            isReady: { state: true },
        };
    }

    constructor() {
        super();
        this.isReady = false;
        this.tab = null;
        this.visitorSettings = null;
        this.completeStarts = 0;
        this.session = new Session(this);
        this.announcements = new Announcements(this);
        new FocusInView(this);
        new RoomBetweenBars(this);
        this.openRoute = this.openRoute.bind(this);
        this.addEventListener('failure', (event) => this.showFailure(event.detail.error));
        this.addEventListener('retry', () => this.retry());
        this.addEventListener('done', (event) => this.leavePage(event.detail));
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
            this.clearFailure();
            this.session.leaveLogin();
        }
    }

    moveTo(path) {
        if (path !== this.route.path) {
            replacePage(path);
            this.openRoute();
        }
    }

    /**
     * For a page that has no more use: another one takes its place, and tells what was done. Without a `path` the walker
     * has left that page already, and stays where they are.
     */
    async leavePage({ path, text }) {
        if (path) {
            this.moveTo(path);
        }
        // A screen reader reads the notice only in an area that is there before it.
        await this.updateComplete;
        this.announcements.showNotice({ text });
    }

    /**
     * Welcome changes the address once the invitation is accepted; when the app fails right after, its route is not open
     * yet. A try that fails too leaves the same page, so the page says it.
     */
    async retry() {
        if (routeOf(location.hash).path !== this.route.path) {
            this.openRoute();
        }
        this.hasFailedAgain = false;
        await this.start();
        this.hasFailedAgain = Boolean(this.failure);
    }

    /**
     * The language of the phone comes first: it tells a failure too, and is what a visitor reads. "Try again" can start
     * a second time while the first waits for an answer; a failure counts only when no other start succeeded since.
     */
    async start() {
        const completeBefore = this.completeStarts;
        const isOutdated = () => this.completeStarts > completeBefore;
        try {
            if (!hasTexts()) {
                await loadTexts(deviceLanguage());
                speak(deviceLanguage());
            }
        } catch {
            document.getElementById('load-failure').hidden = false;
            return;
        }
        const failures = [];
        // Only settings from this start tell who is there: those in `config` can date from before a login.
        let isVisitor = false;
        try {
            this.applySettings(await this.loadSettings(language()));
            isVisitor = !this.config.loggedIn;
        } catch (error) {
            failures.push(error);
        }
        try {
            await this.session.restore({ isVisitor, isOutdated });
        } catch (error) {
            failures.push(error);
        }
        if (failures.length === 0) {
            this.completeStarts += 1;
        } else if (!isOutdated()) {
            this.showFailure(failures[0]);
        }
        this.isReady = true;
    }

    /**
     * What `applySettings()` needs to show the app in a language: the settings and the texts. Those in the language of
     * the phone are kept for a visitor too, so a logout needs no connection.
     */
    async loadSettings(wanted) {
        const [config] = await Promise.all([callInTime('config', { language: wanted }), loadTexts(wanted)]);
        if (wanted === deviceLanguage()) {
            this.visitorSettings = { config: forVisitor(config), language: wanted };
        }

        return { config, language: wanted };
    }

    /** Shows the settings; every screen has them as a property, so the one on the screen changes language with them. */
    applySettings(settings) {
        speak(settings.language);
        this.config = settings.config;
        applyTheme(settings.config);
    }

    /** Leaves nothing in memory that only a member gets. Without settings from the start, there is nothing to replace. */
    showVisitorSettings() {
        if (this.visitorSettings) {
            this.applySettings(this.visitorSettings);
        }
    }

    /** Takes the page away and renders it anew, so no field keeps what somebody typed. */
    async startPageAfresh() {
        if (!this.isReady) {
            return;
        }
        this.isReady = false;
        await this.updateComplete;
        this.isReady = true;
    }

    /** Without the settings no page but SOS and contact can show, so that failure stays. */
    clearFailure() {
        if (this.config) {
            this.failure = null;
        }
    }

    showFailure(error) {
        this.hasFailedAgain = false;
        this.failure = error instanceof NoConnection ? 'error-offline' : 'error';
    }

    render() {
        if (!this.isReady) {
            return nothing;
        }

        if (this.isUnrecognised) {
            return this.renderUnrecognised();
        }

        return this.session.member && !this.route.loginFrame ? this.renderPage() : this.renderLoginFrame();
    }

    /** The app failed, and could not find out who is there: a member, or a visitor. */
    get isUnrecognised() {
        return this.failure === 'error' && this.isDeadEnd && !this.session.member && !this.session.isVisitor;
    }

    /** SOS and contact shows whatever fails, because it has the only button for 112; only a visitor has to log in. */
    get isDeadEnd() {
        return Boolean(this.failure) && (this.route.screen !== 'help' || this.session.isVisitor);
    }

    /** A page for one step has one way out besides finishing it. Asking for a code is such a step of a longer page. */
    get isModal() {
        const { isModal, confirmsFirst } = this.route;
        const isConfirming = confirmsFirst && !this.session.member.recentlyAuthenticated;

        return Boolean(isModal || isConfirming) && !this.isDeadEnd;
    }

    renderPage() {
        return html`
            ${this.renderTopBar()}
            ${this.announcements.renderProblem()}
            <main>${this.renderScreen()}</main>
            <div class="bottom">${this.announcements.renderNotice()}${this.isModal ? nothing : this.renderTabs()}</div>
        `;
    }

    /** The bars of a page without what is in them: that belongs to one association or one member. */
    renderUnrecognised() {
        return html`
            <header class="top-bar"><div class="brand brand-bare"><span class="brand-kind">${t('app.name')}</span></div></header>
            <main><bp-dead-end .kind=${this.failure} .isUnrecognised=${true} .hasFailedAgain=${this.hasFailedAgain}></bp-dead-end></main>
            <div class="bottom"><div class="tabs tabs-empty" aria-hidden="true"></div></div>
        `;
    }

    renderTopBar() {
        if (!this.isDeadEnd && this.route.titleInBar) {
            return this.renderTitleBar();
        }

        return !this.isDeadEnd && this.route.back ? this.renderBackBar(this.route.back) : this.renderBrandBar();
    }

    renderBrandBar() {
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
        `;
    }

    renderTitleBar() {
        return html`<header class="top-bar top-bar-title"><h1 tabindex="-1">${t(this.route.name)}</h1>${this.renderAccountLink()}</header>`;
    }

    renderBackBar({ href, label }) {
        return html`
            <header class="top-bar top-bar-back">
                <a class="back-link" href=${href}>${this.isModal ? t('action.cancel') : html`${icon('back')}<span>${t(label)}</span>`}</a>
                ${this.renderAccountLink()}
            </header>
        `;
    }

    /** Around every page for a visitor, and around choosing a password after an invitation. */
    renderLoginFrame() {
        return html`
            <div class="signed-out">
                <header class="brand-block">
                    ${this.renderLogo()}
                    <span class="brand-kind">${t('app.name')}</span>
                    <span class="brand-name">${this.config && this.config.associationShortName}</span>
                </header>
                <main>${this.renderScreen()}</main>
                <footer class="signed-out-footer">
                    ${helpWithoutPage()}
                    ${this.config && this.config.privacyUrl && !this.isInvitation ? this.renderPrivacyLink() : nothing}
                </footer>
            </div>
        `;
    }

    /**
     * Whether the frame shows Welcome or the page to choose a password. On the address of that page a visitor gets the
     * login page, and a member whose login is too long ago the page for a code.
     */
    get isInvitation() {
        return Boolean(this.route.loginFrame && (this.route.signedOut || (this.session.member && !this.needsCode)));
    }

    /** Whether the login of a member is too long ago to choose a password after an invitation. */
    get needsCode() {
        const { member } = this.session;

        return Boolean(this.route.screen === 'set-password' && member && !member.recentlyAuthenticated);
    }

    renderPrivacyLink() {
        return html`
            <a href=${this.config.privacyUrl} target="_blank" rel="noopener">
                ${t('link.privacy')}<span class="visually-hidden"> ${t('link.new_tab')}</span>${icon('external')}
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
        if (this.isDeadEnd) {
            return this.renderDeadEnd(this.failure);
        }
        if (!this.failure && !this.session.member && this.route.screen !== 'welcome') {
            return this.renderLogin();
        }

        switch (this.route.screen) {
            case 'start':
                return html`<bp-start .config=${this.config} .member=${this.session.member}></bp-start>`;
            case 'account':
                return html`<bp-account .config=${this.config} .member=${this.session.member}></bp-account>`;
            case 'details':
                return html`<bp-details .config=${this.config} .member=${this.session.member}></bp-details>`;
            case 'new-password':
                return html`<bp-new-password .config=${this.config} .member=${this.session.member}></bp-new-password>`;
            case 'download':
                return html`<bp-download .config=${this.config} .member=${this.session.member}></bp-download>`;
            case 'notifications':
                return html`<bp-notifications .config=${this.config} .member=${this.session.member}></bp-notifications>`;
            case 'display':
                return html`<bp-display .config=${this.config} .member=${this.session.member}></bp-display>`;
            case 'language':
                return html`
                    <bp-language .config=${this.config} .member=${this.session.member}
                        .choose=${(wanted) => this.session.chooseLanguage(wanted)}></bp-language>
                `;
            case 'integrations':
                return html`<bp-integrations .config=${this.config} .member=${this.session.member}></bp-integrations>`;
            case 'new-integration':
                return html`<bp-new-integration .config=${this.config} .member=${this.session.member}></bp-new-integration>`;
            case 'revoke-integration':
                return html`
                    <bp-revoke-integration .config=${this.config} .member=${this.session.member} .integrationId=${this.route.parameter}>
                    </bp-revoke-integration>
                `;
            case 'activity':
                return html`<bp-activity .config=${this.config} .member=${this.session.member}></bp-activity>`;
            case 'install-app':
                return html`<bp-install-app .config=${this.config} .member=${this.session.member}></bp-install-app>`;
            case 'help':
                return html`<bp-help .config=${this.config} .member=${this.session.member} .failure=${this.failure}
                        .hasFailedAgain=${this.hasFailedAgain}></bp-help>`;
            case 'welcome':
                return html`
                    <bp-welcome .config=${this.config} .member=${this.session.member} .secret=${this.route.parameter}></bp-welcome>
                `;
            case 'set-password':
                return this.needsCode
                    ? html`<bp-login-code .config=${this.config} .member=${this.session.member}></bp-login-code>`
                    : html`<bp-set-password .config=${this.config} .member=${this.session.member}></bp-set-password>`;
            case 'under-construction':
                return this.renderDeadEnd('under-construction', this.route.name);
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
                .returnTo=${this.session.returnPath()} .reason=${this.session.loginReason}></bp-login>
        `;
    }

    renderDeadEnd(kind, name) {
        return html`
            <bp-dead-end .kind=${kind} .name=${name && t(name)} .config=${this.config}
                .isVisitor=${this.session.isVisitor} .hasFailedAgain=${this.hasFailedAgain}></bp-dead-end>
        `;
    }
}
customElements.define('bp-app', App);
