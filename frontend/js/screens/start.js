import { html, nothing } from '../../vendor/lit-core.min.js';
import { ApiError, call, NoConnection } from '../api.js';
import { MinuteClock } from '../components/clock.js';
import { Screen } from '../components/element.js';
import { icon } from '../components/icons.js';
import { Refresh } from '../components/refresh.js';
import { formatMoment, formatTime, greeting, isSameDay } from '../dates.js';
import { listOf, t } from '../i18n.js';
import { hasStarted, isUnderWay, periodUnderWay } from '../rounds.js';
import { loadMember } from '../session.js';

const OPEN_ROUNDS_PERIOD_IN_DAYS = 7;
const DAYPARTS = { morning: 'daypart.morning', afternoon: 'daypart.afternoon', evening: 'daypart.evening' };

/**
 * The first page of a walker: the round under way, the next round, a report to write and the rounds that need a walker.
 * The rules are in docs/design/walker/mobile/start.md. Sends "notice", "problem", "failure" and "session-ended".
 */
class Start extends Screen {
    static get properties() {
        return { ...super.properties, lists: { state: true } };
    }

    constructor() {
        super();
        this.lists = null;
        this.latestLoad = null;
        this.roundsBeingChanged = new Set();
        this.clock = new MinuteClock(this);
        this.refresh = new Refresh(this, () => this.load());
    }

    connectedCallback() {
        super.connectedCallback();
        this.load();
    }

    get pageTitle() {
        return t('page.start');
    }

    /** Only the answers of the latest load count: an older one may arrive later, with a round the walker has joined since. */
    async load() {
        const load = Symbol('load');
        this.latestLoad = load;
        const isOutdated = () => this.latestLoad !== load || !this.isConnected;
        try {
            const [current, upcoming, toReport, gaps] = await Promise.all([
                call('myRounds', { query: { view: 'all', ...periodUnderWay(new Date()) } }),
                call('myRounds', { query: { view: 'upcoming' } }),
                call('myRounds', { query: { view: 'to_report', limit: 2 } }),
                call('staffingGaps', { query: { days: OPEN_ROUNDS_PERIOD_IN_DAYS } }),
            ]);
            if (isOutdated()) {
                return;
            }
            this.clock.tick();
            this.lists = { current: current.rounds, upcoming: upcoming.rounds, toReport: toReport.rounds, gaps: gaps.gaps };
            this.refresh.done();
        } catch (error) {
            if (!isOutdated()) {
                this.showLoadFailure(error, { hasContent: this.lists !== null });
            }
        }
    }

    /**
     * Lit gives the element of a round that left to the next one in the list, with the focus on it: a tap on the keyboard
     * would then sign up for another round. So the focus goes along with its round, or to the heading without it.
     */
    update(changed) {
        const focused = this.contains(document.activeElement) ? document.activeElement : null;
        const round = focused && focused.closest('[data-round]');
        const place = round && `[data-round="${round.dataset.round}"] ${focused.localName}`;
        super.update(changed);
        const isLost = focused && !focused.isConnected;
        if (place || isLost) {
            (this.querySelector(place || '#open-rounds') || this.querySelector('#open-rounds')).focus();
        }
    }

    /** The earliest, as both lists have that first. A round that starts while Start is open is in the second one alone. */
    roundUnderWay() {
        return [...this.lists.current, ...this.lists.upcoming].find((round) => isUnderWay(round, this.clock.now));
    }

    render() {
        const underWay = this.lists && this.roundUnderWay();

        return html`
            <div class="screen screen-start">
                ${underWay ? this.renderRoundUnderWay(underWay) : nothing}
                <h1 tabindex="-1">${greeting(this.member.displayName, this.clock.now)}</h1>
                ${this.lists ? this.renderLists(underWay) : html`<p class="hint" role="status">${t('start.loading')}</p>`}
            </div>
        `;
    }

