
(() => {
    const config = window.publicFeedbackConfig || {};

    const qs = (selector, scope = document) => scope.querySelector(selector);
    const qsa = (selector, scope = document) => Array.from(scope.querySelectorAll(selector));

    const showNotice = (message) => {
        const notice = qs('#feedbackFormNotice');
        if (!notice) return;
        notice.textContent = message;
        notice.hidden = false;
    };

    const closeComboboxes = (except = null) => {
        qsa('[data-combobox]').forEach((box) => {
            if (box !== except) {
                box.classList.remove('is-open');
                const control = qs('.pf-combobox-control', box);
                if (control) control.setAttribute('aria-expanded', 'false');
            }
        });
    };

    const setupCombobox = (box, items, onSelect) => {
        const input = qs('[data-combobox-input]', box);
        const menu = qs('[data-combobox-menu]', box);
        const toggle = qs('[data-combobox-toggle]', box);

        let currentItems = Array.isArray(items) ? items : [];

        const render = () => {
            const query = input.value.trim().toLowerCase();

            const filtered = currentItems.filter((item) => {
                const text = [
                    item.title,
                    item.name,
                    item.organization,
                    item.participant_type,
                    item.venue,
                    item.hearing_date
                ].filter(Boolean).join(' ').toLowerCase();

                return !query || text.includes(query);
            });

            menu.innerHTML = '';

            if (!filtered.length) {
                const empty = document.createElement('div');
                empty.className = 'pf-combobox-empty';
                empty.textContent = query ? 'No matching results found.' : 'No records available.';
                menu.appendChild(empty);
                return;
            }

            filtered.forEach((item) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'pf-combobox-option';

                const primary = document.createElement('strong');
                primary.textContent = item.title || item.name || 'Unnamed';

                const secondary = document.createElement('small');
                const details = [
                    item.hearing_date,
                    item.start_time && item.end_time ? `${item.start_time}–${item.end_time}` : '',
                    item.venue,
                    item.organization,
                    item.participant_type
                ].filter(Boolean);
                secondary.textContent = details.join(' • ');

                button.append(primary, secondary);

                button.addEventListener('click', () => {
                    onSelect(item);
                    box.classList.remove('is-open');
                    const control = qs('.pf-combobox-control', box);
                    if (control) control.setAttribute('aria-expanded', 'false');
                });

                menu.appendChild(button);
            });
        };

        const open = () => {
            closeComboboxes(box);
            box.classList.add('is-open');
            const control = qs('.pf-combobox-control', box);
            if (control) control.setAttribute('aria-expanded', 'true');
            render();
        };

        input.addEventListener('focus', open);
        input.addEventListener('input', render);

        if (toggle) {
            toggle.addEventListener('click', () => {
                if (box.classList.contains('is-open')) {
                    box.classList.remove('is-open');
                    const control = qs('.pf-combobox-control', box);
                    if (control) control.setAttribute('aria-expanded', 'false');
                } else {
                    open();
                    input.focus();
                }
            });
        }

        render();

        return {
            setItems(nextItems) {
                currentItems = Array.isArray(nextItems) ? nextItems : [];
                input.value = '';
                render();
            },
            setDisabled(disabled, placeholder = 'Select a hearing first') {
                input.disabled = disabled;
                if (toggle) toggle.disabled = disabled;
                box.classList.toggle('pf-combobox-disabled', disabled);
                if (disabled) {
                    input.value = '';
                    input.placeholder = placeholder;
                    box.classList.remove('is-open');
                }
            }
        };
    };

    const setupAddForm = () => {
        const form = qs('#publicFeedbackForm');
        if (!form) return;

        const hearingBox = qs('[data-target="hearing_id"]', form);
        const providerBox = qs('[data-target="hearing_registration_id"]', form);

        const hearingHidden = qs('#hearing_id', form);
        const providerHidden = qs('#hearing_registration_id', form);

        const providerInput = qs('#providerSearch', form);
        const providerToggle = qs('[data-combobox-toggle]', providerBox);

        const providerCombo = setupCombobox(providerBox, [], (participant) => {
            providerHidden.value = participant.id;
            providerInput.value = participant.name || '';
        });

        setupCombobox(hearingBox, config.hearings || [], async (hearing) => {
            hearingHidden.value = hearing.id;

            const hearingInput = qs('#hearingSearch', hearingBox);
            hearingInput.value = hearing.title || '';

            providerHidden.value = '';
            providerInput.value = '';
            providerCombo.setDisabled(true, 'Loading participants...');

            try {
                const url = new URL(config.participantsUrl, window.location.origin);
                url.searchParams.set('hearing_id', hearing.id);

                const response = await fetch(url, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error(`Participant request failed with status ${response.status}.`);
                }

                const data = await response.json();
                providerCombo.setItems(
                    (data.participants || []).map((participant) => ({
                        id: participant.id,
                        name: participant.participant_name,
                        organization: participant.organization,
                        participant_type: participant.participant_type,
                        registration_status: participant.registration_status,
                    }))
                );
                providerCombo.setDisabled(false, 'Search participant...');
                providerInput.placeholder = 'Search participant...';

                if (providerToggle) providerToggle.disabled = false;
            } catch (error) {
                console.error('Unable to load hearing participants.', error);
                providerCombo.setItems([]);
                providerCombo.setDisabled(false, 'Unable to load participants');
                showNotice('The participant list could not be loaded. Please try selecting the hearing again.');
            }
        });

        const details = qs('#feedbackDetails', form);
        const counter = qs('#feedbackDetailsCounter', form);

        if (details && counter) {
            const updateCount = () => {
                counter.textContent = `${details.value.length} / 5000`;
            };
            details.addEventListener('input', updateCount);
            updateCount();
        }

        form.addEventListener('submit', (event) => {
            if (config.saveEnabled !== true) {
                event.preventDefault();
                showNotice('The interface is ready, but feedback saving will be connected after the data structure is finalized.');
            }
        });
    };

    qsa('[data-action-placeholder]').forEach((button) => {
        button.addEventListener('click', () => {
            const label = button.getAttribute('data-action-placeholder') || 'This operation';
            const existing = document.querySelector('.pf-action-toast');
            if (existing) existing.remove();

            const toast = document.createElement('div');
            toast.className = 'pf-action-toast';
            toast.innerHTML = `<i class="fa-solid fa-circle-info"></i><span>${label} behavior will be wired in the next step.</span>`;
            document.body.appendChild(toast);

            requestAnimationFrame(() => toast.classList.add('is-visible'));

            window.setTimeout(() => {
                toast.classList.remove('is-visible');
                window.setTimeout(() => toast.remove(), 220);
            }, 2600);
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-combobox]')) {
            closeComboboxes();
        }
    });

    const style = document.createElement('style');
    style.textContent = `
        .pf-action-toast {
            position: fixed;
            right: 24px;
            bottom: 24px;
            z-index: 80;
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 12px 15px;
            border-radius: 11px;
            color: #fff;
            background: #0A1F3D;
            box-shadow: 0 16px 34px rgba(10,31,61,.24);
            font: 600 12px/1.4 Inter, sans-serif;
            transform: translateY(12px);
            opacity: 0;
            transition: opacity .2s ease, transform .2s ease;
        }
        .pf-action-toast.is-visible {
            opacity: 1;
            transform: translateY(0);
        }
        .pf-action-toast i {
            color: #C9A227;
        }
    `;
    document.head.appendChild(style);

    setupAddForm();
})();

