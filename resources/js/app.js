
import './bootstrap';
import { initializeIcons } from './icons';

/*
|--------------------------------------------------------------------------
| SIPANDA Application Initialization
|--------------------------------------------------------------------------
|
| Initialize shared frontend functionality after the DOM is ready.
|
*/

function initializeApplication() {
    initializeIcons();
}

if (document.readyState === 'loading') {
    document.addEventListener(
        'DOMContentLoaded',
        initializeApplication,
        { once: true }
    );
} else {
    initializeApplication();
}
