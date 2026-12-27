import { html, nothing } from '../../vendor/lit-core.min.js';
import { happened, whenOf } from '../activity.js';
import { call, NoConnection } from '../api.js';
import { Screen } from '../components/element.js';
import { failureText } from '../components/message.js';
import { Refresh } from '../components/refresh.js';
import { t } from '../i18n.js';

/**
 * What the member did, newest first, a page at a time. Sends "attempt", "problem", "failure" or "session-ended".
 */
class Activity extends Screen {
    static get properties() {
        return { ...super.properties, entries: { state: true }, nextPage: { state: true } };
    }

    constructor() {
        super();
        this.entries = null;
        this.nextPage = null;
        this.latestLoad = null;
        this.isLoadingMore = false;
        this.hasMorePages = false;
        // A new load would take the further pages away again.
        this.refresh = new Refresh(this, () => (this.hasMorePages ? null : this.load()));
    }

    connectedCallback() {
        super.connectedCallback();
        this.load();
    }

    get pageTitle() {
        return t('page.activity');
    }

    /** The answer for a page, or nothing when it failed or a later load or another screen has taken its place. */
    async fetchPage(page) {
        const load = Symbol('load');
        this.latestLoad = load;
        const isOutdated = () => this.latestLoad !== load || !this.isConnected;
        try {
            const answer = await call('activity', { query: { page } });

            return isOutdated() ? null : answer;
        } catch (error) {
            if (!isOutdated()) {
                this.showLoadFailure(error);
            }

            return null;
        }
    }

    async load() {
        const answer = await this.fetchPage(1);
        if (answer) {
            this.entries = answer.entries;
            this.nextPage = answer.nextPage;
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
        const answer = await this.fetchPage(this.nextPage);
        this.isLoadingMore = false;
        if (!answer) {
            return;
        }
        const shown = this.entries.length;
        this.entries = [...this.entries, ...answer.entries];
        this.nextPage = answer.nextPage;
        this.hasMorePages = true;
        await this.updateComplete;
        const added = this.querySelectorAll('.activity li')[shown];
        if (added) {
            added.focus();
        }
    }

    /** With a list on the screen a failure is a message; without one there is no page to show. */
    showLoadFailure(error) {
        if (error.status === 401) {
            this.send('session-ended');
        } else if (this.entries) {
            this.send('problem', { text: failureText(error), isOffline: error instanceof NoConnection });
        } else {
            this.send('failure', { error });
        }
    }

    render() {
        return html`
            <div class="screen screen-settings screen-activity">
                <h1 tabindex="-1">${this.pageTitle}</h1>
                <p>${t('activity.intro')}</p>
                ${this.entries ? this.renderEntries() : html`<p class="hint">${t('activity.loading')}</p>`}
                ${this.nextPage ? html`
                    <button class="button button-outline" type="button" @click=${() => this.loadMore()}>${t('activity.more')}</button>
                ` : nothing}
            </div>
        `;
    }

    renderEntries() {
        if (this.entries.length === 0) {
            return html`<p class="card">${t('activity.none')}</p>`;
        }

        return html`
            <ul class="rows activity" role="list">
                ${this.entries.map((entry) => html`
                    <li tabindex="-1">
                        <p class="lead">${happened(entry)}</p>
                        <p class="activity-when">${whenOf(entry)}</p>
                    </li>
                `)}
            </ul>
        `;
    }
}
customElements.define('bp-activity', Activity);
