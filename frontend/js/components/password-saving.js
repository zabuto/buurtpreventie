import { call, NoConnection } from '../api.js';
import { t } from '../i18n.js';
import { Confirmation } from './confirmation.js';
import { failureText } from './message.js';
import { isTooShort, refusedPassword } from './password-field.js';

/**
 * Saves the password of a page with a `<bp-password-field>`: first the code of its `confirmation`, when one is needed,
 * then the password. `fieldError` is what is wrong with the password. Sends "done" with the page to open at `path`,
 * "attempt", "problem" or "session-ended".
 */
export class PasswordSaving {
    constructor(host, path) {
        this.host = host;
        this.path = path;
        this.fieldError = '';
        this.isSaving = false;
        this.confirmation = new Confirmation(host);
    }

    async save(event) {
        event.preventDefault();
        if (this.isSaving || !this.confirmation.isReady) {
            return;
        }
        this.isSaving = true;
        this.fieldError = '';
        this.host.send('attempt');
        this.host.requestUpdate();
        try {
            if (await this.confirmation.confirm()) {
                await this.savePassword(this.host.querySelector('#password').value);
            }
        } finally {
            this.isSaving = false;
        }
    }

    async savePassword(password) {
        if (isTooShort(password)) {
            await this.showFieldError(t('password.too_short'));
            return;
        }
        try {
            await call('setPassword', { body: { password } });
        } catch (error) {
            await this.showFailure(error);
            return;
        }
        this.host.send('done', { path: this.path, text: t('password.saved') });
    }

    async showFieldError(text) {
        this.fieldError = text;
        this.host.requestUpdate();
        await this.host.updateComplete;
        this.host.querySelector('#password').focus();
    }

    async showFailure(error) {
        const refusal = refusedPassword(error);
        if (error.status === 401) {
            this.host.send('session-ended');
        } else if (refusal) {
            await this.showFieldError(refusal);
        } else if (error.code === 'reauthentication_required') {
            await this.confirmation.require();
        } else {
            this.host.send('problem', { text: failureText(error), isOffline: error instanceof NoConnection });
        }
    }
}