    /** The round under way has its card, so it is not the next round or a report to write as well. */
    renderLists(underWay) {
        const isElsewhere = (round) => !underWay || round.id !== underWay.id;
        const upcoming = this.lists.upcoming.filter(isElsewhere);
        const toReport = this.lists.toReport.filter(isElsewhere);
        const { gaps } = this.lists;
        const open = gaps.filter((round) => !round.signedUp);

        return html`
            ${upcoming.length > 0 ? this.renderNextRound(upcoming[0], upcoming.length - 1, Boolean(underWay)) : nothing}
            ${toReport.length > 0 ? this.renderToReport(toReport[0]) : nothing}
            <section class="open-rounds" aria-labelledby="open-rounds">
                <div class="section-heading">
                    <h2 id="open-rounds" tabindex="-1">${t('start.buddy_needed')}</h2>
                    ${open.length > 0 ? html`
                        <span class="badge" aria-hidden="true">${open.length}</span>
                        <span class="visually-hidden">${t('start.open_rounds', { count: open.length })}</span>
                    ` : nothing}
                </div>
                ${open.map((round) => this.renderOpenRound(round))}
                ${open.length === 0 ? this.renderNoneOpen(gaps.length > 0) : nothing}
            </section>
        `;
    }

    renderRoundUnderWay(round) {
        const isOn = hasStarted(round, this.clock.now);
        const time = formatTime(round.startsAt);

        return html`
            <a class="round-under-way" href="#/rounds/${round.id}">
                <span class="round-under-way-mark">${icon('walker')}</span>
                <span class="round-under-way-text">
                    <span class="round-under-way-title">${t(isOn ? 'start.round_on' : 'start.round_soon')}</span>
                    <span>${t(isOn ? 'start.started_at' : 'start.starts_at', { time })} · ${this.walkersWithMe(round)}</span>
                    ${round.meetingPoint ? this.renderMeetingPoint(round.meetingPoint) : nothing}
                </span>
                ${icon('chevron')}
            </a>
        `;
    }

    /** The association named it, so it has the language of the association. */
    renderMeetingPoint(name) {
        const [before, after] = t('start.meeting_point').split('{name}');

        return html`<span>${before}<span lang=${this.config.language}>${name}</span>${after}</span>`;
    }

    renderNextRound(round, more, isAfterAnother) {
        return html`
            <section class="tile" aria-labelledby="next-round">
                <a class="tile-link" href="#/rounds/${round.id}">
                    <div>
                        <h2 id="next-round">${t(isAfterAnother ? 'start.round_after' : 'start.next_round')}</h2>
                        <p class="tile-title">${formatMoment(round.startsAt, 'card')}</p>
                        <p class="tile-detail">${this.daypart(round)} · ${this.walkersWithMe(round)}</p>
                    </div>
                    ${icon('chevron')}
                </a>
                ${more > 0 ? html`
                    <a class="tile-more" href="#/my-rounds">
                        <span>${t('start.more_rounds', { count: more })}</span>
                        <span class="tile-more-link">${t('page.my_rounds')}${icon('chevron')}</span>
                    </a>
                ` : html`<p class="tile-more tile-detail">${t('start.no_more_rounds')}</p>`}
            </section>
        `;
    }

    renderToReport(round) {
        return html`
            <section class="tile tile-to-do" aria-labelledby="to-do">
                <a class="tile-link" href="#/report/${round.id}">
                    <div>
                        <h2 id="to-do">${t('start.to_do')}</h2>
                        <p class="tile-title">${t('page.report')}</p>
                        <p class="tile-detail">${formatMoment(round.startsAt, 'card')} · ${this.walkersWithMe(round)}</p>
                    </div>
                    ${icon('chevron')}
                </a>
            </section>
        `;
    }

    /** The API lets only a member with the role walker sign themselves up. */
    renderOpenRound(round) {
        return html`
            <article class="open-round" data-round=${round.id}>
                <a href="#/rounds/${round.id}">
                    <span class="open-round-title">${formatMoment(round.startsAt, 'short')}${icon('chevron')}</span>
                    <span class="open-round-detail">
                        ${isSameDay(round.startsAt, this.clock.now) ? html`<span class="chip">${icon('calendar')}${t('start.today')}</span>` : nothing}
                        <span>${[this.daypart(round), listOf(round.walkers)].filter(Boolean).join(' · ')}</span>
                    </span>
                </a>
                ${this.member.roles.includes('walker') ? html`
                    <button class="button" type="button" aria-label="${t('start.sign_up')}, ${formatMoment(round.startsAt, 'sentence')}"
                        @click=${() => this.signUp(round)}>${t('start.sign_up')}</button>
                ` : nothing}
            </article>
        `;
    }

