import './bootstrap';

const menuToggle = document.querySelector('.menu-toggle');
const primaryNav = document.querySelector('#primary-nav');

if (menuToggle && primaryNav) {
    menuToggle.addEventListener('click', () => {
        const isExpanded = menuToggle.getAttribute('aria-expanded') === 'true';
        menuToggle.setAttribute('aria-expanded', String(!isExpanded));
        menuToggle.setAttribute(
            'aria-label',
            isExpanded ? menuToggle.dataset.openMenuLabel : menuToggle.dataset.closeMenuLabel
        );
        primaryNav.classList.toggle('is-open', !isExpanded);
    });

    primaryNav.addEventListener('click', (event) => {
        if (event.target instanceof HTMLAnchorElement) {
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', menuToggle.dataset.openMenuLabel);
            primaryNav.classList.remove('is-open');
        }

    });
}

const adminMenuToggle = document.querySelector('[data-admin-menu-toggle]');
const adminSidebar = document.querySelector('#admin-sidebar');

if (adminMenuToggle && adminSidebar) {
    adminMenuToggle.addEventListener('click', () => {
        if (window.matchMedia('(max-width: 900px)').matches) {
            const isExpanded = adminMenuToggle.getAttribute('aria-expanded') === 'true';
            adminMenuToggle.setAttribute('aria-expanded', String(!isExpanded));
            adminSidebar.classList.toggle('is-open', !isExpanded);
        } else {
            document.body.classList.toggle('admin-sidebar-collapsed');
        }
    });

    adminSidebar.addEventListener('click', (event) => {
        if (event.target instanceof HTMLAnchorElement && window.matchMedia('(max-width: 900px)').matches) {
            adminMenuToggle.setAttribute('aria-expanded', 'false');
            adminSidebar.classList.remove('is-open');
        }
    });
}

document.querySelectorAll('.admin-content form:not([data-insights-chat-form]):not([data-admin-assistant-chat])').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (event.defaultPrevented) {
            return;
        }

        const submitter = event.submitter;
        if (submitter instanceof HTMLButtonElement && submitter.type === 'submit') {
            submitter.disabled = true;
            submitter.textContent = 'Saving…';
        }
        form.setAttribute('aria-busy', 'true');
    });
});

const aiChat = document.querySelector('[data-ai-chat]');

const adminInsights = document.querySelector('[data-admin-insights]');

if (adminInsights) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const copy = JSON.parse(adminInsights.querySelector('[data-insights-copy]').textContent);
    const node = (tag, className, text) => {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text) element.textContent = text;
        return element;
    };

    const postJson = async (url, body) => {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(body),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.message || response.statusText || copy.chatError);
        return data;
    };

    const renderInsightGroup = (target, title, items, suggestion = false) => {
        target.replaceChildren();
        if (!items.length) return;
        target.appendChild(node('h3', '', title));
        items.forEach((item) => {
            const card = node('article', suggestion ? 'admin-ai-insight-card is-suggestion' : 'admin-ai-insight-card');
            if (suggestion) card.appendChild(node('span', 'admin-ai-insight-tag', copy.recommendation));
            card.appendChild(node('p', '', item.text));
            target.appendChild(card);
        });
    };

    const insightsLoading = adminInsights.querySelector('[data-insights-loading]');
    const insightList = adminInsights.querySelector('[data-insight-list]');
    const recommendationList = adminInsights.querySelector('[data-recommendation-list]');
    const insightsError = adminInsights.querySelector('[data-insights-error]');
    fetch(adminInsights.dataset.insightsUrl, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    })
        .then(async (response) => {
            const data = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(data.message || response.statusText || copy.insightsError);
            return data;
        })
        .then((data) => {
            renderInsightGroup(insightList, copy.insightHeading, data.insights || []);
            renderInsightGroup(recommendationList, copy.recommendationHeading, data.recommendations || [], true);
            if (!(data.insights || []).length && !(data.recommendations || []).length) {
                insightList.appendChild(node('p', 'admin-empty-inline', copy.insightsEmpty));
            }
        })
        .catch((requestError) => {
            insightsError.textContent = requestError.message || copy.insightsError;
            insightsError.hidden = false;
        })
        .finally(() => {
            insightsLoading.hidden = true;
        });

    const chatForm = adminInsights.querySelector('[data-insights-chat-form]');
    const chatInput = chatForm.querySelector('[name="question"]');
    const chatMessages = adminInsights.querySelector('[data-chat-messages]');
    const chatExamples = adminInsights.querySelector('[data-chat-examples]');
    const chatError = adminInsights.querySelector('[data-chat-error]');
    const chatHistory = [];

    const appendChatMessage = (role, text) => {
        chatMessages.querySelector('.admin-chat-welcome')?.remove();
        const entry = node('article', `admin-chat-entry admin-chat-${role}`);
        const label = role === 'user' ? copy.administrator : copy.assistant;
        entry.append(node('strong', '', label), node('p', '', text));
        chatMessages.appendChild(entry);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    };

    copy.examples.forEach((example) => {
        const button = node('button', 'admin-chat-example', example);
        button.type = 'button';
        button.addEventListener('click', () => {
            chatInput.value = example;
            chatForm.requestSubmit();
        });
        chatExamples.appendChild(button);
    });

    chatForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!chatForm.reportValidity()) return;
        const question = chatInput.value.trim();
        const button = chatForm.querySelector('[data-chat-submit]');
        const loading = chatForm.querySelector('[data-chat-loading]');
        const history = chatHistory.slice(-6);
        chatError.hidden = true;
        appendChatMessage('user', question);
        chatInput.value = '';
        button.disabled = true;
        loading.hidden = false;
        chatForm.setAttribute('aria-busy', 'true');

        try {
            const answer = await postJson(adminInsights.dataset.chatUrl, {
                question,
                history,
                from: adminInsights.dataset.from,
                to: adminInsights.dataset.to,
            });
            appendChatMessage('assistant', answer.answer);
            chatHistory.push({ role: 'user', content: question }, { role: 'assistant', content: answer.answer });
        } catch (requestError) {
            chatError.textContent = requestError.message || copy.chatError;
            chatError.hidden = false;
        } finally {
            button.disabled = false;
            loading.hidden = true;
            chatForm.removeAttribute('aria-busy');
        }
    });
}

