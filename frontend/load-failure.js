// Tells that the app cannot load when a script does not arrive. The app cannot do this itself, because nothing of it
// runs then, and the error of a script reaches a listener on the window only while the event travels down.
window.addEventListener('error', function (event) {
    'use strict';

    if (event.target && event.target.tagName === 'SCRIPT') {
        document.getElementById('load-failure').hidden = false;
    }
}, true);