    renderNoneOpen(isOwnRoundOpen) {
        return html`
            <div class="card none-open">
                <p class="none-open-title">
                    ${isOwnRoundOpen ? nothing : html`<span class="round-check">${icon('tick')}</span>`}
                    ${t(isOwnRoundOpen ? 'start.only_own_open' : 'start.none_open')}
                </p>
                <p class="tile-detail">${t(isOwnRoundOpen ? 'start.only_own_open_text' : 'start.none_open_text')}</p>
                <a class="button button-outline" href="#/rounds/new">${t('page.plan_round')}</a>
            </div>
        `;
    }

    daypart(round) {
        return t(DAYPARTS[round.daypart]);
    }

    /** Display names are unique, so the walker is the one with the own name. */
    walkersWithMe(round) {
        const others = round.walkers.filter((name) => name !== this.member.displayName);

        return others.length > 0 ? listOf([t('names.you'), ...others]) : t('names.only_you');
    }

    async signUp(round) {
        await this.change('signUp', round, 'start.not_signed_up', () => this.send('notice', {
            text: t('start.signed_up', { moment: formatMoment(round.startsAt, 'sentence') }),
            action: { label: t('start.undo'), run: () => this.undo(round) },
        }));
    }

    async undo(round) {
        await this.change('withdraw', round, 'start.not_withdrawn', () => this.send('notice', { text: t('start.withdrawn') }));
    }

    /**
     * Sends one change at a time for a round and fetches the lists after it, also when it was refused, as the round has
     * changed then. The button that was tapped may be gone, and with it the place of the keyboard, so the focus moves to
     * the heading above the open rounds.
     */
    async change(endpoint, round, stateKey, onDone) {
        if (this.roundsBeingChanged.has(round.id)) {
            return;
        }
        this.roundsBeingChanged.add(round.id);
        this.send('attempt');
        try {
            await call(endpoint, { parameters: { roundId: round.id } });
            onDone();
        } catch (error) {
            this.showChangeFailure(error, stateKey);
            const isRefusal = error instanceof ApiError && error.status < 500;
            if (!isRefusal) {
                return;
            }
            if (error.status === 403) {
                await this.refreshMember();
            }
        } finally {
            this.roundsBeingChanged.delete(round.id);
        }
        if (!this.isConnected) {
            return;
        }
        await this.load();
        await this.updateComplete;
        const heading = this.querySelector('#open-rounds');
        if (heading) {
            heading.focus();
        }
    }

    /** The API refuses a walker whose role was taken away while this page was open; the buttons follow the roles. */
    async refreshMember() {
        try {
            const member = await loadMember();
            if (member) {
                this.send('member-changed', member);
            }
        } catch {
            // The problem on the screen tells enough, and the next start reads the member.
        }
    }

    /**
     * `stateKey` says what still holds, so nobody thinks they are on a round when they are not. Only the API gives a
     * reason to show: a firewall before it refuses with a page of its own.
     */
    showChangeFailure(error, stateKey) {
        const reason = error instanceof ApiError ? error.problem.title : '';
        if (error instanceof NoConnection) {
            this.send('problem', { text: t('failure.no_connection_change', { state: t(stateKey) }), isOffline: true });
        } else if (error.status === 401) {
            this.send('session-ended');
        } else if (reason && (error.status === 409 || error.status === 404)) {
            this.send('problem', { text: reason });
        } else if (reason && error.status === 403) {
            this.send('problem', { text: `${reason} ${t(stateKey)}` });
        } else {
            this.send('problem', { text: t('failure.app_change', { state: t(stateKey) }) });
        }
    }
}
customElements.define('bp-start', Start);