const adminAssistant = document.querySelector('[data-admin-assistant]');

if (adminAssistant) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const copy = JSON.parse(adminAssistant.querySelector('[data-assistant-copy]').textContent);
    const messages = adminAssistant.querySelector('[data-assistant-messages]');
    const form = adminAssistant.querySelector('[data-admin-assistant-chat]');
    const input = form.querySelector('[name="question"]');
    const submit = form.querySelector('[data-assistant-submit]');
    const loading = form.querySelector('[data-assistant-loading]');
    const error = adminAssistant.querySelector('[data-assistant-error]');
    const examples = adminAssistant.querySelector('[data-assistant-examples]');

    const node = (tag, className, text) => {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined && text !== null) element.textContent = String(text);
        return element;
    };

    const post = async (url, body) => {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(body),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.message || response.statusText);
        return data;
    };

    const appendMessage = (role, text) => {
        adminAssistant.querySelector('[data-assistant-welcome]')?.remove();
        const entry = node('article', `admin-assistant-entry admin-assistant-${role}`);
        entry.append(node('strong', '', role === 'user' ? copy.administrator : copy.assistant));
        entry.appendChild(node('p', '', text));
        messages.appendChild(entry);
        return entry;
    };

    const safeLink = (href) => {
        try {
            const url = new URL(href, window.location.origin);
            return url.origin === window.location.origin ? url.href : null;
        } catch {
            return null;
        }
    };

    const appendTable = (entry, table, resultsUrl) => {
        if (!table || !Array.isArray(table.columns) || !Array.isArray(table.rows)) return;
        const wrapper = node('div', 'admin-assistant-table-wrap');
        const element = node('table', 'admin-assistant-table');
        const head = node('thead');
        const headingRow = node('tr');
        table.columns.forEach((column) => headingRow.appendChild(node('th', '', column)));
        head.appendChild(headingRow);
        element.appendChild(head);
        const body = node('tbody');
        table.rows.forEach((row) => {
            const tr = node('tr');
            (row.cells || []).forEach((cell, index) => {
                const td = node('td', '', cell);
                if (index === 0 && Array.isArray(row.links)) {
                    row.links.forEach((link) => {
                        const href = safeLink(link.url);
                        if (!href) return;
                        const anchor = node('a', 'admin-assistant-row-link', link.label);
                        anchor.href = href;
                        td.appendChild(anchor);
                    });
                }
                tr.appendChild(td);
            });
            body.appendChild(tr);
        });
        element.appendChild(body);
        wrapper.appendChild(element);
        entry.appendChild(node('small', 'admin-assistant-result-count', copy.resultShown
            .replace(':shown', table.shown)
            .replace(':total', table.total)));
        entry.appendChild(wrapper);
        const href = safeLink(resultsUrl);
        if (href && table.total > table.shown) {
            const more = node('a', 'admin-assistant-more-link', copy.resultTotal.replace(':count', table.total));
            more.href = href;
            entry.appendChild(more);
        }
        if (table.rows.length === 0) entry.appendChild(node('p', 'admin-empty-inline', copy.noResults));
    };

    const showResponse = (data) => {
        const entry = appendMessage('assistant', data.answer || '');
        appendTable(entry, data.table, data.results_url);
        if (data.confirmation) {
            const card = node('section', 'admin-assistant-confirmation');
            card.appendChild(node('strong', '', data.confirmation.summary));
            card.appendChild(node('p', '', copy.confirmBeforeAction || ''));
            const actions = node('div', 'admin-assistant-confirmation-actions');
            const confirm = node('button', 'admin-button', copy.confirm);
            confirm.type = 'button';
            const cancel = node('button', 'admin-button admin-button-outline', copy.cancel);
            cancel.type = 'button';
            confirm.addEventListener('click', async () => {
                confirm.disabled = true;
                cancel.disabled = true;
                loading.hidden = false;
                loading.textContent = copy.confirming;
                try {
                    const result = await post(adminAssistant.dataset.confirmUrl, { token: data.confirmation.token });
                    card.remove();
                    appendMessage('assistant', result.message);
                } catch (requestError) {
                    error.textContent = requestError.message;
                    error.hidden = false;
                    confirm.disabled = false;
                    cancel.disabled = false;
                } finally {
                    loading.hidden = true;
                    loading.textContent = copy.loading;
                }
            });
            cancel.addEventListener('click', async () => {
                cancel.disabled = true;
                try {
                    await post(adminAssistant.dataset.discardUrl, { token: data.confirmation.token });
                    card.remove();
                } catch (requestError) {
                    error.textContent = requestError.message;
                    error.hidden = false;
                    cancel.disabled = false;
                }
            });
            actions.append(confirm, cancel);
            card.appendChild(actions);
            entry.appendChild(card);
        }
        messages.scrollTop = messages.scrollHeight;
    };

    copy.examples.forEach((example) => {
        const button = node('button', 'admin-chat-example', example);
        button.type = 'button';
        button.addEventListener('click', () => {
            input.value = example;
            form.requestSubmit();
        });
        examples.appendChild(button);
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!form.reportValidity()) return;
        const question = input.value.trim();
        if (!question) return;
        error.hidden = true;
        appendMessage('user', question);
        input.value = '';
        submit.disabled = true;
        loading.hidden = false;
        form.setAttribute('aria-busy', 'true');
        try {
            showResponse(await post(adminAssistant.dataset.askUrl, { question }));
        } catch (requestError) {
            error.textContent = requestError.message;
            error.hidden = false;
        } finally {
            submit.disabled = false;
            loading.hidden = true;
            form.removeAttribute('aria-busy');
            messages.scrollTop = messages.scrollHeight;
        }
    });

    adminAssistant.querySelector('[data-assistant-clear]').addEventListener('click', async (event) => {
        const button = event.currentTarget;
        button.disabled = true;
        error.hidden = true;
        try {
            await post(adminAssistant.dataset.discardUrl, { all: true });
            messages.replaceChildren(node('p', 'admin-chat-welcome', copy.welcome));
            error.hidden = true;
        } catch (requestError) {
            error.textContent = requestError.message;
            error.hidden = false;
        } finally {
            button.disabled = false;
        }
    });
}

