let cart = [];

function escapeHtml(value) {
    const element = document.createElement('div');
    element.textContent = String(value);
    return element.innerHTML;
}

function addToCart(id, name, price, stock) {
    const numericPrice = Number(price);
    const maxStock = Number(stock);
    const existing = cart.find(item => item.id === id);

    if (maxStock <= 0) {
        alert(`${name} is out of stock.`);
        return;
    }

    if (existing) {
        if (existing.qty >= maxStock) {
            alert(`Only ${maxStock} ${name} left in stock.`);
            return;
        }
        existing.qty++;
    } else {
        cart.push({
            id: Number(id),
            name: String(name),
            price: numericPrice,
            qty: 1,
            stock: maxStock
        });
    }

    renderCart();
}

function removeFromCart(id) {
    cart = cart.filter(item => item.id !== id);
    renderCart();
}

function increaseQty(id) {
    const item = cart.find(i => i.id === id);
    if (!item) return;

    if (item.qty >= item.stock) {
        alert(`Only ${item.stock} ${item.name} left in stock.`);
        return;
    }

    item.qty++;
    renderCart();
}

function decreaseQty(id) {
    const item = cart.find(i => i.id === id);
    if (!item) return;

    if (item.qty > 1) {
        item.qty--;
        renderCart();
    } else {
        // If qty is 1, remove the item
        removeFromCart(id);
    }
}

function renderCart() {
    const list = document.getElementById('cart-list');
    const totalElement = document.getElementById('cart-total');
    const hiddenInput = document.getElementById('items-input');

    if (cart.length === 0) {
        list.innerHTML = '<p class="empty">Click items to add</p>';
        totalElement.textContent = '0.00';
        hiddenInput.value = '';
        return;
    }

    let total = 0;

    list.innerHTML = cart.map(item => {
    const itemTotal = item.price * item.qty;
    total += itemTotal;

    return `
        <div class="cart-row">
            <div class="cart-item-info">
                <span class="cart-name">${escapeHtml(item.name)}</span>
                <div class="cart-qty-controls">
                    <button type="button" class="qty-btn" onclick="decreaseQty(${item.id})" aria-label="Decrease quantity">−</button>
                    <span class="qty-value">${item.qty}</span>
                    <button type="button" class="qty-btn" onclick="increaseQty(${item.id})" aria-label="Increase quantity">+</button>
                </div>
            </div>
            <div class="cart-item-right">
                <span class="cart-item-total">₱${itemTotal.toFixed(2)}</span>
                <button type="button" class="cart-remove" onclick="removeFromCart(${item.id})" aria-label="Remove ${escapeHtml(item.name)}">✕</button>
            </div>
        </div>
    `;
}).join('');

    totalElement.textContent = total.toFixed(2);
    hiddenInput.value = JSON.stringify(cart);
}

document.querySelectorAll('.category-filter').forEach(button => {
    button.addEventListener('click', () => {
        const selectedCategory = button.dataset.categoryId;

        document.querySelectorAll('.category-filter').forEach(filter => {
            filter.classList.remove('active');
        });
        button.classList.add('active');

        document.querySelectorAll('.pos-item').forEach(product => {
            const productCategory = product.dataset.categoryId;
            const matches =
                selectedCategory === 'all' ||
                productCategory === selectedCategory;

            product.hidden = !matches;
        });
    });
});

document.getElementById('order-form').addEventListener('submit', event => {
    renderCart();

    if (cart.length === 0) {
        event.preventDefault();
        alert('Please add at least one item to the cart.');
    }
});