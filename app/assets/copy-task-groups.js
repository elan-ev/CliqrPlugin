(function () {
    const root = document.getElementById('cliqr');
    const formId = 'cliqr-copy-task-groups';

    function update() {
        const table = root.querySelector('.cliqr--task-groups-index table.task-groups');
        if (!table) {
            return;
        }

        const header = table.querySelector('thead th');
        if (!header.querySelector('.cliqr-copy-all')) {
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.className = 'cliqr-copy-all';
            checkbox.setAttribute('aria-label', 'Alle Fragensammlungen auswählen');
            header.appendChild(checkbox);
        }

        table.querySelectorAll('tbody tr').forEach((row) => {
            const cell = row.querySelector('td');
            const link = row.querySelector('a.cliqr--task-group-title');
            if (!cell || !link || cell.querySelector('.cliqr-copy-select')) {
                return;
            }
            const match = link.getAttribute('href').match(/^#task-groups\/show\/([0-9]+)$/);
            if (!match) {
                return;
            }
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.className = 'cliqr-copy-select';
            checkbox.name = 'task_group_ids[]';
            checkbox.value = match[1];
            checkbox.setAttribute('form', formId);
            checkbox.setAttribute('aria-label', 'Fragensammlung auswählen');
            cell.appendChild(checkbox);
        });

        const buttons = table.querySelector('tfoot .button-group');
        if (buttons && !buttons.querySelector('.cliqr-copy-button')) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'button cliqr--button cliqr-copy-button';
            button.textContent = 'Kopieren';
            button.setAttribute('form', formId);
            button.setAttribute('data-dialog', 'size=auto');
            buttons.appendChild(button);
        }

        const selections = Array.from(table.querySelectorAll('.cliqr-copy-select'));
        const selected = selections.filter((checkbox) => checkbox.checked);
        const all = header.querySelector('.cliqr-copy-all');
        all.checked = selections.length > 0 && selected.length === selections.length;
        all.indeterminate = selected.length > 0 && selected.length < selections.length;
        all.disabled = selections.length === 0;
        const button = table.querySelector('.cliqr-copy-button');
        if (button) {
            button.disabled = selected.length === 0;
        }
    }

    root.addEventListener('change', (event) => {
        if (event.target.classList.contains('cliqr-copy-all')) {
            root.querySelectorAll('.cliqr-copy-select').forEach((checkbox) => {
                checkbox.checked = event.target.checked;
            });
        }
        if (event.target.matches('.cliqr-copy-all, .cliqr-copy-select')) {
            update();
        }
    });

    new MutationObserver(update).observe(root, { childList: true, subtree: true });
    update();
}());
