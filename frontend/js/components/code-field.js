import { html, nothing } from '../../vendor/lit-core.min.js';
import { t } from '../i18n.js';

export const CODE_LENGTH = 8;

/** How long the last mail gets to arrive before the walker can ask for another. */
const WAIT_FOR_MAIL_IN_MS = 60 * 1000;

/** A code from the mail with its label. The form keeps the `digits`, which `readDigits()` takes from the field. */
export function codeField({ digits, isInvalid, isEnded, descriptionId, onInput }) {
    return html`
        <label for="code">${t('code.label')}</label>
        <div class="code ${isInvalid ? 'is-wrong' : ''} ${isEnded ? 'is-ended' : ''}">
            <input id="code" type="text" inputmode="numeric" autocomplete="one-time-code" .value=${digits} ?readonly=${isEnded}
                aria-invalid=${isInvalid ? 'true' : nothing} aria-describedby=${descriptionId} @input=${onInput}>
            ${Array.from({ length: CODE_LENGTH }, (_, index) => html`
                <span aria-hidden="true" class=${index === digits.length ? 'is-active' : ''}>${digits.charAt(index)}</span>
            `)}
        </div>
    `;
}

/** A code pasted from the mail has a space in it. The field is set here too: Lit skips a value it set before. */
export function readDigits(field) {
    field.value = field.value.replace(/\D/g, '').slice(0, CODE_LENGTH);

    return field.value;
}

/** Counts down from the moment of the last request; without one, a code can be asked for at once. */
export function newCodeButton({ requestedAt = 0, descriptionId = nothing, onSend }) {
    const seconds = Math.ceil((requestedAt + WAIT_FOR_MAIL_IN_MS - Date.now()) / 1000);
    const time = `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;

    return html`
        <button class="button button-outline" id="new-code" type="button" ?disabled=${seconds > 0} aria-describedby=${descriptionId}
            @click=${onSend}>${seconds > 0 ? t('code.send_new_in', { time }) : t('code.send_new')}</button>
    `;
}
