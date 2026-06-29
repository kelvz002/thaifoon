(() => {
    const body = document.body;
    const header = document.querySelector('[data-site-header]');
    const toggle = document.querySelector('[data-menu-toggle]');
    const navigation = document.querySelector('[data-primary-nav]');
    const overlay = document.querySelector('[data-menu-overlay]');

    const setMenu = (open) => {
        if (!toggle || !navigation) return;
        toggle.setAttribute('aria-expanded', String(open));
        navigation.classList.toggle('is-open', open);
        body.classList.toggle('menu-open', open);
    };

    toggle?.addEventListener('click', () => {
        setMenu(toggle.getAttribute('aria-expanded') !== 'true');
    });
    overlay?.addEventListener('click', () => setMenu(false));
    navigation?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setMenu(false)));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setMenu(false);
    });
    window.addEventListener('resize', () => {
        if (window.innerWidth > 980) setMenu(false);
    });

    const updateHeader = () => header?.classList.toggle('is-scrolled', window.scrollY > 8);
    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });

    document.querySelectorAll('[data-current-year]').forEach((element) => {
        element.textContent = new Date().getFullYear();
    });

    const menuCatalogue = document.querySelector('[data-menu-catalogue]');
    if (menuCatalogue) {
        const tabs = [...menuCatalogue.querySelectorAll('[data-menu-category]')];
        const items = [...menuCatalogue.querySelectorAll('[data-menu-item]')];
        const search = menuCatalogue.querySelector('[data-menu-search]');
        const title = menuCatalogue.querySelector('[data-menu-title]');
        const currentIcon = menuCatalogue.querySelector('[data-menu-current-icon]');
        const empty = menuCatalogue.querySelector('[data-menu-empty]');
        let activeCategory = 'all';

        const normalize = (value) => value.toLocaleLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
        const filterMenu = () => {
            const query = normalize(search?.value || '');
            let visible = 0;

            items.forEach((item) => {
                const extraCategories = (item.dataset.extraCategories || '').split(',').map((value) => value.trim()).filter(Boolean);
                const matchesCategory = activeCategory === 'all' || item.dataset.category === activeCategory || extraCategories.includes(activeCategory);
                const matchesSearch = !query || normalize(item.dataset.search || '').includes(query);
                item.hidden = !(matchesCategory && matchesSearch);
                if (!item.hidden) visible += 1;
            });

            empty?.classList.toggle('is-visible', visible === 0);
        };

        tabs.forEach((tab) => tab.addEventListener('click', () => {
            activeCategory = tab.dataset.menuCategory || 'all';
            tabs.forEach((candidate) => {
                const selected = candidate === tab;
                candidate.classList.toggle('is-active', selected);
                candidate.setAttribute('aria-selected', String(selected));
            });
            if (title) title.textContent = tab.querySelector('strong')?.textContent?.trim() || title.textContent;
            if (currentIcon) {
                const tabIcon = tab.querySelector('[data-menu-tab-icon]');
                currentIcon.innerHTML = tabIcon?.innerHTML || currentIcon.innerHTML;
            }
            filterMenu();
        }));

        search?.addEventListener('input', filterMenu);
        filterMenu();
    }

    const noodleBuilder = document.querySelector('[data-noodle-builder]');
    if (noodleBuilder) {
        const steps = [...noodleBuilder.querySelectorAll('[data-builder-step]')];
        const optionButtons = [...noodleBuilder.querySelectorAll('[data-builder-option]')];
        const summary = noodleBuilder.querySelector('[data-bowl-summary]');
        const initialSummary = summary?.textContent || '';
        const selections = new Map();

        steps.forEach((step) => {
            const toggleButton = step.querySelector('[data-step-toggle]');
            toggleButton?.addEventListener('click', () => {
                const willOpen = !step.classList.contains('is-open');
                if (window.innerWidth <= 680 && willOpen) {
                    steps.forEach((candidate) => {
                        candidate.classList.remove('is-open');
                        candidate.querySelector('[data-step-toggle]')?.setAttribute('aria-expanded', 'false');
                    });
                }
                step.classList.toggle('is-open', willOpen);
                toggleButton.setAttribute('aria-expanded', String(willOpen));
            });
        });

        optionButtons.forEach((button) => {
            button.setAttribute('aria-pressed', 'false');
            button.addEventListener('click', () => {
                const type = button.dataset.optionType || '';
                optionButtons.filter((candidate) => candidate.dataset.optionType === type).forEach((candidate) => {
                    candidate.classList.remove('is-selected');
                    candidate.setAttribute('aria-pressed', 'false');
                });
                button.classList.add('is-selected');
                button.setAttribute('aria-pressed', 'true');
                selections.set(type, button.dataset.optionName || '');
                if (summary) summary.textContent = [...selections.values()].filter(Boolean).join('  •  ') || initialSummary;
            });
        });
    }

    const branchesPage = document.querySelector('[data-branches-page]');
    if (branchesPage) {
        const branchCards = [...branchesPage.querySelectorAll('[data-branch-card]')];
        const branchSearch = branchesPage.querySelector('[data-branch-search]');
        const areaSelect = branchesPage.querySelector('[data-branch-area]');
        const serviceTabs = [...branchesPage.querySelectorAll('[data-branch-service]')];
        const branchCount = branchesPage.querySelector('[data-branch-count]');
        const emptyState = branchesPage.querySelector('[data-branches-empty]');
        const branchGrid = branchesPage.querySelector('[data-branch-grid]');
        const branchMapFrame = branchesPage.querySelector('[data-branches-map-frame]');
        const branchMapStatus = branchesPage.querySelector('[data-branches-map-status]');
        const branchMapItems = [...branchesPage.querySelectorAll('[data-branch-map-item]')];
        let activeService = 'all';

        const normalizeBranchText = (value) => value.toLocaleLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
        const filterBranches = () => {
            const query = normalizeBranchText(branchSearch?.value || '');
            const area = normalizeBranchText(areaSelect?.value || 'all');
            let visible = 0;

            branchCards.forEach((card) => {
                const matchesSearch = !query || normalizeBranchText(card.dataset.search || '').includes(query);
                const matchesArea = area === 'all' || normalizeBranchText(card.dataset.area || '') === area;
                const matchesService = activeService === 'all' || card.dataset[activeService] === '1';
                card.hidden = !(matchesSearch && matchesArea && matchesService);
                if (!card.hidden) visible += 1;
            });

            if (branchCount) branchCount.textContent = String(visible);
            if (branchGrid) {
                branchGrid.style.setProperty('--branches-grid-columns', String(Math.max(1, Math.min(visible, 5))));
                branchGrid.style.setProperty('--branches-grid-tablet-columns', String(Math.max(1, Math.min(visible, 3))));
            }
            emptyState?.classList.toggle('is-visible', visible === 0);
        };

        serviceTabs.forEach((tab) => tab.addEventListener('click', () => {
            activeService = tab.dataset.branchService || 'all';
            serviceTabs.forEach((candidate) => {
                const selected = candidate === tab;
                candidate.classList.toggle('is-active', selected);
                candidate.setAttribute('aria-selected', String(selected));
            });
            filterBranches();
        }));
        branchSearch?.addEventListener('input', filterBranches);
        areaSelect?.addEventListener('change', filterBranches);
        filterBranches();

        const setBranchMap = (src, label = '') => {
            if (!branchMapFrame || !src) return;
            if (branchMapFrame.getAttribute('src') !== src) branchMapFrame.setAttribute('src', src);
            if (branchMapStatus && label) branchMapStatus.textContent = label;
        };

        branchMapItems.forEach((item) => {
            const activate = () => {
                branchMapItems.forEach((candidate) => candidate.classList.toggle('is-active', candidate === item));
                const label = item.dataset.mapLabel || '';
                setBranchMap(item.dataset.mapSrc || '', label ? `${branchesPage.dataset.mapBranchPrefix || 'Showing '}${label}${branchesPage.dataset.mapBranchSuffix || ' on Google Maps.'}` : '');
            };
            item.addEventListener('click', (event) => {
                if (event.target.closest('a')) return;
                activate();
            });
            item.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    activate();
                }
            });
        });

        if (branchMapItems[0]) {
            branchMapItems[0].classList.add('is-active');
        }
    }

    const cateringForm = document.querySelector('[data-catering-form]');
    if (cateringForm) {
        const message = cateringForm.querySelector('[data-catering-message]');
        const submitButton = cateringForm.querySelector('button[type="submit"]');
        const clearErrors = () => {
            cateringForm.querySelectorAll('[data-error-for]').forEach((element) => { element.textContent = ''; });
            cateringForm.querySelectorAll('[aria-invalid="true"]').forEach((element) => element.removeAttribute('aria-invalid'));
        };

        cateringForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearErrors();
            message?.classList.remove('is-success', 'is-error');
            if (!cateringForm.checkValidity()) {
                cateringForm.reportValidity();
                return;
            }

            if (submitButton) submitButton.disabled = true;
            try {
                const response = await fetch(cateringForm.action, {
                    method: 'POST', body: new FormData(cateringForm),
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const result = await response.json();
                if (message) {
                    message.textContent = result.message || (response.ok ? 'Thank you.' : 'Please try again.');
                    message.classList.add(result.success ? 'is-success' : 'is-error');
                }
                Object.entries(result.errors || {}).forEach(([field, error]) => {
                    const input = cateringForm.elements.namedItem(field);
                    const errorElement = cateringForm.querySelector(`[data-error-for="${field}"]`);
                    input?.setAttribute('aria-invalid', 'true');
                    if (errorElement) errorElement.textContent = String(error);
                });
                if (result.success) cateringForm.reset();
                else cateringForm.querySelector('[aria-invalid="true"]')?.focus();
            } catch (error) {
                if (message) {
                    message.textContent = 'We could not send your inquiry right now. Please try again.';
                    message.classList.add('is-error');
                }
            } finally {
                if (submitButton) submitButton.disabled = false;
            }
        });
    }

    const contactForm = document.querySelector('[data-contact-form]');
    if (contactForm) {
        const message = contactForm.querySelector('[data-contact-message]');
        const submitButton = contactForm.querySelector('button[type="submit"]');
        const clearErrors = () => {
            contactForm.querySelectorAll('[data-contact-error]').forEach((element) => { element.textContent = ''; });
            contactForm.querySelectorAll('[aria-invalid="true"]').forEach((element) => element.removeAttribute('aria-invalid'));
        };
        contactForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearErrors();
            message?.classList.remove('is-success', 'is-error');
            if (!contactForm.checkValidity()) { contactForm.reportValidity(); return; }
            if (submitButton) submitButton.disabled = true;
            try {
                const response = await fetch(contactForm.action, { method: 'POST', body: new FormData(contactForm), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const result = await response.json();
                if (message) {
                    message.textContent = result.message || (response.ok ? 'Thank you.' : 'Please try again.');
                    message.classList.add(result.success ? 'is-success' : 'is-error');
                }
                Object.entries(result.errors || {}).forEach(([field, error]) => {
                    const input = contactForm.elements.namedItem(field);
                    const errorElement = contactForm.querySelector(`[data-contact-error="${field}"]`);
                    input?.setAttribute('aria-invalid', 'true');
                    if (errorElement) errorElement.textContent = String(error);
                });
                if (result.success) contactForm.reset();
                else contactForm.querySelector('[aria-invalid="true"]')?.focus();
            } catch (error) {
                if (message) { message.textContent = 'We could not send your message right now. Please try again.'; message.classList.add('is-error'); }
            } finally {
                if (submitButton) submitButton.disabled = false;
            }
        });
    }

    document.querySelectorAll('[data-faq-toggle]').forEach((toggleButton) => {
        toggleButton.addEventListener('click', () => {
            const item = toggleButton.closest('article');
            const open = !item?.classList.contains('is-open');
            item?.classList.toggle('is-open', open);
            toggleButton.setAttribute('aria-expanded', String(open));
        });
    });

    const galleryPage = document.querySelector('[data-gallery-page]');
    if (galleryPage) {
        const filters = [...galleryPage.querySelectorAll('[data-gallery-filter]')];
        const galleryItems = [...galleryPage.querySelectorAll('[data-gallery-item]')];
        const galleryEmpty = galleryPage.querySelector('[data-gallery-empty]');
        filters.forEach((filter) => filter.addEventListener('click', () => {
            const category = filter.dataset.galleryFilter || 'all';
            let visible = 0;
            filters.forEach((candidate) => {
                const selected = candidate === filter;
                candidate.classList.toggle('is-active', selected);
                candidate.setAttribute('aria-pressed', String(selected));
            });
            galleryItems.forEach((item) => {
                item.hidden = category !== 'all' && item.dataset.category !== category;
                if (!item.hidden) visible += 1;
            });
            galleryEmpty?.classList.toggle('is-visible', visible === 0);
        }));
    }

    const galleryLightbox = document.querySelector('[data-gallery-lightbox]');
    if (galleryLightbox) {
        const lightboxImage = galleryLightbox.querySelector('img');
        const lightboxCaption = galleryLightbox.querySelector('p');
        document.querySelectorAll('[data-gallery-view]').forEach((viewButton) => viewButton.addEventListener('click', () => {
            if (lightboxImage) { lightboxImage.src = viewButton.dataset.image || ''; lightboxImage.alt = viewButton.dataset.caption || ''; }
            if (lightboxCaption) lightboxCaption.textContent = viewButton.dataset.caption || '';
            galleryLightbox.showModal();
        }));
        galleryLightbox.querySelector('[data-gallery-close]')?.addEventListener('click', () => galleryLightbox.close());
        galleryLightbox.addEventListener('click', (event) => { if (event.target === galleryLightbox) galleryLightbox.close(); });
    }
})();
