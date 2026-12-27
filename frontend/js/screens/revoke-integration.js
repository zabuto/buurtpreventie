import { html } from '../../vendor/lit-core.min.js';
import { call, NoConnection } from '../api.js';
import { Screen } from '../components/element.js';
import { t } from '../i18n.js';

/**
 * Asks whether to revoke one integration, which cannot be undone. Sends "done" once it is revoked, "attempt", "problem",
 * "failure" or "session-ended".
 */
class RevokeIntegration extends Screen {
    static get properties() {
        return { ...super.properties, integrationId: { attribute: false }, name: { state: true }, isGone: { state: true } };
    }

    constructor() {
        super();
        this.name = null;
        this.isGone = false;
        this.isRevoking = false;
    }

    connectedCallback() {
        super.connectedCallback();
        this.load();
    }

    get pageTitle() {
        return t('page.revoke_integration');
    }

    async load() {
        try {
            const { tokens } = await call('integrations');
            const integration = tokens.find(({ id }) => id === this.integrationId);
            this.name = integration ? integration.name : null;
            this.isGone = !integration;
        } catch (error) {
            if (this.isConnected) {
                this.send(...(error.status === 401 ? ['session-ended'] : ['failure', { error }]));
            }
        }
    }

    render() {
        return html`
            <div class="screen screen-modal">
                <h1 tabindex="-1">${this.pageTitle}</h1>
                ${this.name === null ? this.renderWithoutQuestion() : this.renderQuestion()}
            </div>
        `;
    }

    renderWithoutQuestion() {
        return this.isGone ? html`<p>${t('integrations.gone')}</p>` : html`<p class="hint">${t('confirm.loading')}</p>`;
    }

    renderQuestion() {
        const [before, after] = t('integrations.revoke_consequence').split('{name}');

        return html`
            <p class="integration-named">${before}<strong>${this.name}</strong>${after}</p>
            <div class="screen-actions">
                <button class="button button-danger" type="button" @click=${this.revoke}>${t('integrations.revoke')}</button>
            </div>
        `;
    }

    async revoke() {
        if (this.isRevoking) {
            return;
        }
        this.isRevoking = true;
        this.send('attempt');
        try {
            await call('revokeIntegration', { parameters: { tokenId: this.integrationId } });
            this.send('done', { path: '/account/integrations', text: t('integrations.revoked', { name: this.name }) });
        } catch (error) {
            await this.showFailure(error);
        } finally {
            this.isRevoking = false;
        }
    }

    /** A failure says that the integration still works: a member who thinks otherwise would leave it there. */
    async showFailure(error) {
        if (error.status === 401) {
            this.send('session-ended');
        } else if (error.status === 404) {
            await this.showGone();
        } else {
            const isOffline = error instanceof NoConnection;
            const state = t('integrations.not_revoked', { name: this.name });
            this.send('problem', { text: t(isOffline ? 'failure.no_connection_change' : 'failure.app_change', { state }), isOffline });
        }
    }

    /** The button that was tapped goes, so the focus moves to the heading. */
    async showGone() {
        this.name = null;
        this.isGone = true;
        await this.updateComplete;
        this.querySelector('h1').focus();
    }
}
customElements.define('bp-revoke-integration', RevokeIntegration);
