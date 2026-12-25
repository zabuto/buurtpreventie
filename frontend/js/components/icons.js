import { html, svg } from '../../vendor/lit-core.min.js';

const LINES = {
    home: svg`<path d="M3 10.5 12 3l9 7.5V21H3z"></path>`,
    calendar: svg`<rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M3 10h18M8 3v4M16 3v4"></path>`,
    check: svg`<path d="M9 11l3 3 8-8M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"></path>`,
};

/** An icon of 24 by 24 units in the colour of the text; decoration, so the text beside it says what it means. */
export function icon(name) {
    return html`<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">${LINES[name]}</svg>`;
}

const DRAWINGS = {
    'page-not-found': svg`<g transform="translate(-50 0)"><circle class="drawn-primary" cx="150" cy="64" r="34"></circle><text x="139" y="78" font-size="40">?</text></g>`,
    'under-construction': svg`<g transform="translate(-23 0)"><path class="drawn-thick" d="M70 128V84M150 128V84"></path><path class="drawn-filled" d="M60 64h100v22H60z"></path><path class="drawn-stripes" d="M72 64 62 86M92 64 82 86M112 64l-10 22M132 64l-10 22M152 64l-10 22"></path><path class="drawn-cone" d="M170 128l8-34 8 34z"></path><path class="drawn-cone" d="M173 116h10"></path></g>`,
    error: svg`<path class="drawn-thick" d="M100 30V128"></path><path class="drawn-faint" d="M100 38H42L30 50l12 12h58z"></path><path class="drawn-primary" d="M100 70h58l12 12-12 12h-58z"></path><text x="150" y="40" font-size="30">?</text>`,
    'error-offline': svg`<g transform="translate(-39 0)"><path class="drawn" d="M98 66a60 60 0 0 1 80 0M110 80a42 42 0 0 1 56 0M122 94a24 24 0 0 1 32 0"></path><circle class="drawn-dot" cx="138" cy="110" r="5"></circle><path class="drawn-primary" d="M100 40l78 80"></path></g>`,
};

/** The drawing on a dead-end screen; decoration. */
export function drawing(name) {
    return html`
        <svg class="drawing" viewBox="0 0 200 140" aria-hidden="true">
            <path class="drawn-ground" d="M12 128H188"></path>
            ${DRAWINGS[name]}
        </svg>
    `;
}
