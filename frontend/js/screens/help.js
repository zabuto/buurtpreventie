import { html, nothing } from '../../vendor/lit-core.min.js';
import { Screen } from '../components/element.js';
import { icon } from '../components/icons.js';
import { errorMessage } from '../components/message.js';
import { t } from '../i18n.js';
import { paragraphsOf } from '../paragraphs.js';
import { callAddress, EMERGENCY_NUMBER, phoneNumbersIn } from '../phone-numbers.js';

/**
 * Spoed en contact: whom to call in an emergency, where to report something and how to reach the coordinator. This is
 * the only page with a button for 112, and it always has exactly one, also when `failure` says that the settings could
 * not be fetched. "Try again" sends the event "retry".
 */
class Help extends Screen {
    static get properties() {
        return { ...super.properties, failure: { type: String } };
    }

    get pageTitle() {
        return t('page.help');
    }

    /** "Try again" goes away once it worked, and the focus with it, so the page counts as another one. */
    updated(changed) {
        if (changed.get('failure') && !this.failure) {
            this.shownPage = null;
        }
        super.updated(changed);
    }

    render() {
        const { emergencyText = [], contactLinks, contact } = this.config || {};

        return html`
            <div class="screen screen-help">
                <h1 tabindex="-1">${this.pageTitle}</h1>
                ${this.renderEmergency(emergencyText)}
                ${this.failure ? this.renderFailure() : nothing}
                ${contactLinks && contactLinks.length > 0 ? this.renderContactLinks(contactLinks) : nothing}
                ${contact && (contact.phone || contact.email) ? this.renderCoordinator(contact) : nothing}
            </div>
        `;
    }

    /** The button for 112 stands below the first paragraph that names it, or else above the text. */
    renderEmergency(parts) {
        const paragraphs = paragraphsOf(parts).map((paragraph) => ({ ...paragraph, numbers: phoneNumbersIn(paragraph.text) }));
        const withButton = paragraphs.find(({ numbers }) => numbers.includes(EMERGENCY_NUMBER));

        return html`
            <section class="help-block help-emergency" aria-labelledby="emergency">
                <h2 id="emergency">${t('help.emergency')}</h2>
                ${withButton ? nothing : this.renderEmergencyCall()}
                ${paragraphs.map((paragraph) => html`
                    <p class="as-written" lang=${paragraph.language}>${paragraph.text}</p>
                    ${paragraph === withButton ? this.renderEmergencyCall() : nothing}
                    ${paragraph.numbers.filter((number) => number !== EMERGENCY_NUMBER).map((number) => this.renderCall(number, 'button-outline'))}
                `)}
            </section>
        `;
    }

    renderEmergencyCall() {
        return this.renderCall(EMERGENCY_NUMBER, 'button-danger');
    }

    renderCall(number, look) {
        return html`<a class="button ${look}" href=${callAddress(number)}>${t('help.call_number', { number })}</a>`;
    }

    renderFailure() {
        return html`
            ${errorMessage('help-failure', t(this.failure === 'error-offline' ? 'failure.no_connection' : 'failure.app'))}
            <button class="button" type="button" @click=${() => this.send('retry')}>${t('action.retry')}</button>
        `;
    }

    renderContactLinks(links) {
        return html`
            <section aria-labelledby="contact-links">
                <h2 class="group-heading" id="contact-links">${t('help.contact_links')}</h2>
                <ul class="rows" role="list">${links.map((row) => html`<li>${this.renderContactLink(row)}</li>`)}</ul>
            </section>
        `;
    }

    /** What is no web address counts as a phone number, so a link never runs a script. */
    renderContactLink({ name, link, explanation }) {
        const isWebAddress = link.startsWith('https://');

        return html`
            <a class="row contact-link" href=${isWebAddress ? link : callAddress(link)}
                target=${isWebAddress ? '_blank' : nothing} rel=${isWebAddress ? 'noopener' : nothing}>
                <span>
                    <span class="block" lang=${this.config.language}>${name}</span>
                    ${explanation ? html`<span class="block help-detail" lang=${this.config.language}>${explanation}</span>` : nothing}
                    ${isWebAddress ? html`<span class="visually-hidden">${t('link.new_tab')}</span>` : nothing}
                </span>
                ${icon(isWebAddress ? 'external' : 'call')}
            </a>
        `;
    }

    renderCoordinator({ name, phone, email }) {
        return html`
            <section class="help-block" aria-labelledby="coordinator">
                <h2 id="coordinator">${t('help.coordinator')}</h2>
                <p>${this.questionFor(phone, email)}</p>
                <p class="help-detail">${t('help.not_urgent')}</p>
                ${name ? html`<p class="lead" lang=${this.config.language}>${name}</p>` : nothing}
                <div class="help-actions">
                    ${phone ? html`<a class="button button-outline" href=${callAddress(phone)}>${icon('call')}${t('help.call')}</a>` : nothing}
                    ${email ? html`<a class="button button-outline" href="mailto:${email}">${icon('mail')}${t('help.mail')}</a>` : nothing}
                </div>
            </section>
        `;
    }

    questionFor(phone, email) {
        const association = this.config.associationShortName;
        if (phone && email) {
            return t('help.question_call_or_mail', { association });
        }

        return phone ? t('help.question_call', { association }) : t('help.question_mail', { association });
    }
}
customElements.define('bp-help', Help);
