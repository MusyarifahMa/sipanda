import './bootstrap';
import { initializeIcons } from './icons';
import './ui-interactions';
import './navigation';

/*
|--------------------------------------------------------------------------
| SIPANDA Application Initialization
|--------------------------------------------------------------------------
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
