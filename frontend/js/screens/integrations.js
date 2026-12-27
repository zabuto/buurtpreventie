import { html, nothing } from '../../vendor/lit-core.min.js';
import { call, NoConnection } from '../api.js';
import { askForCode } from '../components/confirmation.js';
import { Screen } from '../components/element.js';
import { failureText } from '../components/message.js';
import { Refresh } from '../components/refresh.js';
import { dayOf, daysAfter, formatDate } from '../dates.js';
import { t } from '../i18n.js';
import { describeScopes } from '../scopes.js';

function hasExpired({ expiresAt }) {
    return new Date(expiresAt) <= new Date();
}

/** "laatst gebruikt gisteren" */
function lastUse({ lastUsedAt }) {
    if (!lastUsedAt) {
        return t('integrations.never_used');
    }
    const day = dayOf(lastUsedAt);
    const today = dayOf(new Date());
    if (day === today) {
        return t('integrations.used_today');
    }

    return day === daysAfter(today, -1) ? t('integrations.used_yesterday') : t('integrations.used_on', { date: formatDate(lastUsedAt) });
}

/**
 * The integrations of the member, each of which can be revoked, and the way to a new one. An expired one stays in the
 * list, so the member sees why a program stopped. Sends "attempt", "notice", "problem", "failure" or "session-ended".
 */
class Integrations extends Screen {
    static get properties() {
        return { ...super.properties, integrations: { state: true } };
    }

    constructor() {
        super();
        this.integrations = null;
        this.latestLoad = null;
        this.isRevoking = false;
        this.refresh = new Refresh(this, () => this.load());
    }

    connectedCallback() {
        super.connectedCallback();
        this.load();
    }

    get pageTitle() {
        return t('page.integrations');
    }

    /** Only the answer of the latest load counts: an older one may arrive later, with an integration revoked since. */
    async load() {
        const load = Symbol('load');
        this.latestLoad = load;
        const isOutdated = () => this.latestLoad !== load || !this.isConnected;
        try {
            const { tokens } = await call('integrations');
            if (!isOutdated()) {
                this.integrations = tokens;
                this.refresh.done();
            }
        } catch (error) {
            if (!isOutdated()) {
                this.showLoadFailure(error);
            }
        }
    }

    /** With a list on the screen a failure is a message; without one there is no page to show. */
    showLoadFailure(error) {
        if (error.status === 401) {
            this.send('session-ended');
        } else if (this.integrations) {
            this.send('problem', { text: failureText(error), isOffline: error instanceof NoConnection });
        } else {
            this.send('failure', { error });
        }
    }

    render() {
        return html`
            <div class="screen screen-integrations">
                <h1 tabindex="-1">${this.pageTitle}</h1>
                <p class="tile-detail">${t('integrations.intro')}</p>
                <p class="tile-detail">${t('integrations.secret')}</p>
                ${this.integrations ? this.renderIntegrations() : html`<p class="hint">${t('integrations.loading')}</p>`}
                <a class="button" href="#/account/integrations/new" @click=${askForCode}>${t('page.new_integration')}</a>
                <p class="hint">${t('integrations.new_hint')}</p>
            </div>
        `;
    }

    renderIntegrations() {
        const active = this.integrations.filter((integration) => !hasExpired(integration));
        const expired = this.integrations.filter(hasExpired);
        if (this.integrations.length === 0) {
            return html`<p class="card">${t('integrations.none')}</p>`;
        }

        return html`
            ${active.length > 0 ? this.renderGroup('active', t('integrations.active'), active) : nothing}
            ${expired.length > 0 ? this.renderGroup('expired', t('integrations.expired'), expired) : nothing}
        `;
    }

    renderGroup(id, title, integrations) {
        return html`
            <section class="card" aria-labelledby=${id}>
                <h2 class="group-heading" id=${id}>${title}</h2>
                <ul class="integrations" role="list">${integrations.map((integration) => this.renderIntegration(integration))}</ul>
            </section>
        `;
    }

    renderIntegration(integration) {
        const { name, scopes, expiresAt } = integration;
        const date = formatDate(expiresAt);
        const details = hasExpired(integration)
            ? [describeScopes(scopes), t('integrations.expired_on', { date })]
            : [describeScopes(scopes), t('integrations.expires_on', { date }), lastUse(integration)];

        return html`
            <li>
                <div>
                    <p class="lead">${name}</p>
                    <p class="integration-details">${details.join(' · ')}</p>
                </div>
                <button class="button button-outline button-remove" type="button" aria-label="${t('integrations.revoke')}, ${name}"
                    @click=${() => this.revoke(integration)}>${t('integrations.revoke')}</button>
            </li>
        `;
    }

    async revoke({ id, name }) {
        if (this.isRevoking) {
            return;
        }
        this.isRevoking = true;
        this.send('attempt');
        try {
            await call('revokeIntegration', { parameters: { tokenId: id } });
            this.send('notice', { text: t('integrations.revoked', { name }) });
            await this.loadAfterChange();
        } catch (error) {
            this.showRevokeFailure(error, t('integrations.not_revoked', { name }));
            if (error.status === 404) {
                await this.loadAfterChange();
            }
        } finally {
            this.isRevoking = false;
        }
    }

    /** The button that was tapped goes with its integration, so the focus moves to the heading. */
    async loadAfterChange() {
        if (!this.isConnected) {
            return;
        }
        await this.load();
        await this.updateComplete;
        const heading = this.querySelector('h1');
        if (heading) {
            heading.focus();
        }
    }

    /** `state` says what still holds: a member who thinks that a program lost its access would leave it there. */
    showRevokeFailure(error, state) {
        if (error.status === 401) {
            this.send('session-ended');
        } else if (error.status === 404) {
            this.send('problem', { text: error.problem.title });
        } else {
            const isOffline = error instanceof NoConnection;
            this.send('problem', { text: t(isOffline ? 'failure.no_connection_change' : 'failure.app_change', { state }), isOffline });
        }
    }
}
customElements.define('bp-integrations', Integrations);
