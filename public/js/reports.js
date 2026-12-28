(function () {
    document.querySelectorAll('.sortable-table').forEach(function (table) {
        table.querySelectorAll('th').forEach(function (header, index) {
            header.style.cursor = 'pointer';
            header.addEventListener('click', function () {
                const body = table.tBodies[0];
                if (!body) {
                    return;
                }

                const rows = Array.from(body.rows);
                const ascending = header.getAttribute('data-sort') !== 'asc';
                rows.sort(function (left, right) {
                    const a = (left.cells[index] ? left.cells[index].innerText : '').replace(/[^\d.-]/g, '');
                    const b = (right.cells[index] ? right.cells[index].innerText : '').replace(/[^\d.-]/g, '');
                    const aNum = a !== '' && !Number.isNaN(Number(a));
                    const bNum = b !== '' && !Number.isNaN(Number(b));
                    if (aNum && bNum) {
                        return ascending ? Number(a) - Number(b) : Number(b) - Number(a);
                    }
                    const leftText = left.cells[index] ? left.cells[index].innerText : '';
                    const rightText = right.cells[index] ? right.cells[index].innerText : '';
                    return ascending ? leftText.localeCompare(rightText, 'en') : rightText.localeCompare(leftText, 'en');
                });
                rows.forEach(function (row) { body.appendChild(row); });
                table.querySelectorAll('th').forEach(function (cell) { cell.removeAttribute('data-sort'); });
                header.setAttribute('data-sort', ascending ? 'asc' : 'desc');
            });
        });
    });
})();
