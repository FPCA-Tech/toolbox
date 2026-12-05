function escapeHtml(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function sanitizeUrl(rawUrl) {
    const trimmed = rawUrl.trim();
    if (trimmed === '') {
        return null;
    }

    if (/^(?:https?:\/\/|mailto:|\/(?!\/)|#)/i.test(trimmed)) {
        return trimmed;
    }

    return null;
}

function sanitizeImageUrl(rawUrl) {
    const trimmed = rawUrl.trim();
    if (trimmed === '') {
        return null;
    }

    if (/^(?:https?:\/\/|\/(?!\/))/i.test(trimmed)) {
        return trimmed;
    }

    return null;
}

function buildImageTag(rawUrl, altText) {
    const safeUrl = sanitizeImageUrl(rawUrl);
    if (!safeUrl) {
        return altText;
    }

    return `<img src="${escapeHtml(safeUrl)}" alt="${altText}" loading="lazy">`;
}

function buildLinkTag(rawUrl, labelHtml) {
    const safeUrl = sanitizeUrl(rawUrl);
    if (!safeUrl) {
        return labelHtml;
    }

    const isExternal = /^https?:\/\//i.test(safeUrl);
    const attrs = isExternal ? ' target="_blank" rel="noopener noreferrer"' : '';

    return `<a href="${escapeHtml(safeUrl)}"${attrs}>${labelHtml}</a>`;
}

function renderInlineMarkdown(text) {
    const tokens = [];
    const stash = (html) => {
        const key = `\u0000T${tokens.length}\u0000`;
        tokens.push(html);
        return key;
    };

    // 1. Preserve inline code spans before escaping/formatting.
    let result = text.replace(/`([^`\n]+)`/g, (_, code) => stash(`<code>${escapeHtml(code)}</code>`));

    // 2. Escape raw HTML in the remaining text.
    result = escapeHtml(result);

    // 3. Markdown images: ![alt](url)
    result = result.replace(/!\[([^\]]*)\]\(([^)\s]+)\)/g, (_, alt, url) => {
        return stash(buildImageTag(url, alt));
    });

    // 4. Markdown links: [label](url)
    result = result.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (_, label, url) => {
        const formattedLabel = formatEmphasis(label);
        return stash(buildLinkTag(url, formattedLabel));
    });

    // 5. Bare autolinks: https://... or http://...
    result = result.replace(/(https?:\/\/[^\s<]+)/g, (match) => {
        const cleaned = match.replace(/[.,;:!?)]+$/, '');
        const trailing = match.slice(cleaned.length);
        return `${stash(buildLinkTag(cleaned, cleaned))}${trailing}`;
    });

    // 5. Bold, italic, strikethrough.
    result = formatEmphasis(result);

    // 6. Restore stashed inline HTML tokens.
    return result.replace(/\u0000T(\d+)\u0000/g, (_, index) => tokens[Number(index)] ?? '');
}

function formatEmphasis(text) {
    return text
        .replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>')
        .replace(/(^|[^\w])__([^_\n]+)__(?=[^\w]|$)/g, '$1<strong>$2</strong>')
        .replace(/~~([^~\n]+)~~/g, '<del>$1</del>')
        .replace(/\*([^*\n]+)\*/g, '<em>$1</em>')
        .replace(/(^|[^\w])_([^_\n]+)_(?=[^\w]|$)/g, '$1<em>$2</em>');
}

function isTableSeparator(line) {
    return /^\s*\|?\s*:?-{3,}:?\s*(?:\|\s*:?-{3,}:?\s*)+\|?\s*$/.test(line);
}

function parseTableCells(line) {
    return line
        .trim()
        .replace(/^\|/, '')
        .replace(/\|$/, '')
        .split('|')
        .map((cell) => cell.trim());
}

function isBlockStarter(lines, index) {
    const line = lines[index];
    if (line === undefined) return false;
    const trimmed = line.trim();
    if (trimmed === '') return true;
    if (/^```/.test(trimmed)) return true;
    if (/^#{1,6}\s+/.test(trimmed)) return true;
    if (/^(?:\*{3,}|-{3,}|_{3,})$/.test(trimmed)) return true;
    if (/^>\s?/.test(trimmed)) return true;
    if (/^\s*[-*+]\s+/.test(line)) return true;
    if (/^\s*\d+\.\s+/.test(line)) return true;
    if (line.includes('|') && lines[index + 1] !== undefined && isTableSeparator(lines[index + 1])) {
        return true;
    }

    return false;
}

export function renderMarkdownToHtml(markdown) {
    if (typeof markdown !== 'string' || markdown.trim() === '') {
        return '';
    }

    const lines = markdown.replace(/\r\n?/g, '\n').split('\n');
    const blocks = [];
    let i = 0;

    while (i < lines.length) {
        const line = lines[i];
        const trimmed = line.trim();

        if (trimmed === '') {
            i++;
            continue;
        }

        // Fenced code block
        if (/^```/.test(trimmed)) {
            const codeLines = [];
            i++;
            while (i < lines.length && !/^```/.test(lines[i].trim())) {
                codeLines.push(lines[i]);
                i++;
            }
            if (i < lines.length) {
                i++;
            }
            blocks.push(`<pre><code>${escapeHtml(codeLines.join('\n'))}</code></pre>`);
            continue;
        }

        // Heading
        const headingMatch = trimmed.match(/^(#{1,6})\s+(.+)$/);
        if (headingMatch) {
            const level = headingMatch[1].length;
            blocks.push(`<h${level}>${renderInlineMarkdown(headingMatch[2])}</h${level}>`);
            i++;
            continue;
        }

        // Horizontal rule
        if (/^(?:\*{3,}|-{3,}|_{3,})$/.test(trimmed)) {
            blocks.push('<hr>');
            i++;
            continue;
        }

        // Blockquote
        if (/^>\s?/.test(trimmed)) {
            const quoteLines = [];
            while (i < lines.length && /^>\s?/.test(lines[i].trim())) {
                quoteLines.push(lines[i].trim().replace(/^>\s?/, ''));
                i++;
            }
            blocks.push(`<blockquote>${renderMarkdownToHtml(quoteLines.join('\n'))}</blockquote>`);
            continue;
        }

        // GFM Table
        if (line.includes('|') && lines[i + 1] !== undefined && isTableSeparator(lines[i + 1])) {
            const headers = parseTableCells(line);
            i += 2;
            const rows = [];
            while (i < lines.length && lines[i].trim() !== '' && lines[i].includes('|')) {
                rows.push(parseTableCells(lines[i]));
                i++;
            }

            const thead = `<thead><tr>${headers.map((h) => `<th>${renderInlineMarkdown(h)}</th>`).join('')}</tr></thead>`;
            const tbody = rows.length
                ? `<tbody>${rows
                      .map(
                          (row) =>
                              `<tr>${headers
                                  .map((_, colIdx) => `<td>${renderInlineMarkdown(row[colIdx] ?? '')}</td>`)
                                  .join('')}</tr>`,
                      )
                      .join('')}</tbody>`
                : '';

            blocks.push(`<table>${thead}${tbody}</table>`);
            continue;
        }

        // Unordered list / GFM task list
        if (/^\s*[-*+]\s+/.test(line)) {
            const items = [];
            while (i < lines.length && /^\s*[-*+]\s+/.test(lines[i])) {
                const rawItem = lines[i].replace(/^\s*[-*+]\s+/, '');
                const taskMatch = rawItem.match(/^\[([ xX])\]\s*(.*)$/);
                if (taskMatch) {
                    const checkedAttr = taskMatch[1].toLowerCase() === 'x' ? ' checked=""' : '';
                    items.push(
                        `<li><input${checkedAttr} disabled="" type="checkbox"> ${renderInlineMarkdown(taskMatch[2])}</li>`,
                    );
                } else {
                    items.push(`<li>${renderInlineMarkdown(rawItem)}</li>`);
                }
                i++;
            }
            blocks.push(`<ul>${items.join('')}</ul>`);
            continue;
        }

        // Ordered list
        if (/^\s*\d+\.\s+/.test(line)) {
            const items = [];
            while (i < lines.length && /^\s*\d+\.\s+/.test(lines[i])) {
                const rawItem = lines[i].replace(/^\s*\d+\.\s+/, '');
                items.push(`<li>${renderInlineMarkdown(rawItem)}</li>`);
                i++;
            }
            blocks.push(`<ol>${items.join('')}</ol>`);
            continue;
        }

        // Paragraph with soft line breaks
        const paraLines = [];
        while (i < lines.length && !isBlockStarter(lines, i)) {
            paraLines.push(renderInlineMarkdown(lines[i]));
            i++;
        }
        blocks.push(`<p>${paraLines.join('<br>\n')}</p>`);
    }

    return blocks.join('\n');
}
