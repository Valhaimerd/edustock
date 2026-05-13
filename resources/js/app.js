import './bootstrap';

import Alpine from 'alpinejs';
import { Chart, registerables } from 'chart.js';

window.Alpine = Alpine;
Chart.register(...registerables);

Alpine.start();

(() => {
    const root = document.querySelector('[data-dashboard-root]');
    if (!root) return;

    const payloadNode = document.getElementById('dashboard-payload');
    const form = document.querySelector('[data-dashboard-filter-form]');
    const refresh = document.querySelector('[data-dashboard-refresh]');
    const loading = document.querySelector('[data-dashboard-loading]');
    const cardGrid = document.querySelector('[data-dashboard-cards]');
    const actions = document.querySelector('[data-dashboard-actions]');
    const health = document.querySelector('[data-dashboard-health]');
    const chartInstances = {};

    let payload = payloadNode ? JSON.parse(payloadNode.textContent || '{}') : {};

    const escapeHtml = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    const toneDot = (tone) => ({
        danger: 'bg-rose-500',
        warning: 'bg-amber-500',
        success: 'bg-emerald-500',
    }[tone] || 'bg-slate-400');

    const chartOptions = (type) => ({
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: type === 'doughnut' ? 'bottom' : 'top' },
        },
        scales: type === 'doughnut' ? {} : {
            y: { beginAtZero: true, ticks: { precision: 0 } },
            x: { grid: { display: false } },
        },
    });

    const colors = [
        '#047857',
        '#0f766e',
        '#2563eb',
        '#d97706',
        '#dc2626',
        '#475569',
        '#65a30d',
        '#7c3aed',
    ];

    const renderCharts = () => {
        document.querySelectorAll('[data-dashboard-chart]').forEach((canvas) => {
            const key = canvas.dataset.dashboardChart;
            const chart = payload.charts?.[key];
            if (!chart) return;

            const datasets = (chart.datasets || []).map((dataset, index) => ({
                ...dataset,
                borderColor: colors[index % colors.length],
                backgroundColor: chart.type === 'doughnut'
                    ? colors
                    : `${colors[index % colors.length]}33`,
                tension: 0.35,
                fill: chart.type === 'line',
            }));

            if (chartInstances[key]) {
                chartInstances[key].data.labels = chart.labels || [];
                chartInstances[key].data.datasets = datasets;
                chartInstances[key].update();
                return;
            }

            chartInstances[key] = new Chart(canvas, {
                type: chart.type || 'bar',
                data: { labels: chart.labels || [], datasets },
                options: chartOptions(chart.type),
            });
        });
    };

    const renderCards = () => {
        if (!cardGrid) return;
        cardGrid.innerHTML = (payload.cards || []).map((card) => {
            const tag = card.href ? 'a' : 'div';
            const href = card.href ? ` href="${escapeHtml(card.href)}"` : '';
            return `<${tag}${href} class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-200 hover:shadow-md" data-dashboard-card="${escapeHtml(card.key)}">
                <div class="flex items-start justify-between gap-3">
                    <div class="text-sm font-medium text-slate-500">${escapeHtml(card.label)}</div>
                    <span class="h-2.5 w-2.5 rounded-full ${toneDot(card.tone)}"></span>
                </div>
                <div class="mt-3 text-3xl font-bold tracking-normal text-slate-950" data-card-value>${escapeHtml(card.value)}</div>
            </${tag}>`;
        }).join('');
    };

    const renderActions = () => {
        if (!actions) return;
        const items = payload.quick_actions || [];
        actions.innerHTML = items.length ? items.map((action) => `
            <a href="${escapeHtml(action.url)}" class="flex items-center justify-between rounded-md border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-emerald-300 hover:bg-emerald-50">
                <span>${escapeHtml(action.label)}</span>
                <span class="text-xs text-slate-400">${action.read_only ? 'View' : 'Open'}</span>
            </a>
        `).join('') : '<div class="rounded-md border border-dashed border-slate-300 px-3 py-6 text-center text-sm text-slate-500">No permitted quick actions.</div>';
    };

    const renderHealth = () => {
        if (!health) return;
        health.innerHTML = Object.entries(payload.health || {})
            .map(([key, value]) => {
                const label = key.replaceAll('_', ' ');
                const display = typeof value === 'object' && value !== null
                    ? (value.label ?? `${value.usage_percent ?? 0}%`)
                    : value;
                return `<div class="rounded-md border border-slate-200 p-3">
                    <dt class="text-xs font-semibold uppercase text-slate-500">${escapeHtml(label)}</dt>
                    <dd class="mt-1 text-sm font-semibold text-slate-900">${escapeHtml(display)}</dd>
                </div>`;
            }).join('');
    };

    const renderActivities = () => {
        Object.entries(payload.activities || {}).forEach(([key, list]) => {
            const container = document.querySelector(`[data-activity-list="${key}"] .space-y-3`);
            if (!container) return;
            container.innerHTML = list.length ? list.map((activity) => `
                <div class="rounded-md border border-slate-200 p-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="truncate text-sm font-semibold text-slate-900">${escapeHtml(activity.label)}</div>
                            <div class="mt-1 truncate text-xs text-slate-500">${escapeHtml(activity.meta)}</div>
                        </div>
                        <div class="shrink-0 text-xs text-slate-400">${escapeHtml(activity.time)}</div>
                    </div>
                </div>
            `).join('') : '<div class="rounded-md border border-dashed border-slate-300 px-3 py-6 text-center text-sm text-slate-500">No activity yet.</div>';
        });
    };

    const renderAll = () => {
        renderCards();
        renderCharts();
        renderActions();
        renderHealth();
        renderActivities();
    };

    const refreshDashboard = () => {
        if (!form) return;
        const url = new URL(root.dataset.dashboardUrl, window.location.origin);
        new FormData(form).forEach((value, key) => url.searchParams.set(key, value));
        loading?.classList.remove('hidden');

        fetch(url, { headers: { Accept: 'application/json' } })
            .then(response => response.ok ? response.json() : Promise.reject(response))
            .then((data) => {
                payload = data;
                renderAll();
            })
            .catch(() => {})
            .finally(() => loading?.classList.add('hidden'));
    };

    refresh?.addEventListener('click', refreshDashboard);
    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        refreshDashboard();
    });

    renderAll();
})();

