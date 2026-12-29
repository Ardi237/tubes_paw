(() => {
    const form = document.querySelector('[data-cashier-form]');
    if (!form) return;

    const catalog = [...form.querySelectorAll('[data-catalog-item]')];
    const search = form.querySelector('[data-catalog-search]');
    const typeFilter = form.querySelector('[data-catalog-type]');
    const emptySearch = form.querySelector('[data-catalog-empty]');
    const cartList = form.querySelector('[data-cart-list]');
    const rowTemplate = document.querySelector('[data-cart-row-template]');
    const modeInputs = [...form.querySelectorAll('[data-order-mode]')];
    const directFields = form.querySelector('[data-direct-fields]');
    const titipFields = form.querySelector('[data-titip-fields]');
    const titipPhone = form.querySelector('[data-titip-phone]');
    const directSubmit = form.querySelector('[data-direct-submit]');
    const titipActions = form.querySelector('[data-titip-actions]');
    const submitButtons = [...form.querySelectorAll('[data-cart-submit]')];
    const currency = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' });
    const cart = new Map();
    let nextIndex = 0;

    const money = (cents) => currency.format(cents / 100);
    const cents = (value) => Math.round(Number(value || 0) * 100);
    const isTitip = () => modeInputs.find((input) => input.checked)?.value === 'titip';

    function filterCatalog() {
        const query = search.value.trim().toLocaleLowerCase('id-ID');
        const selectedType = typeFilter.value;
        let visible = 0;
        catalog.forEach((product) => {
            const matches = product.dataset.name.toLocaleLowerCase('id-ID').includes(query)
                && (selectedType === 'all' || product.dataset.type === selectedType)
                && (!isTitip() || product.dataset.type === 'service');
            product.hidden = !matches;
            if (matches) visible++;
        });
        emptySearch.hidden = visible > 0 || catalog.length === 0;
    }

    function updateTotals() {
        let subtotal = 0;
        let discount = 0;
        let valid = cart.size > 0;
        cart.forEach(({ product, row }) => {
            const quantityInput = row.querySelector('[data-row-quantity]');
            const discountInput = row.querySelector('[data-row-discount]');
            const quantity = Number(quantityInput.value);
            const price = cents(product.dataset.price);
            const lineGross = Number.isInteger(quantity) && quantity > 0 ? price * quantity : 0;
            const lineDiscount = cents(discountInput.value);
            discountInput.setCustomValidity(lineDiscount > lineGross ? 'Diskon melebihi jumlah item.' : '');
            if (!quantityInput.checkValidity() || !discountInput.checkValidity()
                || lineDiscount < 0 || lineDiscount > lineGross) valid = false;
            subtotal += lineGross;
            discount += lineDiscount;
            row.querySelector('[data-row-total]').textContent = money(Math.max(0, lineGross - lineDiscount));
        });
        form.querySelector('[data-cart-subtotal]').textContent = money(subtotal);
        form.querySelector('[data-cart-discount]').textContent = money(discount);
        form.querySelector('[data-cart-total]').textContent = money(Math.max(0, subtotal - discount));
        form.querySelector('[data-cart-count]').textContent = String(cart.size);
        form.querySelector('[data-cart-empty]').hidden = cart.size > 0;
        submitButtons.forEach((button) => {
            const active = isTitip() ? titipActions.contains(button) : button === directSubmit;
            button.disabled = !active || !valid || subtotal - discount <= 0;
        });
    }

    function updateMode() {
        const titip = isTitip();
        form.action = titip ? form.dataset.titipAction : form.dataset.directAction;
        directFields.hidden = titip;
        directFields.querySelectorAll('input, textarea, select').forEach((input) => { input.disabled = titip; });
        titipFields.hidden = !titip;
        titipFields.querySelectorAll('input, textarea, select').forEach((input) => { input.disabled = !titip; });
        titipPhone.required = titip;
        directSubmit.hidden = titip;
        titipActions.hidden = !titip;
        typeFilter.querySelector('[value="goods"]').disabled = titip;

        if (titip) {
            for (const [key, { product, row }] of cart) {
                if (product.dataset.type === 'goods') {
                    cart.delete(key);
                    row.remove();
                }
            }
            typeFilter.value = 'service';
        } else {
            typeFilter.value = 'all';
        }
        filterCatalog();
        updateTotals();
    }

    function addProduct(product, initialQuantity = 1, initialDiscount = 0) {
        if (!product || product.disabled || (isTitip() && product.dataset.type !== 'service')) return;
        const key = product.dataset.key;
        if (cart.has(key)) {
            const quantityInput = cart.get(key).row.querySelector('[data-row-quantity]');
            quantityInput.value = String(Math.min(Number(quantityInput.max), Number(quantityInput.value) + initialQuantity));
            updateTotals();
            return;
        }

        const index = nextIndex++;
        const row = rowTemplate.content.firstElementChild.cloneNode(true);
        const quantityInput = row.querySelector('[data-row-quantity]');
        const discountInput = row.querySelector('[data-row-discount]');
        const typeInput = row.querySelector('[data-row-type]');
        const idInput = row.querySelector('[data-row-id]');
        row.dataset.key = key;
        row.querySelector('[data-row-name]').textContent = product.dataset.name;
        row.querySelector('[data-row-price]').textContent = `Harga satuan ${money(cents(product.dataset.price))}`;
        quantityInput.name = `details[${index}][quantity]`;
        quantityInput.id = `cart-quantity-${index}`;
        quantityInput.value = String(initialQuantity);
        row.querySelector('[data-row-quantity-label]').htmlFor = quantityInput.id;
        if (product.dataset.stock !== undefined) quantityInput.max = product.dataset.stock;
        discountInput.name = `details[${index}][discount_amount]`;
        discountInput.id = `cart-discount-${index}`;
        discountInput.value = String(initialDiscount);
        row.querySelector('[data-row-discount-label]').htmlFor = discountInput.id;
        typeInput.name = `details[${index}][item_type]`;
        typeInput.value = product.dataset.type;
        idInput.name = `details[${index}][item_id]`;
        idInput.value = product.dataset.id;
        cartList.append(row);
        cart.set(key, { product, row });
        updateTotals();
    }

    search.addEventListener('input', filterCatalog);
    typeFilter.addEventListener('change', filterCatalog);
    modeInputs.forEach((input) => input.addEventListener('change', updateMode));
    form.querySelector('[data-catalog-list]').addEventListener('click', (event) => {
        const product = event.target.closest('[data-catalog-item]');
        if (product) addProduct(product);
    });
    cartList.addEventListener('input', updateTotals);
    cartList.addEventListener('click', (event) => {
        const button = event.target.closest('[data-row-remove]');
        if (!button) return;
        const row = button.closest('[data-cart-row]');
        cart.delete(row.dataset.key);
        row.remove();
        updateTotals();
    });
    form.addEventListener('submit', (event) => {
        updateTotals();
        if (!event.submitter || event.submitter.disabled) event.preventDefault();
    });

    for (const item of Object.values(window.cashierInitialItems ?? {})) {
        const product = catalog.find((entry) => entry.dataset.key === `${item.item_type}:${item.item_id}`);
        addProduct(product, Number(item.quantity) || 1, Number(item.discount_amount) || 0);
    }
    updateMode();
})();
