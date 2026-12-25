const money = (amount) => `Rp ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(amount)}`;
const cartKey = 'cibro-dine-in-cart';
let cart = [];

try {
    cart = JSON.parse(sessionStorage.getItem(cartKey) || '[]');
    if (!Array.isArray(cart)) cart = [];
} catch {
    cart = [];
}

const persistCart = () => {
    sessionStorage.setItem(cartKey, JSON.stringify(cart));
};

const toggleCart = (open) => {
    document.body.classList.toggle('cart-open', open);
    document.querySelector('.cart-drawer')?.setAttribute('aria-hidden', String(!open));
};

const renderCart = () => {
    const lines = document.querySelector('[data-cart-lines]');
    const form = document.querySelector('[data-order-form]');
    if (!lines || !form) return;

    lines.replaceChildren();
    const count = cart.reduce((sum, item) => sum + item.quantity, 0);
    const total = cart.reduce((sum, item) => sum + Number(item.price) * item.quantity, 0);
    document.querySelectorAll('[data-cart-count]').forEach((el) => { el.textContent = `(${count})`; });
    document.querySelectorAll('[data-mobile-count]').forEach((el) => { el.textContent = String(count); });
    document.querySelectorAll('[data-cart-total], [data-mobile-total]').forEach((el) => { el.textContent = money(total); });

    if (!cart.length) {
        const empty = document.createElement('p');
        empty.className = 'empty-cart';
        empty.textContent = 'Your cart is waiting for something lovely.';
        lines.append(empty);
    }

    cart.forEach((item, index) => {
        const line = document.createElement('div');
        line.className = 'cart-line';
        const top = document.createElement('div');
        top.className = 'cart-line-top';
        const title = document.createElement('strong');
        title.textContent = item.name;
        const price = document.createElement('span');
        price.className = 'cart-line-price';
        price.textContent = money(Number(item.price) * item.quantity);
        top.append(title, price);

        const bottom = document.createElement('div');
        bottom.className = 'cart-line-bottom';
        const quantity = document.createElement('div');
        quantity.className = 'quantity-control';
        const decrease = document.createElement('button');
        decrease.type = 'button';
        decrease.textContent = '−';
        decrease.setAttribute('aria-label', `Kurangi ${item.name}`);
        decrease.addEventListener('click', () => {
            item.quantity -= 1;
            if (item.quantity < 1) cart.splice(index, 1);
            persistCart();
            renderCart();
        });
        const amount = document.createElement('span');
        amount.textContent = String(item.quantity);
        const increase = document.createElement('button');
        increase.type = 'button';
        increase.textContent = '+';
        increase.setAttribute('aria-label', `Tambah ${item.name}`);
        increase.addEventListener('click', () => {
            if (item.quantity < 30) item.quantity += 1;
            persistCart();
            renderCart();
        });
        quantity.append(decrease, amount, increase);
        bottom.append(quantity);

        const note = document.createElement('textarea');
        note.className = 'cart-note';
        note.maxLength = 500;
        note.placeholder = 'Catatan untuk barista (opsional)';
        note.value = item.note || '';
        note.addEventListener('input', () => {
            item.note = note.value;
            persistCart();
            syncOrderFields(form);
        });
        line.append(top, bottom, note);
        lines.append(line);
    });

    syncOrderFields(form);
};

const syncOrderFields = (form) => {
    form.querySelectorAll('[data-cart-field]').forEach((field) => field.remove());
    cart.forEach((item, index) => {
        [
            [`items[${index}][id_menu]`, item.id],
            [`items[${index}][jumlah]`, item.quantity],
            [`items[${index}][catatan_pesanan]`, item.note || ''],
        ].forEach(([name, value]) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = String(value);
            input.dataset.cartField = 'true';
            form.append(input);
        });
    });
};

document.querySelectorAll('[data-add-menu]').forEach((button) => {
    button.addEventListener('click', () => {
        const existing = cart.find((item) => item.id === button.dataset.id);
        if (existing) {
            if (existing.quantity < 30) existing.quantity += 1;
        } else {
            cart.push({ id: button.dataset.id, name: button.dataset.name, price: button.dataset.price, quantity: 1, note: '' });
        }
        persistCart();
        renderCart();
        toggleCart(true);
    });
});

document.querySelectorAll('[data-cart-open]').forEach((button) => button.addEventListener('click', () => toggleCart(true)));
document.querySelectorAll('[data-cart-close]').forEach((button) => button.addEventListener('click', () => toggleCart(false)));
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') toggleCart(false);
});
document.querySelector('[data-order-form]')?.addEventListener('submit', (event) => {
    if (!cart.length) {
        event.preventDefault();
        toggleCart(true);
        return;
    }
    sessionStorage.removeItem(cartKey);
});
renderCart();

document.querySelectorAll('[data-pos-select]').forEach((checkbox) => {
    checkbox.addEventListener('change', () => {
        const row = checkbox.closest('.pos-item');
        row.querySelectorAll('input:not([type=checkbox])').forEach((input) => { input.disabled = !checkbox.checked; });
        updatePosTotal();
    });
});
document.querySelectorAll('[data-pos-form] input').forEach((input) => input.addEventListener('input', updatePosTotal));

function updatePosTotal() {
    const form = document.querySelector('[data-pos-form]');
    if (!form) return;
    const total = [...form.querySelectorAll('[data-pos-select]:checked')].reduce((sum, checkbox) => {
        const row = checkbox.closest('.pos-item');
        const quantity = Number(row.querySelector('.qty-input').value) || 0;
        return sum + Math.round(Number(row.dataset.price) * 100) * quantity;
    }, 0) / 100;
    const received = Number(form.querySelector('[data-cash-input]').value) || 0;
    form.querySelector('[data-pos-total]').textContent = money(total);
    form.querySelector('[data-pos-change]').textContent = money(Math.max(0, received - total));
}

document.querySelector('[data-nav-toggle]')?.addEventListener('click', () => {
    document.querySelector('.panel-shell')?.classList.toggle('nav-open');
});

document.querySelectorAll('[data-dialog-open]').forEach((button) => {
    button.addEventListener('click', () => {
        document.getElementById(button.dataset.dialogOpen)?.showModal();
    });
});
document.querySelectorAll('[data-dialog-close]').forEach((button) => {
    button.addEventListener('click', () => button.closest('dialog')?.close());
});
document.querySelectorAll('[data-correction-form]').forEach((form) => {
    const action = form.querySelector('[data-correction-action]');
    const fields = form.querySelector('[data-correction-fields]');
    const setAdjustmentFields = () => {
        const enabled = action.value === 'adjust';
        fields.querySelectorAll('input').forEach((input) => {
            input.disabled = !enabled;
            input.required = enabled;
        });
    };
    action.addEventListener('change', setAdjustmentFields);
    setAdjustmentFields();
    form.addEventListener('submit', (event) => {
        const message = action.value === 'cancel'
            ? 'Batalkan transaksi ini?'
            : 'Simpan koreksi transaksi ini?';
        if (!window.confirm(message)) event.preventDefault();
    });
});
