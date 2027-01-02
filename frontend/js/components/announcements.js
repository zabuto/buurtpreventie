import { html, nothing } from '../../vendor/lit-core.min.js';
import { t } from '../i18n.js';
import { icon } from './icons.js';

/** How long a notice without a button stays. */
const NOTICE_DURATION_IN_MS = 6000;

/**
 * What the app tells outside a screen: a `notice` says what an action did ({ text, action }, with an optional button
 * { label, run }), a `problem` what went wrong ({ text, isOffline }). Both leave with the page; there is one of each. An
 * `attempt` takes the problem of the one before away.
 */
export class Announcements {
    constructor(app) {
        this.app = app;
        this.notice = null;
        this.problem = null;
        app.addController(this);
        app.addEventListener('notice', (event) => this.showNotice(event.detail));
        app.addEventListener('problem', (event) => this.showProblem(event.detail));
        app.addEventListener('attempt', () => this.set({ problem: null }));
    }

    hostDisconnected() {
        clearTimeout(this.noticeTimer);
    }

    clear() {
        this.set({ notice: null, problem: null });
    }

    showNotice(notice) {
        clearTimeout(this.noticeTimer);
        this.set({ notice, problem: null });
        if (!notice.action) {
            this.noticeTimer = setTimeout(() => this.set({ notice: null }), NOTICE_DURATION_IN_MS);
        }
    }

    /** Takes the old text away first, so a screen reader also reads the same problem a second time. */
    async showProblem(problem) {
        this.set({ problem: null });
        await this.app.updateComplete;
        this.set({ problem });
    }

    /** The button that closes the problem goes with it, so the focus needs another place. */
    closeProblem() {
        this.set({ problem: null });
        this.app.querySelector('h1').focus();
    }

    set(values) {
        Object.assign(this, values);
        this.app.requestUpdate();
    }

    /** Below the top bar, until the walker closes it or opens another page. */
    renderProblem() {
        if (!this.problem) {
            return nothing;
        }

        return html`
            <div class="problem-bar" role="alert">
                ${icon(this.problem.isOffline ? 'offline' : 'alert')}<span>${this.problem.text}</span>
                <button type="button" aria-label=${t('failure.close')} @click=${() => this.closeProblem()}>${icon('close')}</button>
            </div>
        `;
    }

    /** The area is there without a notice too: a screen reader only reads a change in a live region it already knows. */
    renderNotice() {
        const isBrief = this.notice && !this.notice.action;

        return html`
            <div class="notice-area ${isBrief ? 'notice-area-brief' : ''}" role="status">${this.notice ? this.renderNoticeText(this.notice) : nothing}</div>
        `;
    }

    renderNoticeText({ text, action }) {
        return html`
            <div class="notice">
                <span>${text}</span>
                ${action ? html`<button type="button" @click=${action.run}>${action.label}</button>` : nothing}
            </div>
        `;
    }
}
