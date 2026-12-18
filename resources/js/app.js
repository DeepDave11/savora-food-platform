import './bootstrap';

const formatMoney = (cents) => `$${(cents / 100).toFixed(2)}`;

const escapeHtml = (value) =>
    String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

const showToast = (message, isError = false) => {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `pointer-events-auto flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-medium shadow-lg ring-1 transition-all duration-300 ${
        isError
            ? 'bg-rose-950 text-rose-50 ring-rose-800'
            : 'bg-stone-900 text-stone-50 ring-stone-700'
    }`;
    toast.innerHTML = `
        <span class="inline-flex h-5 w-5 items-center justify-center rounded-full ${
            isError ? 'bg-rose-600' : 'bg-orange-500'
        } text-xs font-bold text-white">${isError ? '!' : '✓'}</span>
        <span></span>
    `;
    toast.querySelector('span:last-child').textContent = message;
    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('opacity-0', 'translate-y-2');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
};

const renderCartDrawer = (cart) => {
    const badges = document.querySelectorAll('[data-cart-count]');
    badges.forEach((el) => {
        el.textContent = cart.item_count;
        el.classList.toggle('hidden', cart.item_count === 0);
    });

    const drawerCount = document.getElementById('drawer-item-count');
    if (drawerCount) drawerCount.textContent = `${cart.item_count} ${cart.item_count === 1 ? 'item' : 'items'}`;

    const drawerSlot = document.getElementById('drawer-slot-label');
    if (drawerSlot && cart.slot_label) drawerSlot.textContent = cart.slot_label;

    document.querySelectorAll('[data-active-slot-label]').forEach((el) => {
        if (cart.slot_label) el.textContent = cart.slot_label;
    });

    const drawerWarnings = document.getElementById('drawer-warnings');
    if (drawerWarnings) {
        const warnings = cart.stock_warnings || [];
        drawerWarnings.classList.toggle('hidden', warnings.length === 0);
        drawerWarnings.innerHTML = warnings.map((w) => `<p>⚠ ${escapeHtml(w)}</p>`).join('');
    }

    const drawerSubtotal = document.getElementById('drawer-subtotal');
    if (drawerSubtotal) drawerSubtotal.textContent = formatMoney(cart.subtotal_cents);

    const drawerItems = document.getElementById('drawer-items');
    const drawerFooter = document.getElementById('drawer-footer');
    if (!drawerItems || !drawerFooter) return;

    if (!cart.items || cart.items.length === 0) {
        drawerItems.innerHTML = `
            <div class="flex flex-col items-center justify-center py-16 text-center">
                <div class="mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-orange-50 text-2xl">🍽️</div>
                <p class="font-semibold text-stone-900">Your bag is empty</p>
                <p class="mt-1 text-sm text-stone-500">Add a chef-crafted dish from the menu to begin.</p>
            </div>
        `;
        drawerFooter.classList.add('hidden');
        return;
    }

    drawerFooter.classList.remove('hidden');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    drawerItems.innerHTML = cart.items
        .map(
            (item) => `
        <div class="flex gap-3.5 border-b border-stone-100 py-4">
            <img src="${escapeHtml(item.image_url)}" alt="${escapeHtml(item.name)}" onerror="this.onerror=null;this.src='/images/fallback-food.svg';" class="h-16 w-16 shrink-0 rounded-xl object-cover bg-orange-50" />
            <div class="min-w-0 flex-1">
                <div class="flex items-start justify-between gap-2">
                    <a href="/dishes/${encodeURIComponent(item.slug)}" class="truncate text-sm font-semibold text-stone-900 hover:text-orange-600">${escapeHtml(item.name)}</a>
                    <span class="text-sm font-semibold text-stone-900">${formatMoney(item.line_total_cents)}</span>
                </div>
                <p class="mt-0.5 text-xs text-stone-500">
                    ${formatMoney(item.unit_price_cents)} each
                    ${item.exceeds_stock ? `<span class="ml-1 font-semibold text-rose-600">· Only ${item.remaining_quantity} left</span>` : ''}
                </p>
                ${item.notes ? `<p class="mt-1 truncate text-xs text-orange-700">Note: ${escapeHtml(item.notes)}</p>` : ''}
                <div class="mt-2.5 flex items-center justify-between">
                    <div class="inline-flex items-center rounded-lg border border-stone-200 bg-stone-50">
                        <button type="button" data-drawer-qty data-dish-id="${item.dish_id}" data-qty="${item.quantity - 1}" class="px-2.5 py-1 text-xs font-bold text-stone-700 hover:text-orange-600 cursor-pointer">−</button>
                        <span class="px-2 text-xs font-semibold text-stone-900">${item.quantity}</span>
                        <button type="button" data-drawer-qty data-dish-id="${item.dish_id}" data-qty="${item.quantity + 1}" class="px-2.5 py-1 text-xs font-bold text-stone-700 hover:text-orange-600 cursor-pointer">+</button>
                    </div>
                    <form method="POST" action="/cart/items/${item.dish_id}" data-ajax-cart-remove data-dish-id="${item.dish_id}">
                        <input type="hidden" name="_token" value="${csrfToken}" />
                        <input type="hidden" name="_method" value="DELETE" />
                        <button type="submit" class="text-xs font-medium text-stone-400 hover:text-rose-600 cursor-pointer">Remove</button>
                    </form>
                </div>
            </div>
        </div>
    `
        )
        .join('');
};

