import { html, nothing } from '../../vendor/lit-core.min.js';
import { t } from '../i18n.js';
import { icon } from './icons.js';

/**
 * What the app tells outside a screen: a `notice` says what an action did ({ text, action }, with an optional button
 * { label, run }), a `problem` what went wrong ({ text, isOffline }). There is one of each, and it stays until the walker
 * closes it, does something else or opens another page: no time limit takes it away from who reads slowly (WCAG 2.2.1).
 * A problem with `isAboutLoading` is that the page could not be read anew; what a notice says was done holds then too.
 */
export class Announcements {
    constructor(app) {
        this.app = app;
        this.notice = null;
        this.problem = null;
        app.addController(this);
        app.addEventListener('notice', (event) => this.showNotice(event.detail));
        app.addEventListener('problem', (event) => this.showProblem(event.detail));
        app.addEventListener('attempt', () => this.set({ problem: null, notice: this.noticeToKeep }));
        // What a notice says was saved no longer holds for what somebody types after it.
        app.addEventListener('input', () => this.set({ notice: this.noticeToKeep }));
    }

    /** A notice with a button offers it until the walker uses it; any other only tells of what came before. */
    get noticeToKeep() {
        return this.notice && this.notice.action ? this.notice : null;
    }

    clear() {
        this.set({ notice: null, problem: null });
    }

    /**
     * Takes the old text away first, as `showProblem()` does, so a screen reader also reads the same text a second time.
     * A problem stays: it may be about another round than the one that worked.
     */
    async showNotice(notice) {
        this.set({ notice: null });
        this.placeBeforeNotice = null;
        await this.app.updateComplete;
        this.set({ notice });
    }

    async showProblem(problem) {
        this.set({ problem: null, notice: problem.isAboutLoading ? this.notice : this.noticeToKeep });
        await this.app.updateComplete;
        this.set({ problem });
    }

    /** The button that closes the problem goes with it, so the focus needs another place. */
    closeProblem() {
        this.set({ problem: null });
        this.app.querySelector('h1').focus();
    }

    /**
     * Who came to the notice from elsewhere on the page goes on there. A tap leaves the page where it is, as the place of
     * the keyboard may be out of sight; a click with the keyboard has no `detail`.
     */
    closeNotice({ detail }) {
        const place = this.placeBeforeNotice && this.placeBeforeNotice.isConnected ? this.placeBeforeNotice : this.app.querySelector('h1');
        this.set({ notice: null });
        place.focus({ preventScroll: detail > 0 });
    }

    /** Safari gives a button that is tapped no focus, so the place is read before the tap too. */
    keepPlace(element, notice) {
        if (element && element !== document.body && !notice.contains(element)) {
            this.placeBeforeNotice = element;
        }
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
                <button class="close" type="button" aria-label=${t('failure.close')} @click=${() => this.closeProblem()}>${icon('close')}</button>
            </div>
        `;
    }

    /** The area is there without a notice too: a screen reader only reads a change in a live region it already knows. */
    renderNotice() {
        return html`<div class="notice-area" role="status">${this.notice ? this.renderNoticeText(this.notice) : nothing}</div>`;
    }

    renderNoticeText({ text, action }) {
        return html`
            <div class="notice" @focusin=${(event) => this.keepPlace(event.relatedTarget, event.currentTarget)}
                @pointerdown=${(event) => this.keepPlace(document.activeElement, event.currentTarget)}>
                <span>${text}</span>
                <button class="close" type="button" aria-label=${t('failure.close')} @click=${(event) => this.closeNotice(event)}>${icon('close')}</button>
                ${action ? html`<div class="notice-action"><button type="button" @click=${action.run}>${action.label}</button></div>` : nothing}
            </div>
        `;
    }
}
