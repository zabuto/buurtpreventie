import { html, nothing } from '../../vendor/lit-core.min.js';
import { Screen } from '../components/element.js';
import { icon } from '../components/icons.js';
import { t } from '../i18n.js';
import { initials } from '../initials.js';

const SETTINGS = [
    { href: '#/account/details', icon: 'person', label: 'page.details' },
    { href: '#/account/notifications', icon: 'bell', label: 'page.notifications' },
    { href: '#/account/display', icon: 'contrast', label: 'page.display' },
    { href: '#/account/language', icon: 'globe', label: 'page.language' },
    { href: '#/account/integrations', icon: 'link', label: 'page.integrations' },
];

const INFORMATION = [
    { href: '#/help', icon: 'lifebuoy', label: 'page.help' },
    { href: '#/handbook', icon: 'book', label: 'page.handbook' },
    { href: '#/account/install-app', icon: 'phone', label: 'page.install_app' },
    { href: '#/account/activity', icon: 'history', label: 'page.activity' },
];

/** What GET /config gives for a build that recorded no version. */
const NO_VERSION = 'unknown';

/**
 * The way to everything about the member and the app. The title stands in the top bar, which the app around the screen
 * draws. Sends "log-out".
 */
class Account extends Screen {
    get pageTitle() {
        return t('page.account');
    }

    render() {
        return html`
            <div class="screen screen-account">
                <div class="identity">
                    <span class="identity-initials" aria-hidden="true">${initials(this.member.displayName)}</span>
                    <p>
                        <strong class="block">${this.member.name}</strong>
                        <span class="tile-detail">${this.member.email}</span>
                    </p>
                </div>
                <section aria-labelledby="settings">
                    <h2 class="group-heading" id="settings">${t('account.settings')}</h2>
                    <ul class="rows" role="list">${SETTINGS.map((row) => this.renderRow(row))}</ul>
                </section>
                <section aria-labelledby="information">
                    <h2 class="group-heading" id="information">${t('account.information')}</h2>
                    <ul class="rows" role="list">
                        ${INFORMATION.map((row) => this.renderRow(row))}
                        ${this.renderStatement(this.config.privacyUrl, 'shield', t('link.privacy'))}
                        ${this.renderStatement(this.config.accessibilityUrl, 'accessibility', t('link.accessibility'))}
                    </ul>
                </section>
                <div class="rows">
                    <button class="row" type="button" @click=${() => this.send('log-out')}>${icon('log-out')}<span>${t('account.log_out')}</span></button>
                </div>
                <p class="version">${this.version}</p>
            </div>
        `;
    }

    get version() {
        const { version } = this.config;

        return version === NO_VERSION ? t('account.no_version') : t('account.version', { version });
    }

    renderRow({ href, icon: name, label }) {
        return html`<li><a class="row" href=${href}>${icon(name)}<span>${t(label)}</span>${icon('chevron')}</a></li>`;
    }

    /** A page of the association itself, so without an address there is nothing to open. */
    renderStatement(url, name, label) {
        if (!url) {
            return nothing;
        }

        return html`
            <li>
                <a class="row" href=${url} target="_blank" rel="noopener">
                    ${icon(name)}<span>${label}<span class="visually-hidden"> ${t('link.new_tab')}</span></span>${icon('external')}
                </a>
            </li>
        `;
    }
}
customElements.define('bp-account', Account);
