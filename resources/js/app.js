// Only the Bootstrap components used by the public site. Importing the full
// bundle pulled in ~100 kB of unused JavaScript (dropdown, modal, carousel...).
// Side-effect imports register the data-api handlers for data-bs-toggle.
import 'bootstrap/js/dist/collapse';
import 'bootstrap/js/dist/tab';

// Sticky header shadow after a small scroll.
const header = document.querySelector('.site-header');

if (header) {
    const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 8);

    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
}

// Demo forms: prevent submission and reveal the success message.
document.querySelectorAll('[data-demo-form]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        event.preventDefault();

        if (!form.reportValidity()) {
            return;
        }

        const success = form.querySelector('[data-form-success]');

        if (success) {
            success.hidden = false;
            success.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        form.reset();
    });
});

// Cart demo: quantity, totals, and removal.
const cart = document.querySelector('[data-cart]');

if (cart) {
    const currency = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    });
    const rows = () => [...cart.querySelectorAll('[data-cart-row]')];
    const empty = document.querySelector('[data-cart-empty]');
    const summaryCol = document.querySelector('[data-cart-summary-col]');
    const listCol = document.querySelector('[data-cart-list-col]');
    const counts = document.querySelectorAll('[data-item-count]');

    const update = () => {
        let subtotal = 0;
        let count = 0;

        rows().forEach((row) => {
            const input = row.querySelector('[data-qty]');
            const qty = Math.min(99, Math.max(1, parseInt(input.value, 10) || 1));
            const price = Number(row.dataset.price);

            input.value = qty;
            subtotal += price * qty;
            count += qty;
            row.querySelector('[data-line-total]').textContent = currency.format(price * qty);
        });

        const tax = Math.round(subtotal * 0.1);
        const service = Math.round(subtotal * 0.05);
        const total = subtotal + tax + service;

        document.querySelector('[data-subtotal]').textContent = currency.format(subtotal);
        document.querySelector('[data-tax]').textContent = currency.format(tax);
        document.querySelector('[data-service]').textContent = currency.format(service);
        document.querySelector('[data-total]').textContent = currency.format(total);

        counts.forEach((element) => {
            element.textContent = count;
        });

        const hasItems = rows().length > 0;

        if (empty) {
            empty.hidden = hasItems;
        }

        if (summaryCol) {
            summaryCol.classList.toggle('d-none', !hasItems);
        }

        if (listCol) {
            listCol.classList.toggle('col-lg-8', hasItems);
            listCol.classList.toggle('col-12', !hasItems);
        }
    };

    cart.addEventListener('click', (event) => {
        const qtyButton = event.target.closest('[data-qty-btn]');

        if (qtyButton) {
            const input = qtyButton.closest('[data-cart-row]').querySelector('[data-qty]');

            input.value = (parseInt(input.value, 10) || 1) + Number(qtyButton.dataset.qtyBtn);
            update();

            return;
        }

        const removeButton = event.target.closest('[data-cart-remove]');

        if (removeButton) {
            removeButton.closest('[data-cart-row]').remove();
            update();
        }
    });

    cart.querySelectorAll('[data-qty]').forEach((input) => {
        input.addEventListener('change', update);
        input.addEventListener('input', update);
    });

    update();
}
