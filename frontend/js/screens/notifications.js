import { html } from '../../vendor/lit-core.min.js';
import { call, NoConnection } from '../api.js';
import { Screen } from '../components/element.js';
import { icon } from '../components/icons.js';
import { failureText } from '../components/message.js';
import { t } from '../i18n.js';

/** The mail a member gets whatever they choose here. */
const ALWAYS = [
    'notifications.reminder',
    'notifications.withdrawal',
    'notifications.login_code',
    'notifications.cancelled',
    'notifications.integrations',
];

/**
 * Which mail a member gets, and the one kind they choose themselves. Sends "attempt", "member-changed" and "notice" once
 * saved, "problem" or "session-ended".
 */
class Notifications extends Screen {
    constructor() {
        super();
        this.isSaving = false;
    }

    get pageTitle() {
        return t('page.notifications');
    }

    render() {
        const [before, after] = t('notifications.intro').split('{email}');

        return html`
            <form class="screen screen-settings" novalidate @submit=${this.save}>
                <h1 tabindex="-1">${this.pageTitle}</h1>
                <p>${before}<strong>${this.member.email}</strong>${after}</p>
                <div class="consent">
                    <div class="check">
                        <input id="open-rounds" type="checkbox" .checked=${this.member.notifyOpenRounds} aria-describedby="open-rounds-hint">
                        <span class="check-box" aria-hidden="true">${icon('tick')}</span>
                        <div>
                            <label for="open-rounds">${t('notifications.open_rounds')}</label>
                            <p class="details-note" id="open-rounds-hint">${t('notifications.open_rounds_hint')}</p>
                        </div>
                    </div>
                </div>
                <section class="card card-plain" aria-labelledby="always">
                    <h2 class="group-heading" id="always">${t('notifications.always')}</h2>
                    <ul>${ALWAYS.map((key) => html`<li>${t(key)}</li>`)}</ul>
                </section>
                <button class="button" type="submit">${t('details.save')}</button>
            </form>
        `;
    }

    /** A box as it was stays out of the request, so it cannot undo a change from another device. */
    get changes() {
        const wanted = this.querySelector('#open-rounds').checked;

        return wanted === this.member.notifyOpenRounds ? {} : { notifyOpenRounds: wanted };
    }

    async save(event) {
        event.preventDefault();
        if (this.isSaving) {
            return;
        }
        this.isSaving = true;
        this.send('attempt');
        const { changes } = this;
        try {
            await call('changeMe', { body: changes });
            this.send('member-changed', changes);
            this.send('notice', { text: t('details.saved') });
        } catch (error) {
            this.showFailure(error);
        } finally {
            this.isSaving = false;
        }
    }

    showFailure(error) {
        if (error.status === 401) {
            this.send('session-ended');
        } else {
            this.send('problem', { text: failureText(error), isOffline: error instanceof NoConnection });
        }
    }
}
customElements.define('bp-notifications', Notifications);
