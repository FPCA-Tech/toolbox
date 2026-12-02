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

function applyMarkdownAction(textarea, action) {
    const start = textarea.selectionStart ?? textarea.value.length;
    const end = textarea.selectionEnd ?? textarea.value.length;
    const selected = textarea.value.slice(start, end);

    const wrap = (prefix, suffix, placeholder) => {
        const content = selected || placeholder;
        const replacement = `${prefix}${content}${suffix}`;
        textarea.setRangeText(replacement, start, end, 'select');
        if (!selected) {
            textarea.setSelectionRange(start + prefix.length, start + prefix.length + content.length);
        } else {
            textarea.setSelectionRange(start + replacement.length, start + replacement.length);
        }
    };

    const prefixLines = (prefix, placeholder) => {
        const content = selected || placeholder;
        const lines = content.split('\n');
        const formatted = lines
            .map((line, index) => {
                const resolvedPrefix = typeof prefix === 'function' ? prefix(index) : prefix;
                return `${resolvedPrefix}${line}`;
            })
            .join('\n');

        const needsLeadingNewline = start > 0 && textarea.value[start - 1] !== '\n';
        const replacement = `${needsLeadingNewline ? '\n' : ''}${formatted}`;
        textarea.setRangeText(replacement, start, end, 'end');

        if (!selected) {
            const firstPrefix = typeof prefix === 'function' ? prefix(0) : prefix;
            const offset = start + (needsLeadingNewline ? 1 : 0) + firstPrefix.length;
            textarea.setSelectionRange(offset, offset + placeholder.length);
        }
    };

    switch (action) {
        case 'bold':
            wrap('**', '**', 'bold text');
            break;
        case 'italic':
            wrap('*', '*', 'italic text');
            break;
        case 'heading':
            prefixLines('### ', 'Section heading');
            break;
        case 'ul':
            prefixLines('- ', 'List item');
            break;
        case 'ol':
            prefixLines((index) => `${index + 1}. `, 'Step');
            break;
        case 'task':
            prefixLines('- [ ] ', 'Task item');
            break;
        case 'link': {
            const label = selected || 'link text';
            const replacement = `[${label}](https://)`;
            textarea.setRangeText(replacement, start, end, 'select');
            const urlStart = start + label.length + 3;
            textarea.setSelectionRange(urlStart, urlStart + 'https://'.length);
            break;
        }
        case 'code':
            if (selected.includes('\n')) {
                wrap('\n```\n', '\n```\n', 'code');
            } else {
                wrap('`', '`', 'code');
            }
            break;
        default:
            return;
    }

    textarea.focus();
}

async function renderMarkdownPreview(editor) {
    const textarea = editor.querySelector('[data-markdown-textarea]');
    const previewPane = editor.querySelector('[data-markdown-preview]');
    if (!textarea || !previewPane) {
        return;
    }

    const markdown = textarea.value;
    if (markdown.trim() === '') {
        previewPane.innerHTML = '<p class="text-slate-400 italic text-xs">Nothing to preview yet. Write some notes in Markdown first.</p>';
        return;
    }

    const previewUrl = editor.dataset.previewUrl;
    const csrfToken = editor.dataset.csrfToken;
    if (!previewUrl || !csrfToken) {
        return;
    }

    const requestId = String((Number(editor.dataset.previewSeq || '0') + 1));
    editor.dataset.previewSeq = requestId;
    previewPane.innerHTML = '<p class="text-slate-400 italic text-xs">Rendering preview...</p>';

    try {
        const response = await fetch(previewUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ markdown }),
        });

        if (editor.dataset.previewSeq !== requestId) {
            return;
        }

        if (!response.ok) {
            throw new Error(`Preview request failed (${response.status})`);
        }

        const data = await response.json();
        previewPane.innerHTML = data.html
            ? `<div class="markdown-content text-xs sm:text-sm text-slate-800">${data.html}</div>`
            : '<p class="text-slate-400 italic text-xs">Nothing to preview yet.</p>';
    } catch (error) {
        if (editor.dataset.previewSeq !== requestId) {
            return;
        }
        console.error('Markdown preview failed:', error);
        previewPane.innerHTML = '<p class="text-rose-600 text-xs">Could not render preview right now. Your Markdown will still render when saved.</p>';
    }
}

function switchMarkdownEditorTab(editor, mode) {
    const isPreview = mode === 'preview';
    const writePanel = editor.querySelector('[data-markdown-panel="write"]');
    const previewPanel = editor.querySelector('[data-markdown-panel="preview"]');
    const toolbar = editor.querySelector('[data-markdown-toolbar]');
    const writeTab = editor.querySelector('[data-markdown-tab="write"]');
    const previewTab = editor.querySelector('[data-markdown-tab="preview"]');

    if (!writePanel || !previewPanel) {
        return;
    }

    writePanel.classList.toggle('hidden', isPreview);
    previewPanel.classList.toggle('hidden', !isPreview);
    if (toolbar) {
        toolbar.classList.toggle('hidden', isPreview);
    }

    for (const [tab, active] of [
        [writeTab, !isPreview],
        [previewTab, isPreview],
    ]) {
        if (!tab) continue;
        tab.setAttribute('aria-selected', String(active));
        tab.classList.toggle('bg-white', active);
        tab.classList.toggle('text-slate-900', active);
        tab.classList.toggle('shadow-xs', active);
        tab.classList.toggle('text-slate-500', !active);
        tab.classList.toggle('hover:text-slate-800', !active);
    }

    if (isPreview) {
        renderMarkdownPreview(editor);
    } else {
        const textarea = editor.querySelector('[data-markdown-textarea]');
        textarea?.focus();
    }
}

document.addEventListener('click', (event) => {
    const tabButton = event.target.closest('[data-markdown-tab]');
    if (tabButton) {
        const editor = tabButton.closest('[data-markdown-editor]');
        if (editor) {
            switchMarkdownEditorTab(editor, tabButton.dataset.markdownTab);
        }
        return;
    }

    const actionButton = event.target.closest('[data-markdown-action]');
    if (actionButton) {
        const editor = actionButton.closest('[data-markdown-editor]');
        const textarea = editor?.querySelector('[data-markdown-textarea]');
        if (textarea) {
            applyMarkdownAction(textarea, actionButton.dataset.markdownAction);
        }
    }
});

document.addEventListener('keydown', (event) => {
    const textarea = event.target.closest('[data-markdown-textarea]');
    if (!textarea || (!event.ctrlKey && !event.metaKey) || event.altKey) {
        return;
    }

    const key = event.key.toLowerCase();
    if (key === 'b') {
        event.preventDefault();
        applyMarkdownAction(textarea, 'bold');
    } else if (key === 'i') {
        event.preventDefault();
        applyMarkdownAction(textarea, 'italic');
    }
});
