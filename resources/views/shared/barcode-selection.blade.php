<style>
    .barcode-form .card { border: 1px solid #e1e9f5; border-radius: 14px; overflow: hidden; }
    .barcode-form .card-header { gap: 1rem; flex-wrap: wrap; padding: 1.25rem 1.5rem; }
    .barcode-form .card-header h6 { font-size: 1rem; }
    .barcode-form .card-header .btn { margin: 0; }
    .barcode-form table th, .barcode-form table td { padding: 0.85rem 1rem; vertical-align: middle; }
    .barcode-form table thead { background: #f5f8fd; }
    .barcode-form table tbody tr:hover { background: #f2f7ff; }
    .barcode-form table tbody tr.barcode-selected { background: #eaf2ff; }
    .barcode-form input[type="checkbox"] { width: 18px; height: 18px; accent-color: #1769ef; cursor: pointer; vertical-align: middle; }
    .barcode-form table img { max-width: 150px; height: auto; }
    .barcode-form .table-responsive > .mt-4 { padding: 0 1.5rem; }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.querySelector('.barcode-form');
        const selectAll = form.querySelector('#select-all');
        const rows = Array.from(form.querySelectorAll('.row-checkbox'));
        const updateSelection = function () {
            const selected = rows.filter(function (checkbox) { return checkbox.checked; }).length;
            selectAll.checked = rows.length > 0 && selected === rows.length;
            selectAll.indeterminate = selected > 0 && selected < rows.length;
            rows.forEach(function (checkbox) {
                checkbox.closest('tr').classList.toggle('barcode-selected', checkbox.checked);
            });
        };
        selectAll.addEventListener('change', function () {
            rows.forEach(function (checkbox) { checkbox.checked = selectAll.checked; });
            updateSelection();
        });
        rows.forEach(function (checkbox) { checkbox.addEventListener('change', updateSelection); });
        form.addEventListener('submit', function (event) {
            if (!rows.some(function (checkbox) { return checkbox.checked; })) {
                event.preventDefault();
                alert('Please select at least one barcode to print.');
            }
        });
        updateSelection();
    });
</script>