// View All Feedback: selection mode, filtering panel, escalation confirmation, and Issue ID copy.
(() => {
    const qs = (selector, scope = document) => scope.querySelector(selector);
    const qsa = (selector, scope = document) => Array.from(scope.querySelectorAll(selector));

    const filterToggle = qs('#feedbackFilterToggle');
    const filterPanel = qs('#feedbackFilterPanel');

    if (filterToggle && filterPanel) {
        filterToggle.addEventListener('click', () => {
            const open = filterPanel.classList.toggle('is-open');
            filterToggle.setAttribute('aria-expanded', String(open));
        });
    }

    const table = qs('#feedbackRegisterTable');
    const toggleSelection = qs('#toggleFeedbackSelection');
    const escalateButton = qs('#openEscalationConfirm');
    const selectionStatus = qs('#selectionModeStatus');
    const selectedCount = qs('#selectedFeedbackCount');
    const confirmModal = qs('#escalationConfirmModal');
    const confirmClose = qs('#closeEscalationConfirm');
    const confirmCancel = qs('#cancelEscalation');
    const confirmCount = qs('#escalationModalCount');
    const confirmMessage = qs('#escalationModalMessage');

    if (table && toggleSelection && escalateButton && selectionStatus && selectedCount) {
        let selectionMode = false;

        const checkboxes = () => qsa('.pf-feedback-checkbox', table);

        const getSelected = () => checkboxes().filter((checkbox) => checkbox.checked);

        const updateSelectionUi = () => {
            const selected = getSelected();
            const count = selected.length;

            selectedCount.textContent = `${count} selected`;
            selectionStatus.textContent = selectionMode ? 'Selection mode is ON' : 'Selection mode is OFF';
            selectionStatus.classList.toggle('is-active', selectionMode);
            table.classList.toggle('selection-mode', selectionMode);
            toggleSelection.classList.toggle('is-active', selectionMode);
            toggleSelection.querySelector('span').textContent = selectionMode ? 'Exit Selection' : 'Select Feedbacks';

            checkboxes().forEach((checkbox) => {
                checkbox.disabled = !selectionMode;
                if (!selectionMode) checkbox.checked = false;
            });

            escalateButton.disabled = !selectionMode || count === 0;
        };

        toggleSelection.addEventListener('click', () => {
            selectionMode = !selectionMode;
            updateSelectionUi();
        });

        table.addEventListener('change', (event) => {
            if (event.target.classList.contains('pf-feedback-checkbox')) {
                updateSelectionUi();
            }
        });

        const openModal = () => {
            const count = getSelected().length;
            if (!count || !selectionMode) return;

            confirmCount.textContent = `${count} feedback ${count === 1 ? 'record' : 'records'} selected`;
            confirmMessage.textContent = count === 1
                ? 'You are about to escalate the selected feedback and create a new Issue ID for future tracking.'
                : `You are about to combine ${count} selected feedback records under one new Issue ID. All selected feedback IDs will be linked to that issue for future issue tracking.`;

            confirmModal.hidden = false;
        };

        const closeModal = () => {
            confirmModal.hidden = true;
        };

        escalateButton.addEventListener('click', openModal);
        if (confirmClose) confirmClose.addEventListener('click', closeModal);
        if (confirmCancel) confirmCancel.addEventListener('click', closeModal);

        confirmModal?.addEventListener('click', (event) => {
            if (event.target === confirmModal) closeModal();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && confirmModal && !confirmModal.hidden) {
                closeModal();
            }
        });

        updateSelectionUi();
    }

    const copyButton = qs('#copyIssueReference');
    const copyTarget = copyButton ? qs(`#${copyButton.dataset.copyTarget}`) : null;

    if (copyButton && copyTarget) {
        copyButton.addEventListener('click', async () => {
            const value = copyTarget.textContent.trim();
            try {
                await navigator.clipboard.writeText(value);
                copyButton.innerHTML = '<i class="fa-solid fa-check"></i> Copied';
                window.setTimeout(() => {
                    copyButton.innerHTML = '<i class="fa-regular fa-copy"></i> Copy Issue ID';
                }, 1800);
            } catch (error) {
                console.error('Unable to copy Issue ID.', error);
            }
        });
    }
})();
