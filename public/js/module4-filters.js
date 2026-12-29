const filterForm = document.querySelector('[data-module4-filters]');
const filterResults = document.querySelector('[data-filter-results]');
const filterError = document.querySelector('[data-filter-error]');

if (filterForm && filterResults && filterError && !window.jQuery) {
    filterError.textContent = 'Automatic filtering is unavailable. Use the Filter button.';
    filterError.hidden = false;
} else if (filterForm && filterResults && filterError) {
    const $filterForm = $(filterForm);
    const $filterResults = $(filterResults);
    const $filterError = $(filterError);
    let activeRequest;

    function filterUrl() {
        const parameters = [];

        for (const field of $filterForm.serializeArray()) {
            if (field.value !== '' && !(field.name === 'per_page' && field.value === '5')) {
                parameters.push(field);
            }
        }

        const query = $.param(parameters);
        if (query === '') {
            return $filterForm.attr('action');
        }

        return $filterForm.attr('action') + '?' + query;
    }

    function refreshResults(url) {
        if (activeRequest) {
            activeRequest.abort();
        }

        $filterError.prop('hidden', true);
        $filterResults.attr('aria-busy', 'true');

        let requestXhr;
        activeRequest = $.ajax({
            url: url,
            method: 'GET',
            dataType: 'html',
            headers: { Accept: 'application/json' },
            xhr: function () {
                requestXhr = $.ajaxSettings.xhr();
                return requestXhr;
            },
        }).done(function (html) {
            if (requestXhr.responseURL && requestXhr.responseURL.indexOf('/login') !== -1) {
                window.location.assign(requestXhr.responseURL);
                return;
            }

            $filterResults.html(html);
            window.history.replaceState(window.history.state, '', url);
        }).fail(function (xhr, status) {
            if (status === 'abort') {
                return;
            }

            let message;
            if (xhr.status === 403) {
                message = 'Access denied while refreshing these results (403).';
            } else if (xhr.status === 401) {
                message = 'Your session expired. Sign in again to continue.';
            } else if (xhr.status === 422) {
                message = 'Check the filter values and try again.';
            } else {
                message = 'Could not refresh results. Please try again.';
            }

            $filterError.text(message).prop('hidden', false);
        }).always(function () {
            $filterResults.removeAttr('aria-busy');
        });
    }

    $filterForm.on('input', '[name=search]', function () {
        refreshResults(filterUrl());
    });

    $filterForm.on('change', 'select, input[type=date]', function () {
        refreshResults(filterUrl());
    });

    $filterForm.on('submit', function (event) {
        event.preventDefault();
        refreshResults(filterUrl());
    });

    $filterForm.on('click', '[data-module4-reset]', function (event) {
        event.preventDefault();
        $filterForm.find('input, select').val('');
        $filterForm.find('[name=per_page]').val('5');
        refreshResults(this.href);
    });

    $filterResults.on('click', '.pagination a', function (event) {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        refreshResults(this.href);
    });
}
