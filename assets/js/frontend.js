(function () {
    'use strict';

    if (typeof wpsdConfig === 'undefined') {
        return;
    }

    function formatPrice(price) {
        const amount = Number(price);
        if (price === '' || price === null || isNaN(amount)) {
            return '';
        }
        return amount.toLocaleString('fa-IR') + ' ' + wpsdConfig.i18n.currency;
    }

    async function parseJson(response) {
        try {
            return await response.json();
        } catch (e) {
            return null;
        }
    }

    function initApp(appEl) {
        const gridEl = appEl.querySelector('.wpsd-services-grid');
        const statusEl = appEl.querySelector('.wpsd-status');
        const filterBtns = Array.from(appEl.querySelectorAll('.wpsd-filter-btn'));

        const modalEl = appEl.querySelector('.wpsd-modal-backdrop');
        const modalCloseBtn = appEl.querySelector('.wpsd-modal-close');
        const formEl = appEl.querySelector('.wpsd-form');
        const serviceIdInput = formEl.elements['service_id'];
        const selectedServiceInput = formEl.elements['service_title'];
        const fullNameInput = formEl.elements['full_name'];
        const emailInput = formEl.elements['email'];
        const websiteHpInput = formEl.elements['wpsd_hp_check'];
        const feedbackEl = appEl.querySelector('.wpsd-form-feedback');
        const submitBtn = appEl.querySelector('.wpsd-submit-btn');

        let activeCategory = 'all';
        let servicesController = null;

        function setStatus(message, type) {
            statusEl.textContent = message || '';
            statusEl.className = 'wpsd-status';
            if (message && type) {
                statusEl.classList.add(type === 'error' ? 'is-error' : 'is-loading');
            }
        }

        function setFeedback(message, type) {
            feedbackEl.textContent = message || '';
            feedbackEl.className = 'wpsd-form-feedback';
            if (message && type) {
                feedbackEl.classList.add(type === 'success' ? 'is-success' : 'is-error');
            }
        }

        function renderServices(services) {
            gridEl.innerHTML = '';

            if (!Array.isArray(services) || services.length === 0) {
                setStatus(wpsdConfig.i18n.noServices, 'loading');
                return;
            }

            setStatus('', '');

            services.forEach(function (service) {
                const card = document.createElement('article');
                card.className = 'wpsd-card';

                const body = document.createElement('div');

                const badge = document.createElement('span');
                badge.className = 'wpsd-card-badge';
                badge.textContent = service.category || '';

                const title = document.createElement('h4');
                title.className = 'wpsd-card-title';
                title.textContent = service.title ? ' سرویس ' + service.title : '';

                const price = document.createElement('div');
                price.className = 'wpsd-card-price';
                price.textContent = formatPrice(service.price);

                body.appendChild(badge);
                body.appendChild(title);
                body.appendChild(price);

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'wpsd-card-btn';
                btn.textContent = wpsdConfig.i18n.requestButton;
                btn.addEventListener('click', function () {
                    openModal(service);
                });

                card.appendChild(body);
                card.appendChild(btn);
                gridEl.appendChild(card);
            });
        }

        async function loadServices(category) {
            activeCategory = category || 'all';

            if (servicesController) {
                servicesController.abort();
            }
            servicesController = new AbortController();
            const controller = servicesController;

            gridEl.innerHTML = '';
            setStatus(wpsdConfig.i18n.loadingServices, 'loading');

            const url = new URL(wpsdConfig.restUrl + '/services');
            if (activeCategory !== 'all') {
                url.searchParams.set('category', activeCategory);
            }

            try {
                const response = await fetch(url.toString(), {
                    method: 'GET',
                    headers: {
                        Accept: 'application/json',
                    },
                    signal: controller.signal,
                });

                const data = await parseJson(response);

                if (!response.ok || !data || !Array.isArray(data.services)) {
                    throw new Error(wpsdConfig.i18n.loadError);
                }

                renderServices(data.services);
            } catch (err) {
                if (err.name === 'AbortError') {
                    return;
                }
                setStatus(wpsdConfig.i18n.loadError, 'error');
            }
        }

        function openModal(service) {
            serviceIdInput.value = service.id || '';
            selectedServiceInput.value = service.title ? service.title + ' (' + formatPrice(service.price) + ')' : '';
            fullNameInput.value = '';
            emailInput.value = '';
            websiteHpInput.value = '';
            setFeedback('', '');
            submitBtn.disabled = false;
            modalEl.hidden = false;
            modalEl.setAttribute('aria-hidden', 'false');
            fullNameInput.focus();
        }

        function closeModal() {
            modalEl.hidden = true;
            modalEl.setAttribute('aria-hidden', 'true');
        }

        filterBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const cat = btn.getAttribute('data-category') || 'all';
                filterBtns.forEach(function (b) {
                    b.classList.toggle('is-active', b === btn);
                });
                loadServices(cat);
            });
        });

        modalCloseBtn.addEventListener('click', closeModal);

        modalEl.addEventListener('click', function (event) {
            if (event.target === modalEl) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modalEl.hidden) {
                closeModal();
            }
        });

        formEl.addEventListener('submit', async function (event) {
            event.preventDefault();
            setFeedback('', '');

            const payload = {
                full_name: fullNameInput.value.trim(),
                email: emailInput.value.trim(),
                service_id: serviceIdInput.value.trim(),
                wpsd_hp_check: websiteHpInput ? websiteHpInput.value.trim() : '',
            };

            submitBtn.disabled = true;
            const originalBtnText = submitBtn.textContent;
            submitBtn.textContent = wpsdConfig.i18n.submitting;

            try {
                // console.log(payload);
                const response = await fetch(wpsdConfig.restUrl + '/requests', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                    },
                    body: JSON.stringify(payload),
                });

                const data = await parseJson(response);

                if (!response.ok) {
                    const errMsg = (data && data.message) ? data.message : wpsdConfig.i18n.genericError;
                    throw new Error(errMsg);
                }

                setFeedback((data && data.message) || wpsdConfig.i18n.successMessage, 'success');
                fullNameInput.value = '';
                emailInput.value = '';
            } catch (err) {
                setFeedback(err instanceof TypeError ? wpsdConfig.i18n.genericError : (err.message || wpsdConfig.i18n.genericError), 'error');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = originalBtnText;
            }
        });

        loadServices('all');
    }

    document.querySelectorAll('.wpsd-app').forEach(initApp);
})();