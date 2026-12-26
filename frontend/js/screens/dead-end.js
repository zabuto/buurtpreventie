import { html, nothing } from '../../vendor/lit-core.min.js';
import { drawing } from '../components/icons.js';
import { Screen } from '../components/element.js';
import { t } from '../i18n.js';
import { goBack } from '../router.js';

const KINDS = {
    'page-not-found': { title: 'page_not_found.title', texts: ['page_not_found.text'], action: 'home' },
    'under-construction': { lead: 'under_construction.lead', texts: ['under_construction.text'], action: 'back' },
    error: { title: 'error.title', texts: ['error.text', 'error.advice'], action: 'retry' },
    'error-offline': { title: 'error_offline.title', texts: ['error_offline.text'], action: 'retry' },
};

/**
 * A page where the walker cannot go on: what is the matter, one button that helps and the way to Hulp en spoed. An
 * under-construction page carries the name of the page to come in `name`. "Try again" sends the event "retry", the
 * button to log out "log-out".
 */
class DeadEnd extends Screen {
    static get properties() {
        return { ...super.properties, kind: { type: String }, name: { type: String }, offersLogout: { type: Boolean } };
    }

    get pageTitle() {
        return this.name || t(KINDS[this.kind].title);
    }

    render() {
        const { lead, texts, action } = KINDS[this.kind];

        return html`
            <div class="screen screen-dead-end">
                <h1 tabindex="-1">${this.pageTitle}</h1>
                ${drawing(this.kind)}
                ${lead ? html`<p class="lead">${t(lead)}</p>` : nothing}
                ${texts.map((key) => html`<p>${t(key)}</p>`)}
                <div class="screen-actions">
                    ${this.renderAction(action)}
                    ${this.offersLogout ? this.renderLogout() : nothing}
                    ${this.member ? html`<a class="help-link" href="#/help">${t('page.help')}</a>` : nothing}
                </div>
            </div>
        `;
    }

    renderLogout() {
        return html`<button class="button button-outline" type="button" @click=${() => this.send('log-out')}>${t('account.log_out')}</button>`;
    }

    renderAction(action) {
        if (action === 'home') {
            return html`<a class="button" href="#/">${t('action.to_start')}</a>`;
        }
        if (action === 'back') {
            return html`<button class="button" type="button" @click=${goBack}>${t('action.back')}</button>`;
        }

        return html`<button class="button" type="button" @click=${() => this.send('retry')}>${t('action.retry')}</button>`;
    }
}
customElements.define('bp-dead-end', DeadEnd);
