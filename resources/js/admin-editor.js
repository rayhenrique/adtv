import { Editor, Extension, textblockTypeInputRule } from '@tiptap/core';
import Placeholder from '@tiptap/extension-placeholder';
import StarterKit from '@tiptap/starter-kit';
import { marked } from 'marked';

const MARKDOWN_HINT_REGEX = /(?:^|\n)\s{0,3}(?:#{1,6}\s+\S|>\s+\S|(?:[-*+]|\d+\.)\s+\S)|\*\*[^*\n]+\*\*|__[^_\n]+__|(?<!\*)\*[^*\n]+\*(?!\*)|\[[^\]]+\]\(https?:\/\/[^)\s]+\)/;
const HTML_TAG_REGEX = /<\/?[a-z][a-z0-9]*(?:\s[^>]*)?\/?>/i;
const ALLOWED_LINK_PROTOCOLS = ['http:', 'https:', 'mailto:', 'tel:'];

const SingleHashHeading = Extension.create({
    name: 'singleHashHeading',
    addInputRules() {
        const headingType = this.editor.schema.nodes.heading;
        if (!headingType) {
            return [];
        }

        return [
            textblockTypeInputRule({
                find: /^#\s$/,
                type: headingType,
                getAttributes: () => ({ level: 2 }),
            }),
        ];
    },
});

function isSafeLinkUrl(rawUrl) {
    if (!rawUrl || typeof rawUrl !== 'string') {
        return false;
    }

    const trimmed = rawUrl.trim();
    if (trimmed === '' || trimmed.startsWith('#') || trimmed.startsWith('/')) {
        return trimmed !== '';
    }

    try {
        const parsed = trimmed.includes(':') ? new URL(trimmed) : new URL(`https://${trimmed}`);
        return ALLOWED_LINK_PROTOCOLS.includes(parsed.protocol);
    } catch {
        return false;
    }
}

function normalizeLinkUrl(rawUrl) {
    const trimmed = String(rawUrl ?? '').trim();
    if (trimmed === '') {
        return '';
    }

    if (trimmed.startsWith('/') || trimmed.startsWith('#') || /^[a-z][a-z0-9+.-]*:/i.test(trimmed)) {
        return trimmed;
    }

    return `https://${trimmed}`;
}

function cleanHtmlForEditor(rawHtml) {
    if (!rawHtml || typeof rawHtml !== 'string') {
        return '';
    }

    const doc = new DOMParser().parseFromString(rawHtml, 'text/html');

    // Remove elementos perigosos ou lixo de estilo do Word/Google Docs
    doc.querySelectorAll('script, style, meta, link, object, embed, form, input, button, iframe').forEach((el) => el.remove());

    // Desembrulha <b> artificial usado pelo Google Docs com font-weight:normal
    doc.querySelectorAll('b').forEach((el) => {
        const style = (el.getAttribute('style') || '').toLowerCase().replace(/\s+/g, '');
        if (style.includes('font-weight:normal') || style.includes('font-weight:400') || el.id.startsWith('docs-internal-guid-')) {
            el.replaceWith(...el.childNodes);
        }
    });

    // Normaliza cabeçalhos fora de H2/H3 para manter a hierarquia editorial do portal
    const replaceTag = (selector, newTag) => {
        doc.querySelectorAll(selector).forEach((el) => {
            const replacement = doc.createElement(newTag);
            replacement.innerHTML = el.innerHTML;
            el.replaceWith(replacement);
        });
    };

    replaceTag('h1', 'h2');
    replaceTag('h4, h5, h6', 'h3');

    // Sanitiza atributos de links e remove event handlers (on*)
    doc.querySelectorAll('*').forEach((el) => {
        Array.from(el.attributes).forEach((attr) => {
            const name = attr.name.toLowerCase();
            if (name.startsWith('on') || name === 'style' || name === 'class' || name === 'id') {
                el.removeAttribute(attr.name);
            }
        });

        if (el.tagName === 'A') {
            const href = el.getAttribute('href') || '';
            if (!isSafeLinkUrl(href)) {
                el.replaceWith(...el.childNodes);
            } else {
                el.setAttribute('href', normalizeLinkUrl(href));
                if (/^https?:\/\//i.test(el.getAttribute('href') || '')) {
                    el.setAttribute('target', '_blank');
                    el.setAttribute('rel', 'noopener noreferrer');
                }
            }
        }
    });

    return doc.body.innerHTML.trim();
}

function looksLikePureMarkdown(text) {
    if (!text || typeof text !== 'string') {
        return false;
    }

    const trimmed = text.trim();
    if (trimmed === '' || HTML_TAG_REGEX.test(trimmed)) {
        return false;
    }

    return MARKDOWN_HINT_REGEX.test(trimmed);
}

function markdownToCleanHtml(rawText) {
    if (!rawText || typeof rawText !== 'string') {
        return '';
    }

    const trimmed = rawText.trim();
    if (trimmed === '') {
        return '';
    }

    const parsed = marked.parse(trimmed, {
        gfm: true,
        breaks: true,
    });

    return cleanHtmlForEditor(typeof parsed === 'string' ? parsed : '');
}

function prepareInitialContent(rawContent) {
    if (!rawContent || typeof rawContent !== 'string') {
        return '';
    }

    const trimmed = rawContent.trim();
    if (trimmed === '' || trimmed === '<p></p>') {
        return '';
    }

    if (looksLikePureMarkdown(trimmed)) {
        return markdownToCleanHtml(trimmed);
    }

    return trimmed;
}

function mountPostRichEditor(element, options = {}) {
    let editor = null;

    editor = new Editor({
        element,
        content: prepareInitialContent(options.initialContent ?? ''),
        extensions: [
            StarterKit.configure({
                heading: {
                    levels: [2, 3],
                },
                code: false,
                codeBlock: false,
                strike: false,
                underline: false,
                horizontalRule: false,
                link: {
                    openOnClick: false,
                    autolink: true,
                    defaultProtocol: 'https',
                    HTMLAttributes: {
                        target: '_blank',
                        rel: 'noopener noreferrer',
                    },
                    isAllowedUri: (url) => isSafeLinkUrl(url),
                },
            }),
            SingleHashHeading,
            Placeholder.configure({
                placeholder: options.placeholder ?? 'Escreva o conteúdo da publicação aqui...',
            }),
        ],
        editorProps: {
            attributes: {
                class: 'prose-editorial focus:outline-none min-h-[280px] px-4 py-3.5 text-sm leading-relaxed text-ink-900',
                'aria-label': 'Conteúdo da publicação',
            },
            transformPastedHTML(html) {
                return cleanHtmlForEditor(html);
            },
            handlePaste(_view, event) {
                const html = event.clipboardData?.getData('text/html') ?? '';
                const plainText = event.clipboardData?.getData('text/plain') ?? '';

                if (!html && looksLikePureMarkdown(plainText)) {
                    event.preventDefault();
                    const converted = markdownToCleanHtml(plainText);
                    if (converted !== '') {
                        editor.commands.insertContent(converted);
                    }
                    return true;
                }

                return false;
            },
        },
        onUpdate({ editor: current }) {
            if (typeof options.onUpdate === 'function') {
                options.onUpdate(current.isEmpty ? '' : current.getHTML());
            }
        },
        onTransaction({ editor: current }) {
            if (typeof options.onStateChange === 'function') {
                options.onStateChange(current);
            }
        },
        onSelectionUpdate({ editor: current }) {
            if (typeof options.onStateChange === 'function') {
                options.onStateChange(current);
            }
        },
    });

    if (typeof options.onStateChange === 'function') {
        options.onStateChange(editor);
    }

    if (typeof options.onUpdate === 'function') {
        options.onUpdate(editor.isEmpty ? '' : editor.getHTML());
    }

    return editor;
}

window.PostRichEditor = {
    mount: mountPostRichEditor,
    markdownToCleanHtml,
    cleanHtml: cleanHtmlForEditor,
    normalizeLinkUrl,
    isSafeLinkUrl,
};

window.dispatchEvent(new CustomEvent('post-rich-editor:ready'));