const profileAssistant = document.querySelector('[data-profile-assistant]');

if (profileAssistant) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const reviewPanel = profileAssistant.querySelector('[data-profile-assistant-panel="review"]');
    const writingPanel = profileAssistant.querySelector('[data-profile-assistant-panel="writing"]');
    const reviewConsent = reviewPanel.querySelector('[data-profile-consent]');
    const writingConsent = writingPanel?.querySelector('[data-profile-consent]');
    const analyzeForm = profileAssistant.querySelector('[data-profile-analyze-form]');
    const writeForm = profileAssistant.querySelector('[data-profile-write-form]');
    const copy = JSON.parse(profileAssistant.querySelector('[data-profile-copy]').textContent);
    const fieldsElement = profileAssistant.querySelector('[data-profile-fields]');
    const originalFields = fieldsElement ? JSON.parse(fieldsElement.textContent) : {};
    const reviewCards = [];
    const writingCards = [];

    const node = (tag, className, text) => {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text) element.textContent = text;
        return element;
    };

    const request = async (url, body, method = 'POST') => {
        const response = await fetch(url, {
            method,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(body),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.message || response.statusText);
        return data;
    };

    const showError = (panel, message) => {
        const error = panel.querySelector('[data-profile-error]');
        error.textContent = message;
        error.hidden = false;
    };

    const addSuggestion = (panel, cards, resultsSelector, listSelector, field, improved, reason) => {
        const list = panel.querySelector(listSelector);
        const results = panel.querySelector(resultsSelector);
        cards.filter((item) => item.field === field).forEach((item) => {
            item.element.remove();
            cards.splice(cards.indexOf(item), 1);
        });

        const card = node('article', 'profile-suggestion');
        card.appendChild(node('h4', '', copy.fieldNames[field]));
        if (reason) card.appendChild(node('p', 'profile-suggestion-reason', `${copy.reason}: ${reason}`));
        const comparison = node('div', 'profile-comparison');
        const before = node('div', 'profile-comparison-column');
        before.append(node('strong', '', copy.original), node('p', '', originalFields[field] || '—'));
        const after = node('div', 'profile-comparison-column');
        after.appendChild(node('strong', '', copy.improved));
        const editor = document.createElement('textarea');
        editor.className = 'form-control';
        editor.rows = Math.max(3, Math.min(7, improved.split('\n').length + 2));
        editor.value = improved;
        editor.setAttribute('aria-label', `${copy.improved}: ${copy.fieldNames[field]}`);
        after.appendChild(editor);
        comparison.append(before, after);

        const actions = node('div', 'profile-suggestion-actions');
        const acceptLabel = node('label', 'profile-suggestion-accept');
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.addEventListener('change', () => card.classList.toggle('is-approved', checkbox.checked));
        acceptLabel.append(checkbox, document.createTextNode(copy.accept));
        const reject = node('button', 'text-link', copy.reject);
        reject.type = 'button';
        const entry = { field, element: card, editor, checkbox };
        reject.addEventListener('click', () => {
            card.remove();
            cards.splice(cards.indexOf(entry), 1);
        });
        actions.append(acceptLabel, reject);
        card.append(comparison, actions);
        list.appendChild(card);
        cards.push(entry);
        results.hidden = false;
    };

    if (analyzeForm) {
        analyzeForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!reviewConsent.checked) {
                showError(reviewPanel, copy.consentRequired);
                reviewConsent.focus();
                return;
            }
            const button = analyzeForm.querySelector('[data-profile-analyze]');
            const loading = analyzeForm.querySelector('[data-profile-analyzing]');
            const missingList = reviewPanel.querySelector('[data-profile-missing]');
            const suggestionList = reviewPanel.querySelector('[data-profile-suggestions]');
            const analysis = reviewPanel.querySelector('[data-profile-analysis]');
            const error = reviewPanel.querySelector('[data-profile-error]');
            error.hidden = true;
            button.disabled = true;
            loading.hidden = false;
            analyzeForm.setAttribute('aria-busy', 'true');
            try {
                const result = await request(profileAssistant.dataset.analyzeUrl, { consent: '1' });
                missingList.replaceChildren();
                suggestionList.replaceChildren();
                reviewCards.splice(0, reviewCards.length);
                (result.missing_information || []).forEach((item) => missingList.appendChild(node('li', '', item)));
                if (!result.missing_information?.length) missingList.appendChild(node('li', '', copy.noMissing));
                (result.suggestions || []).forEach((item) => addSuggestion(
                    reviewPanel,
                    reviewCards,
                    '[data-profile-analysis]',
                    '[data-profile-suggestions]',
                    item.field,
                    item.text,
                    item.reason,
                ));
                if (!result.suggestions?.length) {
                    suggestionList.appendChild(node('p', '', copy.empty));
                    analysis.hidden = false;
                }
            } catch (requestError) {
                showError(reviewPanel, requestError.message);
            } finally {
                button.disabled = false;
                loading.hidden = true;
                analyzeForm.removeAttribute('aria-busy');
            }
        });
    }

    if (writeForm) {
        const fieldSelect = writeForm.querySelector('[data-profile-field]');
        const draft = writeForm.querySelector('[data-profile-draft]');
        const error = writingPanel.querySelector('[data-profile-error]');
        fieldSelect.addEventListener('change', () => {
            draft.value = originalFields[fieldSelect.value] || '';
        });
        writeForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!writingConsent.checked) {
                showError(writingPanel, copy.consentRequired);
                writingConsent.focus();
                return;
            }
            const button = writeForm.querySelector('[data-profile-write]');
            const loading = writeForm.querySelector('[data-profile-writing]');
            error.hidden = true;
            button.disabled = true;
            loading.hidden = false;
            writeForm.setAttribute('aria-busy', 'true');
            try {
                const result = await request(profileAssistant.dataset.writeUrl, {
                    consent: '1',
                    field: fieldSelect.value,
                    style: writeForm.querySelector('[name="style"]').value,
                    draft: draft.value,
                });
                addSuggestion(
                    writingPanel,
                    writingCards,
                    '[data-profile-write-results]',
                    '[data-profile-write-suggestions]',
                    result.field,
                    result.text,
                    '',
                );
            } catch (requestError) {
                showError(writingPanel, requestError.message);
            } finally {
                button.disabled = false;
                loading.hidden = true;
                writeForm.removeAttribute('aria-busy');
            }
        });
    }

    const saveApprovedSuggestions = async (panel, cards) => {
        const saveButton = panel.querySelector('[data-profile-save]');
        const error = panel.querySelector('[data-profile-error]');
        const changes = {};
        cards.filter((item) => item.checkbox.checked).forEach((item) => {
            changes[item.field] = item.editor.value;
        });
        if (!Object.keys(changes).length) {
            showError(panel, copy.nothingApproved);
            return;
        }
        const loading = panel.querySelector('[data-profile-saving]');
        error.hidden = true;
        saveButton.disabled = true;
        loading.hidden = false;
        try {
            await request(profileAssistant.dataset.saveUrl, { changes }, 'PATCH');
            window.location.reload();
        } catch (requestError) {
            showError(panel, requestError.message);
            saveButton.disabled = false;
            loading.hidden = true;
        }
    };

    profileAssistant.querySelectorAll('[data-profile-save]').forEach((saveButton) => {
        const panel = saveButton.closest('[data-profile-assistant-panel]');
        const cards = panel.dataset.profileAssistantPanel === 'review' ? reviewCards : writingCards;
        saveButton.addEventListener('click', () => saveApprovedSuggestions(panel, cards));
    });
}

