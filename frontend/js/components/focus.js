/** Room for the outline around the element with the focus. */
const MARGIN = 8;

/**
 * Keeps what the keyboard reaches clear of the bars that stay on the screen. Safari and Firefox scroll an element into
 * the page and leave it behind such a bar. Only Tab counts, and an arrow between choices: a page that scrolls under a
 * finger or mouse loses the tap.
 */
export class FocusInView {
    constructor(host) {
        this.host = host;
        this.reveal = this.reveal.bind(this);
        host.addController(this);
    }

    hostConnected() {
        document.addEventListener('keyup', this.reveal);
    }

    hostDisconnected() {
        document.removeEventListener('keyup', this.reveal);
    }

    reveal(event) {
        const element = document.activeElement;
        const isMove = event.key === 'Tab' || (element.type === 'radio' && event.key.startsWith('Arrow'));
        if (!isMove || !element.closest('main')) {
            return;
        }
        // The notice comes before the tabs, so its area is the top of both; a page for an unknown visitor has tabs alone.
        const [topBar, bottomBar] = [this.host.querySelector('.problem-bar'), this.host.querySelector('.notice-area, .tabs')];
        const start = topBar ? Math.max(0, topBar.getBoundingClientRect().bottom) : 0;
        const end = bottomBar ? Math.min(window.innerHeight, bottomBar.getBoundingClientRect().top) : window.innerHeight;

        const box = element.getBoundingClientRect();
        const roomAbove = box.top - MARGIN - start;
        const tooLow = box.bottom + MARGIN - end;
        if (roomAbove < 0) {
            window.scrollBy(0, roomAbove);
        } else if (tooLow > 0) {
            // An element higher than the room between the bars shows its start.
            window.scrollBy(0, Math.min(tooLow, roomAbove));
        }
    }
}
