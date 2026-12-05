import { renderMarkdownToHtml } from './markdown-preview';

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
    if (navigator.clipboard && window.isSecureContext) {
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

        return;
    }

    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();

    try {
        if (document.execCommand('copy') && typeof onSuccess === 'function') {
            onSuccess();
        }
    } catch (err) {
        console.error('Fallback clipboard copy failed:', err);
    } finally {
        document.body.removeChild(textarea);
    }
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
        case 'h2':
            prefixLines('## ', 'Section heading');
            break;
        case 'heading':
            prefixLines('### ', 'Section heading');
            break;
        case 'quote':
            prefixLines('> ', 'Note or callout');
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

function renderMarkdownPreview(editor) {
    const textarea = editor.querySelector('[data-markdown-textarea]');
    const previewPane = editor.querySelector('[data-markdown-preview]');
    if (!textarea || !previewPane) {
        return;
    }

    const html = renderMarkdownToHtml(textarea.value);
    const isDocsPreview = previewPane.dataset.previewStyle === 'docs';
    const wrapperClasses = isDocsPreview
        ? 'markdown-content markdown-content--docs text-slate-800'
        : 'markdown-content text-xs sm:text-sm text-slate-800';

    previewPane.innerHTML = html
        ? `<div class="${wrapperClasses}">${html}</div>`
        : '<p class="text-slate-400 italic text-xs">Nothing to preview yet. Write some content in Markdown first.</p>';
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

function indentMarkdownListLines(textarea, outdent) {
    const value = textarea.value;
    const start = textarea.selectionStart ?? 0;
    const end = textarea.selectionEnd ?? start;

    const lineStart = value.lastIndexOf('\n', Math.max(0, start - 1)) + 1;
    const rawLineEnd = value.indexOf('\n', end);
    const lineEnd = rawLineEnd === -1 ? value.length : rawLineEnd;

    const block = value.slice(lineStart, lineEnd);
    const lines = block.split('\n');
    const isListBlock = lines.some((line) => /^[ \t]*(?:[-*+]|\d+\.)(?:\s|$)/.test(line));
    if (!isListBlock) {
        return false;
    }

    const indentStep = '    ';
    let firstLineDelta = 0;
    let totalDelta = 0;

    const updatedLines = lines.map((line, idx) => {
        if (outdent) {
            const match = line.match(/^(?:\t| {1,4})/);
            if (!match) return line;
            const removed = match[0].length;
            if (idx === 0) firstLineDelta = -removed;
            totalDelta -= removed;
            return line.slice(removed);
        }

        if (idx === 0) firstLineDelta = indentStep.length;
        totalDelta += indentStep.length;
        return indentStep + line;
    });

    const replacement = updatedLines.join('\n');
    textarea.setRangeText(replacement, lineStart, lineEnd, 'preserve');

    const newStart = Math.max(lineStart, start + firstLineDelta);
    const newEnd = Math.max(newStart, end + totalDelta);
    textarea.setSelectionRange(newStart, newEnd);
    return true;
}

document.addEventListener('keydown', (event) => {
    const textarea = event.target.closest('[data-markdown-textarea]');
    if (!textarea || event.altKey) {
        return;
    }

    if (event.key === 'Tab' && !event.ctrlKey && !event.metaKey) {
        if (indentMarkdownListLines(textarea, event.shiftKey)) {
            event.preventDefault();
        }
        return;
    }

    if (!event.ctrlKey && !event.metaKey) {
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

function insertTextAtCursor(textarea, snippet) {
    const start = textarea.selectionStart ?? textarea.value.length;
    const end = textarea.selectionEnd ?? textarea.value.length;
    const needsLeadingNewline = start > 0 && textarea.value[start - 1] !== '\n';
    const needsTrailingNewline = end < textarea.value.length && textarea.value[end] !== '\n';
    const replacement = `${needsLeadingNewline ? '\n\n' : ''}${snippet}${needsTrailingNewline ? '\n\n' : '\n'}`;

    textarea.setRangeText(replacement, start, end, 'end');
    textarea.focus();
}

function showDocUploadStatus(editor, message, tone = 'info') {
    const statusEl = editor.querySelector('[data-doc-upload-status]');
    if (!statusEl) return;

    const toneClasses = {
        info: 'bg-blue-50 text-blue-800 border-blue-200',
        success: 'bg-emerald-50 text-emerald-800 border-emerald-200',
        error: 'bg-red-50 text-red-800 border-red-200',
    };

    statusEl.className = `px-3.5 py-2 text-xs font-medium border-b ${toneClasses[tone] ?? toneClasses.info}`;
    statusEl.textContent = message;

    clearTimeout(statusEl._hideTimer);
    if (tone === 'success') {
        statusEl._hideTimer = setTimeout(() => {
            statusEl.classList.add('hidden');
        }, 3000);
    }
}

function escapeAttr(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function prependImageToLibrary(editor, image) {
    const grid = editor.querySelector('[data-doc-library-grid]');
    if (!grid || !image) return;

    grid.querySelector('[data-doc-library-empty]')?.remove();

    const card = document.createElement('div');
    card.dataset.docLibraryItem = String(image.id);
    card.className = 'group relative rounded-lg border border-slate-200 bg-white overflow-hidden';
    card.innerHTML = `
        <button type="button" data-doc-insert-markdown="${escapeAttr(image.markdown)}" class="block w-full text-left cursor-pointer focus:outline-none">
            <div class="aspect-video bg-slate-100 overflow-hidden">
                <img src="${escapeAttr(image.url)}" alt="${escapeAttr(image.alt_text)}" class="w-full h-full object-cover group-hover:scale-105 transition">
            </div>
            <div class="px-2 py-1.5">
                <p class="text-[10px] font-semibold text-slate-700 truncate" title="${escapeAttr(image.original_name)}">${escapeAttr(image.original_name)}</p>
                <p class="text-[10px] text-blue-600 font-semibold">Click to insert</p>
            </div>
        </button>
        <button type="button" data-doc-delete-image="${escapeAttr(image.delete_url)}" data-doc-image-id="${escapeAttr(image.id)}" title="Delete photo" class="absolute top-1 right-1 h-5 w-5 rounded-full bg-slate-900/75 hover:bg-red-600 text-white text-xs leading-none flex items-center justify-center opacity-0 group-hover:opacity-100 transition cursor-pointer">&times;</button>
    `;

    grid.prepend(card);
}

function isImageFile(file) {
    if (!file) return false;
    if (file.type && file.type.startsWith('image/')) {
        return true;
    }

    return /\.(?:jpe?g|png|gif|webp)$/i.test(file.name || '');
}

function extractDroppedFiles(dataTransfer) {
    if (!dataTransfer) return [];

    if (dataTransfer.files && dataTransfer.files.length > 0) {
        return Array.from(dataTransfer.files);
    }

    if (dataTransfer.items && dataTransfer.items.length > 0) {
        const files = [];
        for (const item of dataTransfer.items) {
            if (item.kind === 'file') {
                const file = item.getAsFile();
                if (file) {
                    files.push(file);
                }
            }
        }
        return files;
    }

    return [];
}

function hasDraggedFiles(dataTransfer) {
    if (!dataTransfer) return false;

    const types = dataTransfer.types ? Array.from(dataTransfer.types) : [];
    if (types.includes('Files') || types.includes('application/x-moz-file')) {
        return true;
    }

    if (dataTransfer.files && dataTransfer.files.length > 0) {
        return true;
    }

    if (dataTransfer.items && dataTransfer.items.length > 0) {
        return Array.from(dataTransfer.items).some((item) => item.kind === 'file');
    }

    return false;
}

async function uploadDocImages(editor, files) {
    const uploadUrl = editor.dataset.docImageUploadUrl;
    const textarea = editor.querySelector('[data-markdown-textarea]');
    if (!uploadUrl || !textarea) return;

    const imageFiles = Array.from(files || []).filter(isImageFile);
    if (imageFiles.length === 0) {
        showDocUploadStatus(editor, 'Please drop or choose an image file (PNG, JPG, GIF, or WebP).', 'error');
        return;
    }

    const csrfToken =
        editor.dataset.csrfToken ||
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
        '';
    const docPageId = editor.dataset.docPageId || '';

    let uploadedCount = 0;

    for (const file of imageFiles) {
        const displayName = file.name || 'pasted-image.png';
        showDocUploadStatus(editor, `Uploading ${displayName}...`, 'info');

        const formData = new FormData();
        formData.append('image', file, displayName);
        if (docPageId) {
            formData.append('doc_page_id', docPageId);
        }

        try {
            const response = await fetch(uploadUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                body: formData,
            });

            const payload = await response.json().catch(() => ({}));
            if (!response.ok || !payload.image) {
                const msg =
                    payload?.errors?.image?.[0] ||
                    payload?.message ||
                    `Could not upload ${displayName}.`;
                showDocUploadStatus(editor, msg, 'error');
                return;
            }

            switchMarkdownEditorTab(editor, 'write');
            insertTextAtCursor(textarea, payload.image.markdown);
            prependImageToLibrary(editor, payload.image);
            uploadedCount++;
        } catch (err) {
            console.error('Doc image upload failed:', err);
            showDocUploadStatus(editor, `Network error while uploading ${displayName}.`, 'error');
            return;
        }
    }

    if (uploadedCount > 0) {
        showDocUploadStatus(
            editor,
            uploadedCount === 1
                ? 'Photo uploaded and inserted into your Markdown!'
                : `${uploadedCount} photos uploaded and inserted into your Markdown!`,
            'success',
        );
    }
}

document.addEventListener('click', async (event) => {
    const uploadTrigger = event.target.closest('[data-doc-upload-trigger]');
    if (uploadTrigger) {
        const editor = uploadTrigger.closest('[data-markdown-editor]');
        editor?.querySelector('[data-doc-image-input]')?.click();
        return;
    }

    const libraryToggle = event.target.closest('[data-doc-library-toggle]');
    if (libraryToggle) {
        const editor = libraryToggle.closest('[data-markdown-editor]');
        const panel = editor?.querySelector('[data-doc-library-panel]');
        if (panel) {
            panel.classList.toggle('hidden');
        }
        return;
    }

    const insertBtn = event.target.closest('[data-doc-insert-markdown]');
    if (insertBtn) {
        const editor = insertBtn.closest('[data-markdown-editor]');
        const textarea = editor?.querySelector('[data-markdown-textarea]');
        if (editor && textarea) {
            switchMarkdownEditorTab(editor, 'write');
            insertTextAtCursor(textarea, insertBtn.dataset.docInsertMarkdown);
            showDocUploadStatus(editor, 'Photo inserted into your Markdown.', 'success');
        }
        return;
    }

    const deleteBtn = event.target.closest('[data-doc-delete-image]');
    if (deleteBtn) {
        event.stopPropagation();
        if (!window.confirm('Delete this photo from the server? Any pages linking to it will show a broken image.')) {
            return;
        }

        const editor = deleteBtn.closest('[data-markdown-editor]');
        const csrfToken =
            editor?.dataset.csrfToken ||
            document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
            '';

        try {
            const response = await fetch(deleteBtn.dataset.docDeleteImage, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
            });

            if (response.ok) {
                deleteBtn.closest('[data-doc-library-item]')?.remove();
                const grid = editor?.querySelector('[data-doc-library-grid]');
                if (grid && grid.querySelectorAll('[data-doc-library-item]').length === 0) {
                    grid.innerHTML =
                        '<p data-doc-library-empty class="col-span-full text-xs text-slate-500 italic py-4 text-center">No photos uploaded yet. Click <strong>Add Photo</strong>, drag an image here, or paste a screenshot!</p>';
                }
                if (editor) {
                    showDocUploadStatus(editor, 'Photo deleted from library.', 'success');
                }
            }
        } catch (err) {
            console.error('Failed to delete doc image:', err);
        }
    }
});

async function uploadStandaloneDocImages(dropzone, files) {
    const uploadUrl = dropzone.dataset.uploadUrl;
    if (!uploadUrl) return;

    const statusEl = dropzone.querySelector('[data-standalone-upload-status]');
    const setStatus = (message, tone = 'info') => {
        if (!statusEl) return;
        const toneClasses = {
            info: 'bg-blue-50 text-blue-800 border border-blue-200',
            error: 'bg-red-50 text-red-800 border border-red-200',
        };
        statusEl.className = `rounded-lg px-3.5 py-2.5 text-xs font-medium ${toneClasses[tone] ?? toneClasses.info}`;
        statusEl.textContent = message;
    };

    const imageFiles = Array.from(files || []).filter(isImageFile);
    if (imageFiles.length === 0) {
        setStatus('Please drop or choose an image file (PNG, JPG, GIF, or WebP).', 'error');
        return;
    }

    const csrfToken =
        dropzone.dataset.csrfToken ||
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
        '';

    for (let i = 0; i < imageFiles.length; i++) {
        const file = imageFiles[i];
        const displayName = file.name || 'pasted-image.png';
        const progress = imageFiles.length > 1 ? ` (${i + 1} of ${imageFiles.length})` : '';
        setStatus(`Uploading ${displayName}${progress}...`, 'info');

        const formData = new FormData();
        formData.append('image', file, displayName);

        try {
            const response = await fetch(uploadUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                body: formData,
            });

            const payload = await response.json().catch(() => ({}));
            if (!response.ok || !payload.image) {
                const msg =
                    payload?.errors?.image?.[0] ||
                    payload?.message ||
                    `Could not upload ${displayName}.`;
                setStatus(msg, 'error');
                return;
            }
        } catch (err) {
            console.error('Standalone doc image upload failed:', err);
            setStatus(`Network error while uploading ${displayName}.`, 'error');
            return;
        }
    }

    window.location.reload();
}

document.addEventListener('click', (event) => {
    const standaloneTrigger = event.target.closest('[data-standalone-upload-trigger]');
    if (standaloneTrigger) {
        const dropzone = standaloneTrigger.closest('[data-standalone-dropzone]');
        dropzone?.querySelector('[data-standalone-image-upload]')?.click();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' && event.key !== ' ') return;
    const standaloneTrigger = event.target.closest('[data-standalone-upload-trigger]');
    if (standaloneTrigger) {
        event.preventDefault();
        const dropzone = standaloneTrigger.closest('[data-standalone-dropzone]');
        dropzone?.querySelector('[data-standalone-image-upload]')?.click();
    }
});

document.addEventListener('change', (event) => {
    const fileInput = event.target.closest('[data-doc-image-input]');
    if (fileInput && fileInput.files?.length) {
        const editor = fileInput.closest('[data-markdown-editor]');
        if (editor) {
            uploadDocImages(editor, fileInput.files);
        }
        fileInput.value = '';
        return;
    }

    const standaloneInput = event.target.closest('[data-standalone-image-upload]');
    if (standaloneInput && standaloneInput.files?.length) {
        const dropzone = standaloneInput.closest('[data-standalone-dropzone]');
        if (dropzone) {
            uploadStandaloneDocImages(dropzone, standaloneInput.files);
        }
        standaloneInput.value = '';
    }
});

document.addEventListener('paste', (event) => {
    if (!event.clipboardData) return;

    const textarea = event.target.closest('[data-markdown-textarea]');
    const editor = textarea?.closest('[data-markdown-editor][data-doc-image-upload-url]');
    if (editor) {
        const imageFiles = extractDroppedFiles(event.clipboardData).filter(isImageFile);
        if (imageFiles.length > 0) {
            event.preventDefault();
            uploadDocImages(editor, imageFiles);
        }
        return;
    }

    const standaloneDropzone = document.querySelector('[data-standalone-dropzone]');
    if (standaloneDropzone) {
        const imageFiles = extractDroppedFiles(event.clipboardData).filter(isImageFile);
        if (imageFiles.length > 0) {
            event.preventDefault();
            uploadStandaloneDocImages(standaloneDropzone, imageFiles);
        }
    }
});

let activeDropzone = null;

function setDropzoneActive(dropzone, active) {
    if (!dropzone) return;
    dropzone.classList.toggle('ring-2', active);
    dropzone.classList.toggle('ring-blue-500', active);
    dropzone.classList.toggle('border-blue-500', active);
    const overlay = dropzone.querySelector('[data-doc-drop-overlay]');
    if (overlay) {
        overlay.classList.toggle('hidden', !active);
    }
}

function clearActiveDropzone() {
    if (activeDropzone) {
        setDropzoneActive(activeDropzone, false);
        activeDropzone = null;
    }
}

function hasAnyDocDropzoneOnPage() {
    return Boolean(
        document.querySelector('[data-markdown-editor][data-doc-image-upload-url], [data-standalone-dropzone]'),
    );
}

function findDocDropzone(target) {
    const element = target instanceof Element ? target : target?.parentElement;
    if (!element) return null;

    const editorDropzone = element.closest('[data-doc-dropzone]');
    if (editorDropzone?.closest('[data-markdown-editor][data-doc-image-upload-url]')) {
        return editorDropzone;
    }

    return element.closest('[data-standalone-dropzone]');
}

document.addEventListener('dragenter', (event) => {
    const dropzone = findDocDropzone(event.target);
    if (!dropzone || !hasDraggedFiles(event.dataTransfer)) return;

    event.preventDefault();
    if (activeDropzone && activeDropzone !== dropzone) {
        setDropzoneActive(activeDropzone, false);
    }
    activeDropzone = dropzone;
    setDropzoneActive(dropzone, true);
});

document.addEventListener('dragover', (event) => {
    if (!hasDraggedFiles(event.dataTransfer)) return;

    const dropzone = findDocDropzone(event.target);
    if (dropzone) {
        event.preventDefault();
        event.dataTransfer.dropEffect = 'copy';
        if (activeDropzone !== dropzone) {
            clearActiveDropzone();
            activeDropzone = dropzone;
            setDropzoneActive(dropzone, true);
        }
        return;
    }

    // Prevent accidental file navigation when dragging near a documentation dropzone.
    if (hasAnyDocDropzoneOnPage()) {
        event.preventDefault();
        event.dataTransfer.dropEffect = 'none';
        clearActiveDropzone();
    }
});

document.addEventListener('dragleave', (event) => {
    if (!activeDropzone) return;
    const related = event.relatedTarget instanceof Node ? event.relatedTarget : null;
    if (!related || !activeDropzone.contains(related)) {
        clearActiveDropzone();
    }
});

document.addEventListener('dragend', () => {
    clearActiveDropzone();
});

document.addEventListener('drop', (event) => {
    const dropzone = findDocDropzone(event.target) || activeDropzone;
    const files = extractDroppedFiles(event.dataTransfer);

    if (dropzone && files.length > 0) {
        event.preventDefault();
        event.stopPropagation();
        clearActiveDropzone();

        if (dropzone.matches('[data-standalone-dropzone]')) {
            uploadStandaloneDocImages(dropzone, files);
            return;
        }

        const editor = dropzone.closest('[data-markdown-editor][data-doc-image-upload-url]');
        if (editor) {
            uploadDocImages(editor, files);
        }
        return;
    }

    if (files.length > 0 && hasAnyDocDropzoneOnPage()) {
        event.preventDefault();
        clearActiveDropzone();
    }
});
