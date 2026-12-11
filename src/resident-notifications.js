(() => {
    const container = document.querySelector('[data-live-notifications]');
    const count = document.querySelector('[data-live-notification-count]');

    if (!container || !count) return;

    const csrfToken = container.dataset.csrfToken;
    let lastSnapshot = '';
    let lastDashboardVersion = null;
    let requestInProgress = false;

    const make = (tag, text, className) => {
        const element = document.createElement(tag);
        if (text !== null) element.textContent = text;
        if (className) element.className = className;
        return element;
    };

    const renderNotification = (notification) => {
        const item = make('li');
        item.dataset.status = notification.read_at === null ? 'unread' : 'read';
        item.dataset.notificationId = notification.notification_id;

        const body = make('div');
        body.append(make('strong', notification.title));

        const date = new Date(notification.created_at.replace(' ', 'T'));
        const dateText = Number.isNaN(date.getTime())
            ? notification.created_at
            : date.toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
        let detail = notification.area_purok
            ? `${notification.area_purok} · ${dateText}`
            : dateText;
        if (notification.report_id !== null) detail += ` · Report #${notification.report_id}`;
        body.append(make('small', detail));
        body.append(make('p', notification.message));
        item.append(body);

        if (notification.read_at === null) {
            const form = document.createElement('form');
            form.action = 'dashboard-action.php';
            form.method = 'post';
            const csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = 'csrf_token';
            csrf.value = csrfToken;
            form.append(csrf);

            for (const [name, value] of [
                ['action', 'mark_notification_read'],
                ['section', 'v1'],
                ['notification_id', notification.notification_id],
            ]) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                form.append(input);
            }

            form.append(make('button', 'Mark read', 'btn btn-sm'));
            item.append(form);
        } else {
            item.append(make('span', 'Read', 'badge b-done'));
        }

        return item;
    };

    const render = (notifications, unread) => {
        count.textContent = unread ? `${unread} unread` : '';
        count.hidden = unread === 0;

        if (!notifications.length) {
            container.querySelector('[data-live-list]')?.remove();
            if (!container.querySelector('[data-live-empty]')) {
                container.append(make('p', "You don't have any notifications yet. Purok grades, point awards, and collector updates will appear here.", 'muted'));
            }
            return;
        }

        let list = container.querySelector('[data-live-list]');
        if (!list) {
            container.querySelector('[data-live-empty]')?.remove();
            list = make('ul', null, 'rows');
            list.dataset.liveList = '';
            list.dataset.dashboardFilter = '';
            const filterEmpty = container.querySelector('.dashboard-filter-empty');
            container.insertBefore(list, filterEmpty || null);
        }

        const current = new Map(
            Array.from(list.children).map((item) => [item.dataset.notificationId, item])
        );
        const keep = new Set();
        for (const notification of notifications) {
            const id = String(notification.notification_id);
            const item = current.get(id);
            const updatedItem = item && item.dataset.status === (notification.read_at === null ? 'unread' : 'read')
                ? item
                : renderNotification(notification);
            keep.add(id);
            list.append(updatedItem);
        }
        for (const [id, item] of current) {
            if (!keep.has(id)) item.remove();
        }

        const statusFilter = container.querySelector('.dashboard-filter-status select');
        if (statusFilter) {
            for (const status of new Set(notifications.map((notification) => notification.read_at === null ? 'unread' : 'read'))) {
                if (Array.from(statusFilter.options).some((option) => option.value === status)) continue;
                const option = document.createElement('option');
                option.value = status;
                option.textContent = status === 'unread' ? 'Unread' : 'Read';
                statusFilter.append(option);
            }
        }
        container.querySelector('.dashboard-filter-search input')?.dispatchEvent(new Event('input'));
    };

    const refresh = async () => {
        if (requestInProgress || document.hidden) return;
        requestInProgress = true;

        try {
            const versionResponse = await fetch('resident-dashboard-version.php', {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                credentials: 'same-origin',
            });
            if (!versionResponse.ok) throw new Error(`Dashboard update check failed (${versionResponse.status}).`);

            const versionData = await versionResponse.json();
            if (typeof versionData.version !== 'string') {
                throw new Error('Dashboard update response was invalid.');
            }
            if (lastDashboardVersion !== null && versionData.version !== lastDashboardVersion) {
                window.location.reload();
                return;
            }
            lastDashboardVersion = versionData.version;

            const response = await fetch('notifications-feed.php', {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error(`Notification request failed (${response.status}).`);

            const data = await response.json();
            if (!Array.isArray(data.notifications) || typeof data.unread !== 'number') {
                throw new Error('Notification response was invalid.');
            }

            const snapshot = JSON.stringify(data);
            if (snapshot !== lastSnapshot) {
                render(data.notifications, data.unread);
                lastSnapshot = snapshot;
            }
        } catch (error) {
            console.error('Unable to refresh resident notifications:', error);
        } finally {
            requestInProgress = false;
        }
    };

    refresh();
    window.setInterval(refresh, 10000);
    document.addEventListener('visibilitychange', refresh);
})();
