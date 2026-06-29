(() => {
    const body = document.body;
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const close = document.querySelector('[data-sidebar-close]');
    const overlay = document.querySelector('[data-sidebar-overlay]');

    const setSidebar = (open) => {
        body.classList.toggle('admin-sidebar-open', open);
        toggle?.setAttribute('aria-expanded', String(open));
    };

    toggle?.addEventListener('click', () => setSidebar(!body.classList.contains('admin-sidebar-open')));
    close?.addEventListener('click', () => setSidebar(false));
    overlay?.addEventListener('click', () => setSidebar(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setSidebar(false);
    });

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm || 'Are you sure?')) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-section-sortable]').forEach((container) => {
        let draggedCard = null;
        const changedInput = document.querySelector('[data-sort-changed]');

        const cards = () => [...container.querySelectorAll(':scope > [data-section-card]')];
        const updateSortOrders = () => {
            cards().forEach((card, index) => {
                const order = (index + 1) * 10;
                const input = card.querySelector('[data-sort-input]');
                const label = card.querySelector('[data-order-label]');
                if (input) input.value = String(order);
                if (label) label.textContent = `Order ${order}`;
            });
            if (changedInput) changedInput.value = '1';
        };
        const moveCard = (card, direction) => {
            const list = cards();
            const index = list.indexOf(card);
            const targetIndex = index + direction;
            if (index < 0 || targetIndex < 0 || targetIndex >= list.length) return;
            if (direction < 0) container.insertBefore(card, list[targetIndex]);
            else container.insertBefore(list[targetIndex], card);
            updateSortOrders();
            card.querySelector('.admin-drag-handle')?.focus();
        };
        const insertionPoint = (pointerY) => {
            return cards().filter((card) => card !== draggedCard).reduce((closest, card) => {
                const box = card.getBoundingClientRect();
                const offset = pointerY - box.top - box.height / 2;
                return offset < 0 && offset > closest.offset ? { offset, card } : closest;
            }, { offset: Number.NEGATIVE_INFINITY, card: null }).card;
        };

        container.querySelectorAll('.admin-drag-handle').forEach((handle) => {
            const card = handle.closest('[data-section-card]');
            handle.addEventListener('click', (event) => event.preventDefault());
            handle.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
                    event.preventDefault();
                    moveCard(card, event.key === 'ArrowUp' ? -1 : 1);
                }
            });
            handle.addEventListener('dragstart', (event) => {
                draggedCard = card;
                card.classList.add('is-dragging');
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', 'section');
            });
            handle.addEventListener('dragend', () => {
                card.classList.remove('is-dragging');
                cards().forEach((item) => item.classList.remove('is-drag-over'));
                draggedCard = null;
                updateSortOrders();
            });
        });

        container.addEventListener('dragover', (event) => {
            if (!draggedCard) return;
            event.preventDefault();
            event.dataTransfer.dropEffect = 'move';
            const before = insertionPoint(event.clientY);
            cards().forEach((card) => card.classList.remove('is-drag-over'));
            if (before) {
                before.classList.add('is-drag-over');
                container.insertBefore(draggedCard, before);
            } else {
                container.appendChild(draggedCard);
            }
        });

        container.addEventListener('drop', (event) => {
            if (!draggedCard) return;
            event.preventDefault();
            cards().forEach((card) => card.classList.remove('is-drag-over'));
            updateSortOrders();
        });
    });
})();
