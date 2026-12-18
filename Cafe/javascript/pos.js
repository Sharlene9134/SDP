let cart = [];

function addToCart(id, name, price) {
    const existing = cart.find(i => i.id === id);
    if (existing) {
        existing.qty++;
    } else {
        cart.push({ id, name, price, qty: 1 });
    }
    renderCart();
}

function removeFromCart(id) {
    cart = cart.filter(i => i.id !== id);
    renderCart();
}

function renderCart() {
    const list = document.getElementById('cart-list');
    const totalEl = document.getElementById('cart-total');
    const hidden = document.getElementById('items-input');

    if (cart.length === 0) {
        list.innerHTML = '<p class="empty">Click items to add</p>';
        totalEl.textContent = '0.00';
        hidden.value = '';
        return;
    }

    let total = 0;
    list.innerHTML = cart.map(item => {
        total += item.price * item.qty;
        return `
            <div class="cart-row">
                <span>${item.name} x${item.qty}</span>
                <span>₱${(item.price * item.qty).toFixed(2)}</span>
                <button type="button" onclick="removeFromCart(${item.id})">✕</button>
            </div>
        `;
    }).join('');

    totalEl.textContent = total.toFixed(2);
    hidden.value = JSON.stringify(cart);
}