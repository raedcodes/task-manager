import Sortable from 'sortablejs';

const list = document.getElementById('task-list');

if (list) {
    Sortable.create(list, {
        handle: '[data-handle]',
        animation: 150,
        onEnd: (event) => {
            if (event.oldIndex !== event.newIndex) {
                saveOrder();
            }
        },
    });
}

async function saveOrder() {
    const items = [...list.querySelectorAll('[data-id]')];
    const ids = items.map((item) => Number(item.dataset.id));

    try {
        // Axios sends Laravel's XSRF-TOKEN cookie back as a header automatically.
        await window.axios.patch(list.dataset.reorderUrl, { ids });
        refreshPriorityLabels(items);
    } catch {
        alert('Could not save the new order. The page will reload.');
        window.location.reload();
    }
}

// Mirrors the server: the existing priority numbers are handed out again in the new order.
function refreshPriorityLabels(items) {
    const labels = items.map((item) => item.querySelector('[data-priority]'));
    const slots = labels.map((label) => Number(label.dataset.priority)).sort((a, b) => a - b);

    labels.forEach((label, index) => {
        label.dataset.priority = slots[index];
        label.textContent = `#${slots[index]}`;
    });
}
