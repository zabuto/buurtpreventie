import { html } from '../../vendor/lit-core.min.js';
import { fetchFile, NoConnection } from '../api.js';
import { Screen } from '../components/element.js';
import { icon } from '../components/icons.js';
import { failureText } from '../components/message.js';
import { t } from '../i18n.js';

/** Safari reads the file after the tap, so its address has to outlive that by more than a moment. */
const ADDRESS_LIFETIME_IN_MS = 60 * 1000;

/** Hands a file to the browser to save, which a link does with the attribute `download`. */
function save({ fileName, contents }) {
    const link = document.createElement('a');
    link.href = URL.createObjectURL(contents);
    link.download = fileName;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), ADDRESS_LIFETIME_IN_MS);
}

/** Everything the app keeps about the member, in one file. Sends "attempt", "problem" or "session-ended". */
class Download extends Screen {
    constructor() {
        super();
        this.isFetching = false;
    }

    get pageTitle() {
        return t('page.download');
    }

    render() {
        const contents = ['download.profile', 'download.rounds', 'download.reports', 'download.activity', 'download.integrations'];

        return html`
            <div class="screen">
                <h1 tabindex="-1">${this.pageTitle}</h1>
                <p>${t('download.intro')}</p>
                <section class="card contents" aria-labelledby="contents">
                    <h2 class="group-heading" id="contents">${t('download.contents')}</h2>
                    <ul>${contents.map((key) => html`<li>${t(key)}</li>`)}</ul>
                </section>
                <p class="hint">${t('download.format')}</p>
                <div class="screen-actions">
                    <button class="button button-with-icon" type="button" @click=${this.download}>${icon('download')}${t('download.submit')}</button>
                </div>
            </div>
        `;
    }

    async download() {
        if (this.isFetching) {
            return;
        }
        this.isFetching = true;
        this.send('attempt');
        try {
            save(await fetchFile('exportMe'));
        } catch (error) {
            this.showFailure(error);
        } finally {
            this.isFetching = false;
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
customElements.define('bp-download', Download);
