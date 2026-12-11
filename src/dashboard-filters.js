(() => {
    document.querySelectorAll('[data-dashboard-filter]').forEach((list) => {
        const getRows = () => Array.from(list.children).filter((row) => row.hasAttribute('data-status'));
        const rows = getRows();
        if (!rows.length) return;

        const toolbar = document.createElement('div');
        toolbar.className = 'dashboard-filter-bar';

        const searchLabel = document.createElement('label');
        searchLabel.className = 'dashboard-filter-search';
        const searchText = document.createElement('span');
        searchText.textContent = 'Search';
        const search = document.createElement('input');
        search.type = 'search';
        search.placeholder = 'Search this list';
        search.setAttribute('aria-label', 'Search this list');
        searchLabel.append(searchText, search);

        const statusLabel = document.createElement('label');
        statusLabel.className = 'dashboard-filter-status';
        const statusText = document.createElement('span');
        statusText.textContent = 'Status';
        const statusSelect = document.createElement('select');
        statusSelect.setAttribute('aria-label', 'Filter by status');
        const allOption = document.createElement('option');
        allOption.value = '';
        allOption.textContent = 'All statuses';
        statusSelect.append(allOption);

        const priorities = ['pending', 'active', 'inactive'];
        const declaredStatuses = (list.dataset.filterStatuses || '')
            .split(',')
            .map((status) => status.trim().toLowerCase())
            .filter(Boolean);
        const statuses = [...new Set([...declaredStatuses, ...rows.map((row) => row.dataset.status.toLowerCase())])]
            .sort((a, b) => {
                const ai = priorities.indexOf(a);
                const bi = priorities.indexOf(b);
                if (ai !== -1 || bi !== -1) return (ai === -1 ? 99 : ai) - (bi === -1 ? 99 : bi);
                return a.localeCompare(b);
            });
        statuses.forEach((status) => {
            const option = document.createElement('option');
            option.value = status;
            option.textContent = status.replace(/_/g, ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
            statusSelect.append(option);
        });
        statusLabel.append(statusText, statusSelect);
        toolbar.append(searchLabel, statusLabel);
        const table = list.closest('table');
        (table || list).insertAdjacentElement('beforebegin', toolbar);
        const emptyMessage = document.createElement('p');
        emptyMessage.className = 'dashboard-filter-empty muted';
        emptyMessage.textContent = 'No matching items found.';
        emptyMessage.hidden = true;
        (table || list).insertAdjacentElement('afterend', emptyMessage);

        const filter = () => {
            const query = search.value.trim().toLocaleLowerCase();
            const selectedStatus = statusSelect.value;
            const currentRows = getRows();
            let visibleCount = 0;
            currentRows.forEach((row) => {
                const statusMatches = !selectedStatus || row.dataset.status.toLowerCase() === selectedStatus;
                const textMatches = !query || row.textContent.toLocaleLowerCase().includes(query);
                row.hidden = !(statusMatches && textMatches);
                if (!row.hidden) visibleCount++;
            });
            emptyMessage.hidden = visibleCount > 0;
        };
        search.addEventListener('input', filter);
        statusSelect.addEventListener('change', filter);
    });
})();