const documentAnalyzer = document.querySelector('[data-document-analyzer]');

if (documentAnalyzer) {
    const fileInput = documentAnalyzer.querySelector('[data-document-file]');
    const dropZone = documentAnalyzer.querySelector('.document-drop-zone');
    const preview = documentAnalyzer.querySelector('[data-document-preview]');
    const previewName = documentAnalyzer.querySelector('[data-document-name]');
    const pdfPreview = documentAnalyzer.querySelector('[data-document-pdf-preview]');
    const textPreview = documentAnalyzer.querySelector('[data-document-text-preview]');
    const previewError = documentAnalyzer.querySelector('[data-document-preview-error]');
    const submitButton = documentAnalyzer.querySelector('[data-document-submit]');
    const loading = documentAnalyzer.querySelector('[data-document-loading]');
    let previewUrl = null;

    const clearPreview = () => {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }
        pdfPreview.hidden = true;
        pdfPreview.removeAttribute('src');
        textPreview.hidden = true;
        textPreview.textContent = '';
        previewError.hidden = true;
    };

    const showPreview = async (file) => {
        clearPreview();
        if (!file) {
            preview.hidden = true;
            return;
        }
        preview.hidden = false;
        previewName.textContent = `${file.name} · ${(file.size / (1024 * 1024)).toFixed(2)} MB`;
        if (file.size > 10 * 1024 * 1024) {
            previewError.hidden = false;
            return;
        }
        const extension = file.name.split('.').pop().toLowerCase();

        if (extension === 'pdf') {
            previewUrl = URL.createObjectURL(file);
            pdfPreview.src = previewUrl;
            pdfPreview.hidden = false;
            return;
        }

        if (extension === 'docx') {
            try {
                const mammoth = await import('mammoth');
                const result = await mammoth.extractRawText({ arrayBuffer: await file.arrayBuffer() });
                textPreview.textContent = result.value.trim().slice(0, 5000);
                textPreview.hidden = false;
                if (!textPreview.textContent) previewError.hidden = false;
            } catch (error) {
                previewError.hidden = false;
            }
            return;
        }

        previewError.hidden = false;
    };

    fileInput.addEventListener('change', () => showPreview(fileInput.files[0]));
    ['dragenter', 'dragover'].forEach((eventName) => {
        dropZone.addEventListener(eventName, (event) => {
            event.preventDefault();
            dropZone.classList.add('is-dragging');
        });
    });
    ['dragleave', 'drop'].forEach((eventName) => {
        dropZone.addEventListener(eventName, (event) => {
            event.preventDefault();
            dropZone.classList.remove('is-dragging');
        });
    });
    dropZone.addEventListener('drop', (event) => {
        const droppedFile = event.dataTransfer.files[0];
        if (!droppedFile) return;
        const transfer = new DataTransfer();
        transfer.items.add(droppedFile);
        fileInput.files = transfer.files;
        showPreview(droppedFile);
    });
    documentAnalyzer.addEventListener('submit', () => {
        if (!documentAnalyzer.reportValidity()) return;
        submitButton.disabled = true;
        loading.hidden = false;
        documentAnalyzer.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('beforeunload', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
    });
}

