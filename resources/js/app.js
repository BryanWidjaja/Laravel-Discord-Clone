import axios from 'axios';
import { Dropdown, Modal, Tab, Toast, Tooltip } from 'bootstrap';
import { initAuthPage } from './auth';
import { initChat } from './chat';
import { initImageCropper } from './cropper';
import { initEcho } from './echo';
import { initPresence } from './presence';
import { initUserDetailModal } from './profile-modal';
import { initWorkspace } from './workspace';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const csrfMeta = document.querySelector('meta[name="csrf-token"]');

if (csrfMeta) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfMeta.getAttribute('content');
}

window.BootstrapUI = {
    Dropdown,
    Modal,
    Tab,
    Toast,
    Tooltip
};

document.addEventListener('DOMContentLoaded', () => {
    const tooltipElements = document.querySelectorAll('[data-bs-toggle="tooltip"]');

    tooltipElements.forEach((element) => {
        new Tooltip(element);
    });

    initEcho();
    initAuthPage();
    initImageCropper();
    initUserDetailModal();
    initPresence();
    initWorkspace();
    initChat();

    const modalToReopen = document.querySelector('[data-open-on-load]');

    if (modalToReopen) {
        Modal.getOrCreateInstance(modalToReopen).show();
    }
});
