const menuToggle = document.querySelector('.menu-toggle');
const navigation = document.querySelector('#main-navigation');
const mobileViewport = window.matchMedia('(max-width: 760px)');

if (menuToggle && navigation) {
    menuToggle.hidden = false;
    document.documentElement.classList.add('navigation-enhanced');

    const closeMenu = (restoreFocus = false) => {
        menuToggle.setAttribute('aria-expanded', 'false');
        menuToggle.setAttribute('aria-label', 'Open navigation');
        if (restoreFocus) menuToggle.focus();
    };
    menuToggle.addEventListener('click', () => {
        const open = menuToggle.getAttribute('aria-expanded') !== 'true';
        menuToggle.setAttribute('aria-expanded', String(open));
        menuToggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') closeMenu(true);
    });
    document.addEventListener('click', (event) => {
        if (!event.target.closest('.header-inner')) closeMenu();
    });
    navigation.addEventListener('click', (event) => {
        if (event.target.closest('a')) closeMenu();
    });
    mobileViewport.addEventListener('change', () => closeMenu());
}

const inquiryForm = document.querySelector('[data-inquiry-form]');
if (inquiryForm) {
    const message = inquiryForm.querySelector('#message');
    const counter = inquiryForm.querySelector('[data-character-count]');
    const updateCounter = () => {
        counter.textContent = `${message.value.length.toLocaleString()} / 2,000`;
    };
    message.addEventListener('input', updateCounter);
    updateCounter();

    inquiryForm.addEventListener('submit', () => {
        const submit = inquiryForm.querySelector('button[type="submit"]');
        submit.disabled = true;
        inquiryForm.querySelector('[data-submit-label]').textContent = 'Sending inquiry…';
    });
    window.addEventListener('pageshow', () => {
        const submit = inquiryForm.querySelector('button[type="submit"]');
        submit.disabled = false;
        const label = inquiryForm.querySelector('[data-submit-label]');
        label.textContent = label.dataset.originalLabel;
    });
    const label = inquiryForm.querySelector('[data-submit-label]');
    label.dataset.originalLabel = label.textContent;
}

document.querySelector('[data-focus-target]')?.focus();

const whatsappTrigger = document.querySelector('[data-whatsapp-trigger]');
const whatsappPanel = document.querySelector('[data-whatsapp-panel]');
if (whatsappTrigger && whatsappPanel) {
    const form = whatsappPanel.querySelector('[data-whatsapp-form]');
    const name = form.querySelector('[data-whatsapp-name]');
    const question = form.querySelector('[data-whatsapp-question]');
    const status = form.querySelector('[data-whatsapp-status]');
    whatsappTrigger.setAttribute('role', 'button');
    whatsappTrigger.setAttribute('aria-controls', whatsappPanel.id);
    whatsappTrigger.setAttribute('aria-expanded', 'false');
    whatsappTrigger.setAttribute('aria-label', 'Open WhatsApp contact panel');

    const closeWhatsapp = (restoreFocus = false) => {
        whatsappPanel.hidden = true;
        whatsappTrigger.setAttribute('aria-expanded', 'false');
        whatsappTrigger.setAttribute('aria-label', 'Open WhatsApp contact panel');
        if (restoreFocus) whatsappTrigger.focus();
    };
    whatsappTrigger.addEventListener('click', (event) => {
        event.preventDefault();
        if (!whatsappPanel.hidden) {
            closeWhatsapp(true);
            return;
        }
        whatsappPanel.hidden = false;
        whatsappTrigger.setAttribute('aria-expanded', 'true');
        whatsappTrigger.setAttribute('aria-label', 'Close WhatsApp contact panel');
        name.focus();
    });
    whatsappTrigger.addEventListener('keydown', (event) => {
        if (event.key === ' ') {
            event.preventDefault();
            whatsappTrigger.click();
        }
    });
    whatsappPanel.querySelector('[data-whatsapp-close]').addEventListener('click', () => closeWhatsapp(true));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !whatsappPanel.hidden) {
            event.preventDefault();
            closeWhatsapp(true);
        }
    });
    document.addEventListener('click', (event) => {
        if (!whatsappPanel.hidden && !whatsappPanel.contains(event.target) && !whatsappTrigger.contains(event.target)) {
            closeWhatsapp();
        }
    });
    for (const field of [name, question]) {
        field.addEventListener('input', () => {
            field.setCustomValidity('');
            status.textContent = '';
        });
    }
    form.addEventListener('submit', (event) => {
        for (const field of [name, question]) {
            field.setCustomValidity(field.value.trim() ? '' : 'Please enter a value, not just spaces.');
        }
        if (!form.reportValidity()) {
            event.preventDefault();
            return;
        }
        form.querySelector('[data-whatsapp-message]').value = `Hello Surface School of IT, my name is ${name.value.trim()}.\n\n${question.value.trim()}`;
        status.textContent = 'Review and send your message in WhatsApp.';
    });
}