const applyStockSnapshotToDom = (stockMap) => {
    if (!stockMap) return;

    Object.values(stockMap).forEach((stock) => {
        const dishId = stock.dish_id;
        const remaining = Number(stock.remaining_quantity ?? 0);
        const status = stock.status || 'sold_out';
        const isSoldOut = status === 'sold_out' || status === 'paused';
        const isLow = status === 'low';

        // Card / detail stock badge
        document.querySelectorAll(`[data-stock-badge="${dishId}"]`).forEach((badge) => {
            badge.className = `inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[11px] font-bold shadow-xs backdrop-blur-xs ${
                status === 'available'
                    ? 'bg-emerald-50/95 text-emerald-800 border-emerald-200'
                    : isLow
                      ? 'bg-amber-50/95 text-amber-900 border-amber-300'
                      : status === 'paused'
                        ? 'bg-stone-200/95 text-stone-700 border-stone-300'
                        : 'bg-rose-50/95 text-rose-800 border-rose-200'
            }`;
            const dotClass = status === 'available' ? 'bg-emerald-500' : isLow ? 'bg-amber-500' : 'bg-rose-500';
            const label =
                status === 'available'
                    ? `${remaining} left`
                    : isLow
                      ? `Only ${remaining} left!`
                      : status === 'paused'
                        ? 'Paused this hour'
                        : 'Sold out this hour';
            badge.innerHTML = `<span class="h-1.5 w-1.5 rounded-full ${dotClass}"></span><span>${escapeHtml(label)}</span>`;
        });

        // Featured spotlight mini badge
        document.querySelectorAll(`[data-featured-stock="${dishId}"]`).forEach((el) => {
            el.className = `absolute bottom-1.5 left-1.5 rounded-full bg-white/95 px-2 py-0.5 text-[10px] font-bold shadow-2xs ${
                status === 'available' ? 'text-emerald-700' : isLow ? 'text-amber-700' : 'text-rose-700'
            }`;
            el.textContent = remaining > 0 ? `${remaining} left` : 'Sold out';
        });

        // Add to Bag button state
        document.querySelectorAll(`[data-stock-button="${dishId}"]`).forEach((btn) => {
            btn.disabled = isSoldOut;
            if (isSoldOut) {
                btn.classList.add('bg-stone-200', 'text-stone-500', 'cursor-not-allowed');
                btn.classList.remove('bg-orange-600', 'text-white', 'hover:bg-orange-700', 'cursor-pointer');
                btn.textContent = btn.closest('form')?.querySelector('#quantity') ? 'Sold Out for This Hour' : 'Sold Out';
            } else {
                btn.classList.remove('bg-stone-200', 'text-stone-500', 'cursor-not-allowed');
                btn.classList.add('bg-orange-600', 'text-white', 'hover:bg-orange-700', 'cursor-pointer');
                if (!btn.closest('form')?.querySelector('#quantity')) {
                    btn.textContent = '+ Add to Bag';
                }
            }
        });

        // Card muted state
        document.querySelectorAll(`[data-dish-card="${dishId}"]`).forEach((card) => {
            card.classList.toggle('opacity-85', isSoldOut);
            const img = card.querySelector('img');
            if (img) img.classList.toggle('grayscale-[40%]', isSoldOut);
        });
    });
};

const syncSlotHiddenInputs = (picker) => {
    if (!picker) return;
    const [date, hour] = picker.value.split('|');
    const form = picker.closest('form');
    if (!form || !date || hour === undefined) return;
    const dateInput = form.querySelector('input[name="slot_date"], input[name="scheduled_date"]');
    const hourInput = form.querySelector('input[name="slot_hour"], input[name="scheduled_hour"]');
    if (dateInput) dateInput.value = date;
    if (hourInput) hourInput.value = hour;
};