(() => {
    const count = document.querySelector('[data-notification-count]');
    const dropdown = document.querySelector('[data-notification-dropdown]');

    const updateNotifications = (payload) => {
        if (!payload || !count) return;
        count.textContent = payload.unread_count ?? 0;
        count.classList.toggle('hidden', (payload.unread_count ?? 0) < 1);
        if (payload.latest && dropdown) {
            dropdown.querySelector('[data-live-latest]')?.remove();
            const item = document.createElement('div');
            item.dataset.liveLatest = 'true';
            item.className = 'rounded-md border border-emerald-100 bg-emerald-50 p-2 text-sm';
            item.innerHTML = `<div class="font-medium text-slate-900"></div><div class="line-clamp-2 text-xs text-slate-500"></div>`;
            item.children[0].textContent = payload.latest.title;
            item.children[1].textContent = payload.latest.message;
            dropdown.prepend(item);
        }
    };

    const poll = () => fetch('/notifications/unread-count', { headers: { Accept: 'application/json' } })
        .then(response => response.ok ? response.json() : null)
        .then(updateNotifications)
        .catch(() => {});

    if (count && window.EventSource) {
        const source = new EventSource('/notifications/stream');
        source.addEventListener('notifications', event => updateNotifications(JSON.parse(event.data)));
        source.onerror = () => {
            source.close();
            poll();
            setInterval(poll, 30000);
        };
    } else if (count) {
        poll();
        setInterval(poll, 30000);
    }
})();

