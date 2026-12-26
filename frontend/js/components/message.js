import { html, nothing } from '../../vendor/lit-core.min.js';
import { NoConnection } from '../api.js';
import { t } from '../i18n.js';
import { icon } from './icons.js';

/** A failure in a form, above or below its fields; `id` is what aria-describedby of those fields names. */
export function errorMessage(id, text) {
    return html`<p class="message message-error" id=${id} role="alert">${icon('alert')}<span>${text}</span></p>`;
}

/** Something to know before filling in a form. */
export function infoMessage(text) {
    return html`<p class="message" role="status">${icon('clock')}<span>${text}</span></p>`;
}

/** A failure outside a form, below the top bar; it stays until the walker closes it or opens another page. */
export function problemBar({ text, isOffline }, close) {
    return html`
        <div class="problem-bar" role="alert">
            ${icon(isOffline ? 'offline' : 'alert')}<span>${text}</span>
            <button type="button" aria-label=${t('failure.close')} @click=${close}>${icon('close')}</button>
        </div>
    `;
}

/**
 * What an action did, with an optional button { label, run }. The element is there without a notice too: a screen
 * reader only reads a change in a live region it already knows.
 */
export function noticeArea(notice) {
    return html`
        <div class="notice-area" role="status">
            ${notice ? html`
                <div class="notice">
                    <span>${notice.text}</span>
                    ${notice.action ? html`<button type="button" @click=${notice.action.run}>${notice.action.label}</button>` : nothing}
                </div>
            ` : nothing}
        </div>
    `;
}

/** What to tell when a form could not be sent; the form keeps what was filled in. */
export function failureText(error) {
    return t(error instanceof NoConnection ? 'failure.no_connection' : 'failure.app');
}
