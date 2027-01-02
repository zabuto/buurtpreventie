import { html, nothing } from '../../vendor/lit-core.min.js';
import { describeEntry, whenOf } from '../activity.js';
import { call } from '../api.js';
import { Screen } from '../components/element.js';
import { statusArea } from '../components/message.js';
import { Refresh } from '../components/refresh.js';
import { t } from '../i18n.js';

/**
 * What the member did, newest first, a page at a time. Sends "attempt", "problem", "failure" or "session-ended".
 */
class Activity extends Screen {
    static get properties() {
        return { ...super.properties, entries: { state: true }, next: { state: true } };
    }

    constructor() {
        super();
        this.entries = null;
        this.next = null;
        this.latestLoad = null;
        this.isLoadingMore = false;
        this.hasMorePages = false;
        // A new load would take the further pages away.
        this.refresh = new Refresh(this, () => (this.hasMorePages ? null : this.load()));
    }

    connectedCallback() {
        super.connectedCallback();
        this.load();
    }

    get pageTitle() {
        return t('page.activity');
    }

    /**
     * The answer for the page after `before`, or for the newest entries without it. Nothing when it failed or a later load
     * or another screen has taken its place.
     */
    async fetchPage(before) {
        const load = Symbol('load');
        this.latestLoad = load;
        const isOutdated = () => this.latestLoad !== load || !this.isConnected;
        try {
            const answer = await call('activity', { query: before ? { before } : {} });

            return isOutdated() ? null : answer;
        } catch (error) {
            if (!isOutdated()) {
                this.showLoadFailure(error, { hasContent: this.entries !== null });
            }

            return null;
        }
    }

    async load() {
        const answer = await this.fetchPage(null);
        if (answer) {
            this.entries = answer.entries;
            this.next = answer.next;
            this.refresh.done();
        }
    }

    /** The focus moves to the first new line, so a screen reader reads on there and the button may go. */
    async loadMore() {
        if (this.isLoadingMore) {
            return;
        }
        this.isLoadingMore = true;
        this.send('attempt');
        const answer = await this.fetchPage(this.next);
        this.isLoadingMore = false;
        if (!answer) {
            return;
        }
        const shown = this.entries.length;
        this.entries = [...this.entries, ...answer.entries];
        this.next = answer.next;
        this.hasMorePages = true;
        await this.updateComplete;
        const added = this.querySelectorAll('.activity li')[shown];
        if (added) {
            added.focus();
        }
    }

    render() {
        return html`
            <div class="screen screen-settings screen-activity">
                <h1 tabindex="-1">${this.pageTitle}</h1>
                <p>${t('activity.intro')}</p>
                ${this.entries && this.entries.length > 0 ? this.renderEntries() : this.renderWithoutRows()}
                ${this.next ? html`
                    <button class="button button-outline" type="button" @click=${() => this.loadMore()}>${t('activity.more')}</button>
                ` : nothing}
            </div>
        `;
    }

    renderWithoutRows() {
        return statusArea(this.entries ? html`<p class="card">${t('activity.none')}</p>` : html`<p class="hint">${t('activity.loading')}</p>`);
    }

    renderEntries() {
        return html`
            <ul class="rows activity" role="list">
                ${this.entries.map((entry) => html`
                    <li tabindex="-1">
                        <p class="lead">${describeEntry(entry)}</p>
                        <p class="activity-when">${whenOf(entry)}</p>
                    </li>
                `)}
            </ul>
        `;
    }
}
customElements.define('bp-activity', Activity);
