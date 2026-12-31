@php
    $liveTableFilterLoginUrl = \Illuminate\Support\Facades\Route::has('login')
        ? route('login', [], false)
        : url('/login');
    $liveTableFilterLoginPath = parse_url($liveTableFilterLoginUrl, PHP_URL_PATH) ?: '/login';
@endphp
<script>
(function () {
    if (window.createLiveTableFilter) {
        return;
    }

    const DEFAULTS = Object.freeze({
        debounceMs: 350,
        searchSelector: 'input[name="search"]',
        changeSelector: 'select',
        authStatuses: [401, 419],
        authPathSuffixes: [@json($liveTableFilterLoginPath)],
        authRedirectUrl: @json($liveTableFilterLoginUrl),
        requestHeaders: Object.freeze({
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
        }),
        messages: Object.freeze({
            forbidden: 'Request was blocked by the server security filter (HTTP 403). Please refine your search term or try again.',
            validation: 'Some filter values are invalid (HTTP 422). Please check your filters.',
            rateLimited: 'Too many requests (HTTP 429). Please wait a moment and try again.',
            network: 'Network error while loading results. Please check your connection and retry.',
            unexpected: 'Unexpected response from server. Please try again.',
            generic: 'Unable to load filtered results (HTTP {status}). Please try again.',
            retryLabel: 'Retry',
            dismissLabel: 'Dismiss',
        }),
    });

    function isSameOriginUrl(urlObj) {
        return urlObj.origin === window.location.origin;
    }

    function isAuthRedirect(response, authPathSuffixes) {
        if (!response.redirected || !response.url) {
            return false;
        }
        try {
            const target = new URL(response.url, window.location.origin);
            if (!isSameOriginUrl(target)) {
                return false;
            }
            return authPathSuffixes.some(function (suffix) {
                return target.pathname === suffix || target.pathname.endsWith(suffix);
            });
        } catch (e) {
            return false;
        }
    }

    function extractValidationMessage(payload, fallbackMessage) {
        if (!payload || typeof payload !== 'object') {
            return fallbackMessage;
        }
        if (payload.errors && typeof payload.errors === 'object') {
            const keys = Object.keys(payload.errors);
            for (let i = 0; i < keys.length; i++) {
                const value = payload.errors[keys[i]];
                if (Array.isArray(value) && value.length > 0 && typeof value[0] === 'string' && value[0].trim() !== '') {
                    return value[0];
                }
                if (typeof value === 'string' && value.trim() !== '') {
                    return value;
                }
            }
        }
        if (typeof payload.message === 'string' && payload.message.trim() !== '') {
            return payload.message;
        }
        return fallbackMessage;
    }

    function createNoopController() {
        return {
            fetchUrl: function () { return Promise.resolve(); },
            applyFilters: function () { return Promise.resolve(); },
            clearFilters: function () { return Promise.resolve(); },
            buildUrl: function () { return window.location.href; },
            retry: function () { return Promise.resolve(); },
            abort: function () {},
            clearError: function () {},
        };
    }

    function resolveElement(target) {
        if (!target) {
            return null;
        }
        if (typeof target === 'string') {
            return document.querySelector(target);
        }
        return target;
    }

    function appendParamIfPresent(searchParams, key, value) {
        if (value === null || value === undefined) {
            return;
        }
        const normalized = String(value);
        if (normalized.trim() === '') {
            return;
        }
        searchParams.set(key, normalized);
    }

    function resetSelectToDefault(selectEl) {
        const hasEmptyOption = Array.prototype.some.call(selectEl.options, function (opt) {
            return opt.value === '';
        });
        if (hasEmptyOption) {
            selectEl.value = '';
        } else if (selectEl.options.length > 0) {
            selectEl.value = selectEl.options[0].value;
        }
    }

    window.createLiveTableFilter = function (userConfig) {
        const config = Object.assign({}, userConfig || {});
        const form = resolveElement(config.form);
        if (!form) {
            return createNoopController();
        }

        const messages = Object.assign({}, DEFAULTS.messages, config.messages || {});
        const debounceMs = typeof config.debounceMs === 'number' ? config.debounceMs : DEFAULTS.debounceMs;
        const searchSelector = config.searchSelector || DEFAULTS.searchSelector;
        const changeSelector = config.changeSelector || DEFAULTS.changeSelector;
        const authStatuses = Array.isArray(config.authStatuses) ? config.authStatuses : DEFAULTS.authStatuses;
        const authPathSuffixes = Array.isArray(config.authPathSuffixes) ? config.authPathSuffixes : DEFAULTS.authPathSuffixes;
        const authRedirectUrl = config.authRedirectUrl || DEFAULTS.authRedirectUrl;
        const requestHeaders = Object.assign({}, DEFAULTS.requestHeaders, config.requestHeaders || {});
        const defaultParams = config.defaultParams && typeof config.defaultParams === 'object' ? config.defaultParams : {};
        const targets = Array.isArray(config.targets) ? config.targets : [];
        const resetPageOnFilter = config.resetPageOnFilter || 'none';
        const syncHistory = Boolean(config.syncHistory);

        const rawBaseUrl = config.baseUrl || form.getAttribute('action') || window.location.pathname;
        const baseUrlObj = new URL(rawBaseUrl, window.location.origin);

        let activeController = null;
        let latestRequestId = 0;
        let lastFailedUrl = null;
        let debounceTimer = null;

        function cancelDebounce() {
            if (debounceTimer !== null) {
                clearTimeout(debounceTimer);
                debounceTimer = null;
            }
        }

        function abortActiveRequest() {
            if (activeController) {
                activeController.abort();
                activeController = null;
            }
        }

        function setLoading(isLoading) {
            if (typeof config.onLoadingChange === 'function') {
                config.onLoadingChange(Boolean(isLoading));
            }
        }

        function clearError() {
            const container = resolveElement(config.errorContainer);
            if (!container) {
                return;
            }
            container.textContent = '';
            container.classList.add('hidden');
        }

        function showError(message) {
            const container = resolveElement(config.errorContainer);
            if (!container) {
                return;
            }

            container.textContent = '';

            const wrapper = document.createElement('div');
            wrapper.className = 'flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 shadow-xs';

            const content = document.createElement('div');
            content.className = 'flex items-start gap-2.5 min-w-0 flex-1';

            const icon = document.createElement('i');
            icon.className = 'fas fa-exclamation-triangle text-amber-600 mt-0.5 flex-shrink-0';
            icon.setAttribute('aria-hidden', 'true');

            const text = document.createElement('span');
            text.className = 'font-medium leading-snug break-words';
            text.textContent = message;

            content.appendChild(icon);
            content.appendChild(text);

            const actions = document.createElement('div');
            actions.className = 'flex items-center gap-2 flex-shrink-0';

            const retryBtn = document.createElement('button');
            retryBtn.type = 'button';
            retryBtn.className = 'inline-flex items-center px-3 py-1 rounded-lg border border-amber-400 bg-white text-xs font-semibold text-amber-900 hover:bg-amber-100 transition-colors cursor-pointer';
            retryBtn.textContent = messages.retryLabel;
            retryBtn.addEventListener('click', function () {
                retry();
            });

            const dismissBtn = document.createElement('button');
            dismissBtn.type = 'button';
            dismissBtn.className = 'inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium text-amber-800 hover:bg-amber-100 transition-colors cursor-pointer';
            dismissBtn.setAttribute('aria-label', messages.dismissLabel);
            dismissBtn.textContent = messages.dismissLabel;
            dismissBtn.addEventListener('click', function () {
                clearError();
            });

            actions.appendChild(retryBtn);
            actions.appendChild(dismissBtn);

            wrapper.appendChild(content);
            wrapper.appendChild(actions);

            container.appendChild(wrapper);
            container.classList.remove('hidden');
        }

        function reportError(status, message, url, payload) {
            lastFailedUrl = url;
            showError(message);
            if (typeof config.onError === 'function') {
                config.onError({ status: status, message: message, url: url, payload: payload || null });
            }
        }

        function buildUrl(overrideParams, options) {
            const opts = options || {};
            const url = new URL(baseUrlObj.pathname, window.location.origin);

            if (overrideParams && typeof overrideParams === 'object') {
                Object.keys(overrideParams).forEach(function (key) {
                    appendParamIfPresent(url.searchParams, key, overrideParams[key]);
                });
            } else {
                const formData = new FormData(form);
                formData.forEach(function (value, key) {
                    appendParamIfPresent(url.searchParams, key, value);
                });
            }

            Object.keys(defaultParams).forEach(function (key) {
                if (!url.searchParams.has(key)) {
                    appendParamIfPresent(url.searchParams, key, defaultParams[key]);
                }
            });

            if (opts.applyPageReset !== false) {
                if (resetPageOnFilter === 'delete') {
                    url.searchParams.delete('page');
                } else if (resetPageOnFilter === '1') {
                    url.searchParams.set('page', '1');
                }
            }

            return url.toString();
        }

        function normalizeTargetUrl(rawUrl) {
            const parsed = new URL(rawUrl, window.location.origin);
            if (!isSameOriginUrl(parsed)) {
                return null;
            }
            return parsed.toString();
        }

        function syncFormFromUrl(targetUrl) {
            const parsed = new URL(targetUrl, window.location.origin);
            const params = parsed.searchParams;
            const elements = form.querySelectorAll('input[name], select[name], textarea[name]');
            elements.forEach(function (el) {
                const name = el.getAttribute('name');
                if (!name) {
                    return;
                }
                const type = (el.getAttribute('type') || '').toLowerCase();
                if (type === 'checkbox' || type === 'radio') {
                    el.checked = params.getAll(name).includes(el.value);
                    return;
                }
                if (el.tagName === 'SELECT' && !params.has(name)) {
                    resetSelectToDefault(el);
                    return;
                }
                el.value = params.has(name) ? (params.get(name) || '') : '';
            });
        }

        function clearFormControls() {
            const elements = form.querySelectorAll('input[name], select[name], textarea[name]');
            elements.forEach(function (el) {
                const type = (el.getAttribute('type') || '').toLowerCase();
                if (type === 'checkbox' || type === 'radio') {
                    el.checked = false;
                    return;
                }
                if (el.tagName === 'SELECT') {
                    resetSelectToDefault(el);
                    return;
                }
                el.value = '';
            });
        }

        function applyTargets(data) {
            targets.forEach(function (target) {
                if (!target || !target.key || !target.selector) {
                    return;
                }
                const html = data[target.key];
                if (html === undefined || html === null) {
                    return;
                }
                const el = document.querySelector(target.selector);
                if (!el) {
                    return;
                }
                if (target.mode === 'outerHTML') {
                    el.outerHTML = html;
                } else {
                    el.innerHTML = html;
                }
            });
        }

        function classifyHttpError(status, payload) {
            if (status === 403) {
                return messages.forbidden;
            }
            if (status === 422) {
                return extractValidationMessage(payload, messages.validation);
            }
            if (status === 429) {
                return messages.rateLimited;
            }
            return messages.generic.replace('{status}', String(status));
        }

        async function fetchUrl(targetUrl, options) {
            const opts = options || {};
            cancelDebounce();
            abortActiveRequest();

            let requestUrl;
            try {
                requestUrl = normalizeTargetUrl(targetUrl);
            } catch (e) {
                setLoading(false);
                showError(messages.unexpected);
                return;
            }

            if (!requestUrl) {
                setLoading(false);
                showError(messages.unexpected);
                return;
            }

            const controller = new AbortController();
            activeController = controller;
            const requestId = ++latestRequestId;

            setLoading(true);

            try {
                const response = await fetch(requestUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: requestHeaders,
                    signal: controller.signal,
                });

                if (requestId !== latestRequestId) {
                    return;
                }

                if (isAuthRedirect(response, authPathSuffixes)) {
                    window.location.assign(response.url);
                    return;
                }

                if (authStatuses.includes(response.status)) {
                    window.location.assign(authRedirectUrl);
                    return;
                }

                const contentType = (response.headers.get('content-type') || '').toLowerCase();
                const isJson = contentType.includes('application/json');

                if (!response.ok) {
                    let payload = null;
                    if (isJson) {
                        try {
                            payload = await response.json();
                        } catch (e) {
                            payload = null;
                        }
                    }
                    reportError(response.status, classifyHttpError(response.status, payload), requestUrl, payload);
                    return;
                }

                if (!isJson) {
                    reportError(response.status, messages.unexpected, requestUrl, null);
                    return;
                }

                let data;
                try {
                    data = await response.json();
                } catch (e) {
                    reportError(response.status, messages.unexpected, requestUrl, null);
                    return;
                }

                if (requestId !== latestRequestId) {
                    return;
                }

                lastFailedUrl = null;
                clearError();
                applyTargets(data);

                if (typeof config.onUrlChange === 'function') {
                    config.onUrlChange(requestUrl);
                }

                if (syncHistory && !opts.isPopState && window.history && window.history.pushState && window.location.href !== requestUrl) {
                    window.history.pushState({ liveTableFilter: true }, '', requestUrl);
                }

                if (typeof config.onSuccess === 'function') {
                    config.onSuccess(data, requestUrl, { isPopState: Boolean(opts.isPopState) });
                }
            } catch (err) {
                if (err && err.name === 'AbortError') {
                    return;
                }
                if (requestId !== latestRequestId) {
                    return;
                }
                reportError(0, messages.network, requestUrl, null);
            } finally {
                if (requestId === latestRequestId) {
                    activeController = null;
                    setLoading(false);
                }
            }
        }

        function applyFilters(overrideParams) {
            return fetchUrl(buildUrl(overrideParams, { applyPageReset: true }));
        }

        function clearFilters() {
            cancelDebounce();
            clearFormControls();
            return fetchUrl(buildUrl({}, { applyPageReset: true }));
        }

        function retry() {
            const target = lastFailedUrl || buildUrl(undefined, { applyPageReset: false });
            return fetchUrl(target);
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            applyFilters();
        });

        form.querySelectorAll(searchSelector).forEach(function (input) {
            input.addEventListener('input', function () {
                cancelDebounce();
                debounceTimer = setTimeout(function () {
                    debounceTimer = null;
                    applyFilters();
                }, debounceMs);
            });
        });

        form.querySelectorAll(changeSelector).forEach(function (control) {
            control.addEventListener('change', function () {
                applyFilters();
            });
        });

        if (config.paginationSelector) {
            const linkSelector = config.paginationLinkSelector || 'a[href]';
            document.addEventListener('click', function (e) {
                if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) {
                    return;
                }
                const paginationEl = document.querySelector(config.paginationSelector);
                if (!paginationEl || !e.target || !e.target.closest) {
                    return;
                }
                const link = e.target.closest(linkSelector);
                if (!link || !link.href || !paginationEl.contains(link)) {
                    return;
                }
                let parsed;
                try {
                    parsed = new URL(link.href, window.location.origin);
                } catch (err) {
                    return;
                }
                if (!isSameOriginUrl(parsed)) {
                    return;
                }
                if (!config.paginationLinkSelector && parsed.pathname !== baseUrlObj.pathname) {
                    return;
                }
                e.preventDefault();
                fetchUrl(parsed.toString());
            });
        }

        if (syncHistory) {
            window.addEventListener('popstate', function () {
                const currentUrl = window.location.href;
                syncFormFromUrl(currentUrl);
                fetchUrl(currentUrl, { isPopState: true });
            });
        }

        return {
            fetchUrl: fetchUrl,
            applyFilters: applyFilters,
            clearFilters: clearFilters,
            buildUrl: buildUrl,
            retry: retry,
            abort: abortActiveRequest,
            clearError: clearError,
        };
    };
})();
</script>
