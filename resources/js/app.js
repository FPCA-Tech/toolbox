window.toggleSidebar = function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const content = document.getElementById('main-content');
    const logo = document.getElementById('sidebar-logo');
    const texts = document.querySelectorAll('#sidebar .sidebar-text');

    if (!sidebar || !content || !logo) {
        return;
    }

    const expanding = sidebar.classList.contains('w-16');

    sidebar.classList.toggle('w-16', !expanding);
    sidebar.classList.toggle('w-64', expanding);
    content.classList.toggle('md:ml-16', !expanding);
    content.classList.toggle('md:ml-64', expanding);
    logo.classList.toggle('hidden', !expanding);

    if (expanding) {
        texts.forEach((el) => el.classList.remove('hidden'));
        setTimeout(() => {
            texts.forEach((el) => {
                el.classList.remove('opacity-0');
                el.classList.add('opacity-100');
            });
        }, 150);
    } else {
        texts.forEach((el) => {
            el.classList.add('hidden', 'opacity-0');
            el.classList.remove('opacity-100');
        });
    }
};

window.copyTextToClipboard = function copyTextToClipboard(text, onSuccess) {
    if (!navigator.clipboard) {
        return;
    }

    navigator.clipboard
        .writeText(text)
        .then(() => {
            if (typeof onSuccess === 'function') {
                onSuccess();
            }
        })
        .catch((err) => {
            console.error('Clipboard copy failed:', err);
        });
};
