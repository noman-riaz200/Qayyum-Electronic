(function () {
    const input = document.getElementById('globalSearchInput');
    const box = document.getElementById('globalSearchResults');
    const form = document.getElementById('globalSearchForm');
    if (!input || !box || !form) {
        return;
    }

    let timer = null;

    function money(amount) {
        return 'Rs. ' + Number(amount || 0).toLocaleString('en-US');
    }

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function render(results) {
        if (!results.length) {
            box.innerHTML = '<div class="search-empty">No results</div>';
            box.hidden = false;
            return;
        }

        box.innerHTML = results.map(function (row) {
            const badge = row.balance > 0
                ? '<span class="status-badge badge-danger">' + money(row.balance) + '</span>'
                : '<span class="status-badge badge-success">No balance</span>';
            const note = row.via_guarantor
                ? '<div class="small text-muted">Guarantor for ' + escapeHtml(row.name) + ' — ' + escapeHtml(row.guarantor_name) + '</div>'
                : '';

            return '<a class="search-item" href="' + escapeHtml(row.url) + '">' +
                '<div><strong>' + escapeHtml(row.khata_number) + '</strong> — ' + escapeHtml(row.name) + note +
                '<div class="small">' + escapeHtml(row.father_name) + ' — ' + escapeHtml(row.phone) + '</div></div>' +
                badge +
                '</a>';
        }).join('');
        box.hidden = false;
    }

    input.addEventListener('input', function () {
        clearTimeout(timer);
        const q = input.value.trim();
        if (q === '') {
            box.hidden = true;
            box.innerHTML = '';
            return;
        }

        timer = setTimeout(function () {
            fetch('/search/suggest?q=' + encodeURIComponent(q), {
                headers: { 'Accept': 'application/json' }
            })
                .then(function (response) { return response.json(); })
                .then(function (data) { render(data.results || []); })
                .catch(function () { box.hidden = true; });
        }, 300);
    });

    document.addEventListener('click', function (event) {
        if (!form.contains(event.target)) {
            box.hidden = true;
        }
    });
})();