document.addEventListener('DOMContentLoaded', () => {
    const drawer = document.getElementById('cart-drawer');
    const backdrop = document.getElementById('cart-backdrop');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const openDrawer = () => {
        if (!drawer || !backdrop) return;
        backdrop.classList.remove('hidden');
        drawer.classList.remove('translate-x-full');
        document.body.classList.add('overflow-hidden');
    };

    const closeDrawer = () => {
        if (!drawer || !backdrop) return;
        backdrop.classList.add('hidden');
        drawer.classList.add('translate-x-full');
        document.body.classList.remove('overflow-hidden');
    };

    document.querySelectorAll('[data-open-cart]').forEach((btn) => btn.addEventListener('click', openDrawer));
    document.querySelectorAll('[data-close-cart]').forEach((btn) => btn.addEventListener('click', closeDrawer));
    backdrop?.addEventListener('click', closeDrawer);

    // Sync slot pickers with hidden inputs
    document.querySelectorAll('[data-slot-picker]').forEach((picker) => {
        picker.addEventListener('change', () => syncSlotHiddenInputs(picker));
    });

    // Live slot switching on storefront (AJAX without full reload)
    const refreshLiveInventory = async (slotDate = null, slotHour = null) => {
        const metaDate = document.querySelector('meta[name="savora-slot-date"]')?.content;
        const metaHour = document.querySelector('meta[name="savora-slot-hour"]')?.content;
        const date = slotDate || metaDate;
        const hour = slotHour !== null ? slotHour : metaHour;
        if (!date || hour === undefined || hour === '') return;

        const syncLabel = document.getElementById('live-sync-status');
        try {
            const url = `/api/inventory?date=${encodeURIComponent(date)}&hour=${encodeURIComponent(hour)}`;
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            applyStockSnapshotToDom(data.stock);
            if (data.cart) renderCartDrawer(data.cart);
            if (syncLabel) {
                const timeStr = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                syncLabel.textContent = `Live · synced ${timeStr}`;
            }
        } catch {
            if (syncLabel) syncLabel.textContent = 'Offline';
        }
    };

    document.addEventListener('submit', async (e) => {
        const slotForm = e.target.closest('[data-slot-form]');
        if (!slotForm) return;

        // Only intercept on storefront pages; on /cart let full form reload to re-render line warnings cleanly
        if (!document.querySelector('[data-inventory-live-container]')) return;
        e.preventDefault();

        const picker = slotForm.querySelector('[data-slot-picker]');
        if (picker) syncSlotHiddenInputs(picker);

        try {
            const response = await fetch(slotForm.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: new FormData(slotForm),
            });
            const data = await response.json();
            if (response.ok && data.slot) {
                document.querySelector('meta[name="savora-slot-date"]')?.setAttribute('content', data.slot.date);
                document.querySelector('meta[name="savora-slot-hour"]')?.setAttribute('content', String(data.slot.hour));
                if (data.cart) renderCartDrawer(data.cart);
                await refreshLiveInventory(data.slot.date, data.slot.hour);
                showToast(data.message || 'Slot updated.');
                if (data.cart?.has_stock_issues) {
                    showToast('Some bag items exceed stock for this hour.', true);
                }
            }
        } catch {
            slotForm.submit();
        }
    });

    // Periodic live polling for inventory on storefront & dish detail pages
    if (document.querySelector('[data-inventory-live-container]')) {
        const pollSeconds = Math.max(5, Number(document.querySelector('meta[name="savora-poll-seconds"]')?.content || 20));
        setInterval(() => {
            if (!document.hidden) {
                refreshLiveInventory();
            }
        }, pollSeconds * 1000);
    }

    // Live polling for order tracking status page
    const orderTracker = document.querySelector('[data-order-live-status]');
    if (orderTracker) {
        const statusUrl = orderTracker.dataset.orderLiveStatus;
        const badge = orderTracker.querySelector('[data-order-status-badge]');
        const syncLabel = orderTracker.querySelector('[data-order-sync-label]');

        const pollOrder = async () => {
            if (document.hidden) return;
            try {
                const res = await fetch(statusUrl, { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (badge) {
                    badge.className = `inline-flex items-center rounded-full border px-4 py-1.5 text-xs font-bold ${data.status_badge_classes}`;
                    badge.textContent = data.status_label;
                }
                if (data.step_index >= 0) {
                    orderTracker.querySelectorAll('[data-order-step]').forEach((card) => {
                        const idx = Number(card.dataset.orderStep);
                        const done = idx <= data.step_index;
                        card.className = `rounded-xl border p-3 text-center ${
                            done ? 'border-orange-300 bg-orange-50' : 'border-stone-200 bg-stone-50 opacity-60'
                        }`;
                        const circle = card.querySelector('[data-order-step-circle]');
                        if (circle) {
                            circle.className = `mx-auto flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold ${
                                done ? 'bg-orange-600 text-white' : 'bg-stone-200 text-stone-600'
                            }`;
                            circle.textContent = done ? '✓' : String(idx + 1);
                        }
                        const label = card.querySelector('[data-order-step-label]');
                        if (label) {
                            label.className = `mt-2 text-xs font-semibold ${done ? 'text-stone-900' : 'text-stone-500'}`;
                        }
                    });
                }
                if (syncLabel) {
                    const timeStr = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                    syncLabel.textContent = `Live · ${timeStr}`;
                }
            } catch {
                // Silent fail on transient network blip
            }
        };

        setInterval(pollOrder, 10000);
    }

    // AJAX Add to Bag
    document.addEventListener('submit', async (e) => {
        const addForm = e.target.closest('[data-ajax-add-cart]');
        if (!addForm) return;
        e.preventDefault();

        const submitBtn = addForm.querySelector('button[type="submit"]');
        const originalHtml = submitBtn?.innerHTML;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Adding…';
        }

        try {
            const response = await fetch(addForm.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: new FormData(addForm),
            });
            const data = await response.json();
            if (data.cart) renderCartDrawer(data.cart);
            if (!response.ok) {
                showToast(data.message || 'Could not add item.', true);
                return;
            }
            showToast(data.message);
        } catch {
            addForm.submit();
        } finally {
            if (submitBtn && originalHtml) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHtml;
            }
        }
    });

    // Drawer quantity buttons
    document.addEventListener('click', async (e) => {
        const qtyBtn = e.target.closest('[data-drawer-qty]');
        if (!qtyBtn) return;

        const dishId = qtyBtn.dataset.dishId;
        const qty = Number(qtyBtn.dataset.qty);

        try {
            const response = await fetch(`/cart/items/${dishId}`, {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ quantity: qty }),
            });
            const data = await response.json();
            if (response.ok && data.cart) {
                renderCartDrawer(data.cart);
            }
        } catch {
            window.location.reload();
        }
    });

    // Drawer remove form
    document.addEventListener('submit', async (e) => {
        const removeForm = e.target.closest('[data-ajax-cart-remove]');
        if (!removeForm) return;
        e.preventDefault();

        try {
            const response = await fetch(removeForm.action, {
                method: 'DELETE',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
            });
            const data = await response.json();
            if (response.ok && data.cart) {
                renderCartDrawer(data.cart);
                showToast(data.message);
            }
        } catch {
            removeForm.submit();
        }
    });

    // Admin Hourly Inventory Matrix inline AJAX adjustments
    const updateInventoryCellDom = (cell, slot) => {
        if (!cell || !slot) return;
        const remainingEl = cell.querySelector('[data-cell-remaining]');
        const initialEl = cell.querySelector('[data-cell-initial]');
        const toggleBtn = cell.querySelector('[data-inv-toggle]');
        if (remainingEl) remainingEl.textContent = slot.remaining_quantity;
        if (initialEl) initialEl.textContent = slot.initial_quantity;
        if (toggleBtn) {
            toggleBtn.dataset.nextActive = slot.is_active ? '0' : '1';
            toggleBtn.textContent = slot.is_active ? 'Pause' : 'Resume';
        }

        const colorClasses =
            slot.status === 'available'
                ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
                : slot.status === 'low'
                  ? 'bg-amber-50 border-amber-300 text-amber-900'
                  : slot.status === 'paused'
                    ? 'bg-stone-100 border-stone-300 text-stone-500'
                    : 'bg-rose-50 border-rose-300 text-rose-900';

        cell.className = `rounded-xl border p-2 text-center transition ${colorClasses}`;
    };

    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-inv-delta], [data-inv-toggle]');
        if (!btn) return;
        const cell = btn.closest('[data-inv-cell]');
        if (!cell) return;

        const payload = {
            dish_id: Number(cell.dataset.dishId),
            inventory_date: cell.dataset.date,
            hour: Number(cell.dataset.hour),
        };

        if (btn.hasAttribute('data-inv-delta')) {
            payload.delta = Number(btn.dataset.invDelta);
        } else {
            payload.is_active = btn.dataset.nextActive === '1';
        }

        btn.disabled = true;
        try {
            const response = await fetch('/admin/inventory/slot', {
                method: 'PATCH',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });
            const data = await response.json();
            if (response.ok && data.slot) {
                updateInventoryCellDom(cell, data.slot);
                showToast('Hourly stock saved.');
            } else {
                showToast(data.message || 'Could not update slot.', true);
            }
        } catch {
            showToast('Network error updating slot.', true);
        } finally {
            btn.disabled = false;
        }
    });
});