document.querySelector('[data-report-translation]')?.addEventListener('submit', (event) => {
    const form = event.currentTarget;
    const button = form.querySelector('button[type="submit"]');
    const loading = form.querySelector('[data-report-translation-loading]');

    if (button) button.disabled = true;
    if (loading) loading.hidden = false;
    form.setAttribute('aria-busy', 'true');
});

document.querySelector('[data-document-download]')?.addEventListener('click', () => {
    const report = document.querySelector('#document-report');
    if (!report) return;

    const printableReport = report.cloneNode(true);
    printableReport.querySelectorAll('.no-print').forEach((element) => element.remove());
    const filename = report.querySelector('h2')?.textContent
        .trim()
        .replace(/[<>:"/\\|?*\u0000-\u001F]/g, '-')
        .replace(/\s+/g, '-')
        .slice(0, 100) || 'legal-document-analysis';
    const download = document.createElement('a');
    const url = URL.createObjectURL(new Blob([printableReport.innerText.trim()], { type: 'text/plain;charset=utf-8' }));

    download.href = url;
    download.download = `${filename}-analysis.txt`;
    download.click();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
});

const caseAssistant = document.querySelector('[data-case-assistant]');

if (caseAssistant) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const summaryForm = caseAssistant.querySelector('[data-case-summary-form]');
    const summaryOutput = caseAssistant.querySelector('[data-case-summary-output]');
    const summarySaveForm = caseAssistant.querySelector('[data-case-summary-save-form]');
    const summaryError = caseAssistant.querySelector('[data-summary-error]');
    const suggestionSection = caseAssistant.querySelector('[data-case-suggestions]');
    const suggestionList = caseAssistant.querySelector('[data-case-suggestion-list]');
    const noSuggestions = caseAssistant.querySelector('[data-case-no-suggestions]');
    const tasksForm = caseAssistant.querySelector('[data-case-tasks-form]');
    const tasksError = caseAssistant.querySelector('[data-tasks-error]');
    const chatForm = caseAssistant.querySelector('[data-case-chat-form]');
    const chatInput = caseAssistant.querySelector('[data-case-chat-input]');
    const chatMessages = caseAssistant.querySelector('[data-case-chat-messages]');
    const chatError = caseAssistant.querySelector('[data-chat-error]');
    const history = [];
    const copy = JSON.parse(caseAssistant.querySelector('[data-case-assistant-copy]').textContent);

    const node = (tag, className, text) => {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text) element.textContent = text;
        return element;
    };

    const addDetail = (parent, text) => {
        if (text) parent.appendChild(node('small', '', `${copy.reference}: ${text}`));
    };

    const renderList = (parent, title, items, fields) => {
        const section = node('section', '');
        section.appendChild(node('h3', '', title));
        if (!Array.isArray(items) || items.length === 0) {
            section.appendChild(node('p', 'case-empty-output', title === copy.important_documents ? copy.noDocuments : copy.notIdentified));
        } else {
            items.forEach((item) => {
                const article = node('article', '');
                fields.forEach((field, index) => {
                    if (item[field.key]) article.appendChild(node(index === 0 ? 'strong' : 'p', '', item[field.key]));
                });
                if (item.deadline_state && copy.deadlineStates[item.deadline_state]) {
                    article.appendChild(node(
                        'span',
                        `case-deadline-badge case-deadline-${item.deadline_state}`,
                        copy.deadlineStates[item.deadline_state]
                    ));
                }
                addDetail(article, item.reference);
                section.appendChild(article);
            });
        }
        parent.appendChild(section);
    };

    const renderSummary = (summary) => {
        summaryOutput.replaceChildren();
        const intro = node('div', 'case-summary-block');
        intro.append(
            node('h3', '', copy.summaryLabel),
            node('p', '', summary.case_summary || copy.notIdentified)
        );
        summaryOutput.appendChild(intro);

        const issue = node('div', 'case-summary-block');
        issue.append(node('h3', '', copy.mainIssue), node('p', '', summary.main_issue || copy.notIdentified));
        summaryOutput.appendChild(issue);

        const columns = node('div', 'case-summary-columns');
        renderList(columns, copy.parties, summary.parties, [{ key: 'party' }, { key: 'role' }]);
        renderList(columns, copy.importantDates, summary.important_dates, [{ key: 'date' }, { key: 'significance' }]);
        renderList(columns, copy.potentialIssues, summary.potential_issues, [{ key: 'issue' }, { key: 'why_review' }]);
        renderList(columns, copy.missingInformation, summary.missing_information, [{ key: 'item' }, { key: 'why' }]);
        renderList(columns, copy.importantDocuments, summary.important_documents, [{ key: 'document' }, { key: 'status' }]);
        renderList(columns, copy.suggestedNextSteps, summary.suggested_next_steps, [{ key: 'step' }, { key: 'reason' }]);
        summaryOutput.appendChild(columns);

        const timeline = node('section', 'case-ai-timeline');
        timeline.appendChild(node('h3', '', copy.aiTimeline));
        if (Array.isArray(summary.timeline) && summary.timeline.length) {
            summary.timeline.forEach((item) => {
                const event = node('article', '');
                const content = node('div', '');
                event.append(node('time', '', item.date || ''), content);
                content.appendChild(node('strong', '', item.event || ''));
                addDetail(content, item.reference);
                timeline.appendChild(event);
            });
        } else {
            timeline.appendChild(node('p', 'case-empty-output', copy.notIdentified));
        }
        summaryOutput.appendChild(timeline);

        const specializations = node('section', 'case-specializations');
        specializations.appendChild(node('h3', '', copy.specializations));
        if (Array.isArray(summary.possible_specializations) && summary.possible_specializations.length) {
            summary.possible_specializations.forEach((name) => {
                specializations.appendChild(node('span', '', copy.specialtyLabels[name] || name));
            });
        } else {
            specializations.appendChild(node('p', 'case-empty-output', copy.notIdentified));
        }
        summaryOutput.appendChild(specializations);
        summaryOutput.appendChild(node(
            'p',
            'case-source-note',
            `${copy.confidenceLabel}: ${copy.confidence[summary.confidence] || copy.confidence.low} · ${copy.summaryDisclaimer}`
        ));
    };

    const request = async (url, body) => {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                ...(typeof body === 'string' ? { 'Content-Type': 'application/json' } : {}),
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body,
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.message || caseAssistant.dataset.aiError);
        return data;
    };

    summaryForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!summaryForm.reportValidity()) return;
        const button = summaryForm.querySelector('[data-summary-submit]');
        const loading = summaryForm.querySelector('[data-summary-loading]');
        summaryError.hidden = true;
        button.disabled = true;
        loading.hidden = false;
        summaryForm.setAttribute('aria-busy', 'true');

        try {
            const result = await request(caseAssistant.dataset.summaryUrl, new FormData(summaryForm));
            renderSummary(result.summary);
            renderTaskSuggestions(result.summary.suggested_tasks || []);
            summarySaveForm.hidden = false;
        } catch (error) {
            summaryError.textContent = error.message || caseAssistant.dataset.aiError;
            summaryError.hidden = false;
        } finally {
            button.disabled = false;
            loading.hidden = true;
            summaryForm.removeAttribute('aria-busy');
        }
    });

    summarySaveForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = summarySaveForm.querySelector('[data-summary-save-button]');
        button.disabled = true;
        summaryError.hidden = true;
        try {
            await request(caseAssistant.dataset.summarySaveUrl, new FormData(summarySaveForm));
            window.location.reload();
        } catch (error) {
            summaryError.textContent = error.message || caseAssistant.dataset.aiError;
            summaryError.hidden = false;
            button.disabled = false;
        }
    });

    const renderTaskSuggestions = (tasks) => {
        suggestionList.replaceChildren();
        if (!Array.isArray(tasks) || tasks.length === 0) {
            suggestionSection.hidden = true;
            noSuggestions.hidden = false;
            return;
        }
        tasks.forEach((task) => {
            const label = node('label', 'case-task-suggestion');
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = 'task_ids[]';
            checkbox.value = task.id;
            const details = node('span', '');
            details.appendChild(node('strong', '', task.title || ''));
            if (task.reason) details.appendChild(node('small', '', task.reason));
            if (task.due_date) details.appendChild(node('small', '', `${copy.suggestedDueDate}: ${task.due_date}`));
            addDetail(details, task.reference);
            label.append(checkbox, details);
            suggestionList.appendChild(label);
        });
        suggestionSection.hidden = false;
        noSuggestions.hidden = true;
    };

    tasksForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!tasksForm.querySelector('input[name="task_ids[]"]:checked')) {
            tasksError.textContent = caseAssistant.dataset.selectTask;
            tasksError.hidden = false;
            return;
        }
        const button = tasksForm.querySelector('[data-tasks-submit]');
        button.disabled = true;
        tasksError.hidden = true;
        try {
            await request(caseAssistant.dataset.tasksUrl, new FormData(tasksForm));
            window.location.reload();
        } catch (error) {
            tasksError.textContent = error.message || caseAssistant.dataset.aiError;
            tasksError.hidden = false;
            button.disabled = false;
        }
    });

    const appendChatMessage = (role, text) => {
        const message = node('article', `case-chat-entry case-chat-${role}`);
        const label = role === 'user' ? caseAssistant.dataset.lawyerLabel : caseAssistant.dataset.assistantLabel;
        message.append(node('strong', '', label), node('p', '', text));
        chatMessages.appendChild(message);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    };

    const sendChatMessage = async (message) => {
        const question = message.trim();
        if (!question || !chatForm.reportValidity()) return;
        const priorHistory = history.slice(-8);
        const button = chatForm.querySelector('[data-chat-submit]');
        const loading = chatForm.querySelector('[data-chat-loading]');
        chatError.hidden = true;
        appendChatMessage('user', question);
        chatInput.value = '';
        button.disabled = true;
        loading.hidden = false;
        chatForm.setAttribute('aria-busy', 'true');

        try {
            const body = JSON.stringify({
                consent: '1',
                message: question,
                history: priorHistory,
            });
            const result = await request(caseAssistant.dataset.chatUrl, body);
            appendChatMessage('assistant', result.reply);
            history.push({ role: 'user', content: question }, { role: 'assistant', content: result.reply });
            if (history.length > 8) history.splice(0, history.length - 8);
        } catch (error) {
            chatError.textContent = error.message || caseAssistant.dataset.aiError;
            chatError.hidden = false;
        } finally {
            button.disabled = false;
            loading.hidden = true;
            chatForm.removeAttribute('aria-busy');
            chatInput.focus();
        }
    };

    chatForm.addEventListener('submit', (event) => {
        event.preventDefault();
        sendChatMessage(chatInput.value);
    });
    caseAssistant.querySelectorAll('[data-case-prompt]').forEach((prompt) => {
        prompt.addEventListener('click', () => {
            chatInput.value = prompt.dataset.casePrompt;
            chatInput.focus();
        });
    });
}

    if (aiChat) {
        const launcher = aiChat.querySelector('[data-ai-chat-launcher]');
        const panel = aiChat.querySelector('[data-ai-chat-panel]');
        const closeButton = aiChat.querySelector('[data-ai-chat-close]');
        const resetButton = aiChat.querySelector('[data-ai-chat-reset]');
        const form = aiChat.querySelector('[data-ai-chat-form]');
        const input = aiChat.querySelector('[data-ai-chat-input]');
        const messages = aiChat.querySelector('[data-ai-chat-messages]');
        const suggestions = aiChat.querySelector('[data-ai-chat-suggestions]');
        const sendButton = aiChat.querySelector('[data-ai-chat-send]');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        const chatConfig = JSON.parse(aiChat.querySelector('[data-ai-chat-config]').textContent);
        const chatText = chatConfig.text;
        const specialtyLabels = chatConfig.specialties;

        const openChat = () => {
            panel.setAttribute('aria-hidden', 'false');
            launcher.setAttribute('aria-expanded', 'true');
            aiChat.classList.add('is-open');
            setTimeout(() => input.focus(), 120);
        };

        const closeChat = () => {
            panel.setAttribute('aria-hidden', 'true');
            launcher.setAttribute('aria-expanded', 'false');
            aiChat.classList.remove('is-open');
        };

        const scrollToLatest = () => {
            messages.scrollTop = messages.scrollHeight;
        };

        const addMessage = (text, role = 'ai') => {
            const wrapper = document.createElement('div');
            wrapper.className = `ai-chat-message ${role}`;
            const bubble = document.createElement('div');
            bubble.className = 'ai-chat-bubble';
            bubble.textContent = text;
            wrapper.appendChild(bubble);
            messages.appendChild(wrapper);
            scrollToLatest();
            return wrapper;
        };

        const addTyping = () => {
            const wrapper = document.createElement('div');
            wrapper.className = 'ai-chat-message ai';
            wrapper.dataset.aiTyping = 'true';
            const bubble = document.createElement('div');
            bubble.className = 'ai-chat-bubble ai-chat-typing';
            bubble.setAttribute('aria-label', chatText.typing);
            bubble.innerHTML = '<i></i><i></i><i></i>';
            wrapper.appendChild(bubble);
            messages.appendChild(wrapper);
            scrollToLatest();
        };

        const removeTyping = () => {
            aiChat.querySelector('[data-ai-typing]')?.remove();
        };

        const specialtyLabel = (name) => specialtyLabels[name] || name;

        const addRecommendation = (classification) => {
            if (!classification.primary_specialization || classification.follow_up_needed) {
                return;
            }

            const card = document.createElement('section');
            card.className = 'ai-chat-recommendation';

            const heading = document.createElement('p');
            heading.className = 'ai-chat-recommendation-label';
            heading.textContent = chatText.recommended;
            card.appendChild(heading);

            const title = document.createElement('h3');
            title.textContent = specialtyLabel(classification.primary_specialization);
            card.appendChild(title);

            const confidence = document.createElement('span');
            confidence.className = `ai-chat-confidence confidence-${classification.confidence}`;
            confidence.textContent = `${chatText.confidence}: ${classification.confidence}`;
            card.appendChild(confidence);

            if (classification.summary) {
                const summary = document.createElement('p');
                summary.innerHTML = `<strong>${chatText.summary}</strong> `;
                summary.appendChild(document.createTextNode(classification.summary));
                card.appendChild(summary);
            }
            if (classification.reason) {
                const reason = document.createElement('p');
                reason.innerHTML = `<strong>${chatText.reason}</strong> `;
                reason.appendChild(document.createTextNode(classification.reason));
                card.appendChild(reason);
            }

            if (classification.secondary_specializations?.length) {
                const secondary = document.createElement('p');
                secondary.className = 'ai-chat-secondary';
                secondary.textContent = `${chatText.other}: ${classification.secondary_specializations.map(specialtyLabel).join(', ')}`;
                card.appendChild(secondary);
            }

            if (classification.urgent_assistance) {
                const urgent = document.createElement('p');
                urgent.className = 'ai-chat-urgent';
                urgent.textContent = chatText.urgent;
                card.appendChild(urgent);
            }

            const wrapper = document.createElement('div');
            wrapper.className = 'ai-chat-message ai';
            wrapper.appendChild(card);

            if (classification.lawyers?.length) {
                const lawyersHeading = document.createElement('h4');
                lawyersHeading.className = 'ai-chat-lawyers-heading';
                lawyersHeading.textContent = chatText.lawyers;
                card.appendChild(lawyersHeading);

                const lawyers = document.createElement('div');
                lawyers.className = 'ai-chat-lawyers';
                classification.lawyers.forEach((lawyer) => {
                    const lawyerCard = document.createElement('article');
                    lawyerCard.className = 'ai-chat-lawyer';

                    const image = document.createElement('img');
                    image.src = lawyer.photo_url || 'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=240&q=80';
                    image.alt = lawyer.name;
                    image.loading = 'lazy';

                    const details = document.createElement('div');
                    const name = document.createElement('strong');
                    name.textContent = lawyer.name;
                    const meta = document.createElement('p');
                    meta.textContent = `${specialtyLabel(lawyer.specialization)} · ${lawyer.location || ''}`;
                    const experience = document.createElement('span');
                    experience.textContent = chatText.experience.replace(':years', String(lawyer.experience ?? 0));
                    details.append(name, meta, experience);

                    const link = document.createElement('a');
                    link.href = lawyer.profile_url;
                    link.textContent = `${chatText.viewProfile} →`;
                    details.appendChild(link);

                    lawyerCard.append(image, details);
                    lawyers.appendChild(lawyerCard);
                });
                card.appendChild(lawyers);
            } else {
                const empty = document.createElement('p');
                empty.className = 'ai-chat-no-lawyers';
                empty.textContent = chatText.noLawyers;
                card.appendChild(empty);
            }

            messages.appendChild(wrapper);
            scrollToLatest();
        };

        const sendMessage = async (text) => {
            const message = text.trim();
            if (!message) return;
            if (suggestions) suggestions.remove();
            addMessage(message, 'user');
            input.value = '';
            input.style.height = 'auto';
            sendButton.disabled = true;
            addTyping();

            try {
                const response = await fetch(aiChat.dataset.messageUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || '',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ message }),
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(data.message || chatText.error);
                removeTyping();
                addMessage(data.reply, 'ai');
                addRecommendation(data.classification);
            } catch (error) {
                removeTyping();
                addMessage(error.message || chatText.error, 'ai');
            } finally {
                sendButton.disabled = false;
                input.focus();
            }
        };

        launcher.addEventListener('click', () => aiChat.classList.contains('is-open') ? closeChat() : openChat());
        closeButton.addEventListener('click', closeChat);
        resetButton.addEventListener('click', async () => {
            await fetch(aiChat.dataset.resetUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            }).catch(() => {});
            messages.querySelectorAll('.ai-chat-message, .ai-chat-recommendation, .ai-chat-suggestions').forEach((node) => node.remove());
            addMessage(chatConfig.text.welcome, 'ai');
            if (suggestions) messages.appendChild(suggestions);
        });

        aiChat.querySelectorAll('[data-ai-chat-example]').forEach((button) => {
            button.addEventListener('click', () => sendMessage(button.textContent.trim()));
        });

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            sendMessage(input.value);
        });
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                form.requestSubmit();
            }
        });
        input.addEventListener('input', () => {
            input.style.height = 'auto';
            input.style.height = `${Math.min(input.scrollHeight, 110)}px`;
        });
    }