(() => {
    const warning = document.getElementById('session-warning');
    if (!warning) return;
    const countdown = warning.querySelector('[data-session-countdown]');
    const lifetimeMinutes = Number(warning.dataset.sessionTimeoutMinutes || 30);
    const warningSeconds = 5 * 60;
    let expiresAt = Date.now() + lifetimeMinutes * 60 * 1000;

    const reset = () => {
        expiresAt = Date.now() + lifetimeMinutes * 60 * 1000;
        warning.classList.add('hidden');
    };

    const tick = () => {
        const remainingSeconds = Math.max(0, Math.round((expiresAt - Date.now()) / 1000));
        if (remainingSeconds <= warningSeconds) {
            warning.classList.remove('hidden');
            if (countdown) {
                const minutes = Math.floor(remainingSeconds / 60);
                const seconds = remainingSeconds % 60;
                countdown.textContent = `${minutes}:${String(seconds).padStart(2, '0')}`;
            }
        }
    };

    ['click', 'keydown', 'mousemove', 'scroll'].forEach((eventName) => {
        window.addEventListener(eventName, reset, { passive: true });
    });
    setInterval(tick, 1000);
})();

(() => {
    document.querySelectorAll('table[data-column-table]').forEach((table) => {
        const tableKey = table.dataset.columnTable;
        const columns = [...table.querySelectorAll('thead [data-column]')]
            .map((cell) => [cell.dataset.column, cell.textContent.trim()])
            .filter(([key]) => key);
        if (!columns.length) return;

        const storageKey = `edustock.${tableKey}.columns`;
        const hidden = new Set(JSON.parse(localStorage.getItem(storageKey) || '[]'));
        const controls = document.createElement('details');
        controls.className = 'mb-3 inline-block rounded-md border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700';
        controls.innerHTML = `<summary class="cursor-pointer font-semibold">Columns</summary><div class="mt-2 grid gap-1"></div>`;
        const list = controls.querySelector('div');

        const apply = () => {
            table.querySelectorAll('[data-column]').forEach((cell) => {
                cell.classList.toggle('hidden', hidden.has(cell.dataset.column));
            });
        };

        columns.forEach(([key, label]) => {
            const item = document.createElement('label');
            item.className = 'flex items-center gap-2 whitespace-nowrap';
            item.innerHTML = `<input type="checkbox" class="rounded border-slate-300 text-emerald-600"> <span></span>`;
            const input = item.querySelector('input');
            item.querySelector('span').textContent = label;
            input.checked = !hidden.has(key);
            input.addEventListener('change', () => {
                input.checked ? hidden.delete(key) : hidden.add(key);
                localStorage.setItem(storageKey, JSON.stringify([...hidden]));
                apply();
            });
            list.appendChild(item);
        });

        table.closest('.overflow-x-auto, .overflow-hidden')?.before(controls);
        apply();
    });
})();

(() => {
    document.querySelectorAll('form[data-enhanced-form], form[data-unsaved-check]').forEach((form) => {
        let dirty = false;
        const submitButtons = form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]');

        form.querySelectorAll('input, textarea, select').forEach((field) => {
            field.addEventListener('input', () => {
                dirty = true;
                if (field.required) {
                    field.classList.toggle('border-rose-400', !field.value);
                }
            });
            field.addEventListener('invalid', () => field.classList.add('border-rose-400'));
        });

        form.addEventListener('submit', () => {
            dirty = false;
            submitButtons.forEach((button) => {
                button.disabled = true;
                button.classList.add('opacity-70', 'cursor-wait');
                if (button.tagName === 'BUTTON') {
                    button.dataset.originalText = button.textContent;
                    button.textContent = 'Working...';
                }
            });
        });

        if (form.dataset.unsavedCheck !== undefined) {
            window.addEventListener('beforeunload', (event) => {
                if (!dirty) return;
                event.preventDefault();
                event.returnValue = '';
            });
        }
    });
})();
