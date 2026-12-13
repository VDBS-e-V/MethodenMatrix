import { useEffect, useRef } from 'react';
import Quill from 'quill';
import 'quill/dist/quill.snow.css';

/**
 * F-04 Rich-Text-Editor (M03): Grundformatierung, Ueberschriften, Listen,
 * Bilder, Links, Undo/Redo (PROJECT_SPEC.md Abschnitt 5). Quill (BSD-3-
 * Clause, siehe docs/DECISIONS.md) statt des in der Spec nur beispielhaft
 * genannten TinyMCE, dessen Lizenz dort ausdruecklich erst noch zu pruefen
 * war.
 *
 * Bekannte Einschraenkung (siehe docs/PROGRESS.md): Tabellen werden vom
 * Sanitizer serverseitig erlaubt und beim Import/Einfuegen korrekt
 * dargestellt, aber der Editor bietet (noch) keinen eigenen
 * Toolbar-Button zum WYSIWYG-Einfuegen neuer Tabellen - Quills
 * Tabellenunterstuetzung ist experimentell und wird hier bewusst
 * zurueckgestellt statt unausgereift auszuliefern.
 *
 * HTML wird ausschliesslich serverseitig bereinigt
 * (HtmlSanitizerService); dieser Editor erzeugt lediglich den Rohtext fuer
 * den Server, es findet keine clientseitige Sicherheitspruefung statt.
 */
export default function RichTextEditor({ value, onChange, uploadUrl, disabled = false }) {
    const containerRef = useRef(null);
    const quillRef = useRef(null);
    const onChangeRef = useRef(onChange);
    onChangeRef.current = onChange;

    useEffect(() => {
        const quill = new Quill(containerRef.current, {
            theme: 'snow',
            readOnly: disabled,
            // CVE-2025-15056 / GHSA-v3m3-f69x-jf25 (siehe docs/DECISIONS.md):
            // die 'formula'- und 'video'-Blots von Quill 2.0.3 geben beim
            // HTML-Export ungeschuetzte, nutzersteuerbare Werte zurueck
            // (XSS) - es gibt bislang keine gepatchte Version. Da weder
            // Toolbar noch Pflichtenheft diese Formate verlangen, werden
            // sie hier per Allowlist vollstaendig deaktiviert (auch fuer
            // Zwischenablage-Einfuegungen, nicht nur die Toolbar), statt
            // nur den Toolbar-Button wegzulassen.
            formats: ['header', 'bold', 'italic', 'underline', 'list', 'link', 'image'],
            modules: {
                toolbar: {
                    container: [
                        [{ header: [2, 3, 4, false] }],
                        ['bold', 'italic', 'underline'],
                        [{ list: 'ordered' }, { list: 'bullet' }],
                        ['link', 'image'],
                        ['clean'],
                    ],
                    handlers: {
                        image: () => imageHandler(quill, uploadUrl),
                    },
                },
                history: { delay: 500, maxStack: 100, userOnly: true },
            },
        });

        if (value) {
            quill.clipboard.dangerouslyPasteHTML(value);
        }

        quill.on('text-change', () => {
            onChangeRef.current(quill.root.innerHTML === '<p><br></p>' ? '' : quill.root.innerHTML);
        });

        quillRef.current = quill;

        return () => {
            quillRef.current = null;
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    return <div ref={containerRef} className="min-h-[10rem] bg-white" />;
}

function imageHandler(quill, uploadUrl) {
    const input = document.createElement('input');
    input.setAttribute('type', 'file');
    input.setAttribute('accept', 'image/*');
    input.click();

    input.onchange = async () => {
        const file = input.files?.[0];
        if (!file) return;

        const formData = new FormData();
        formData.append('image', file);
        formData.append(
            '_token',
            document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
        );

        const response = await fetch(uploadUrl, { method: 'POST', body: formData });
        if (!response.ok) {
            // eslint-disable-next-line no-alert
            window.alert('Bild-Upload fehlgeschlagen.');
            return;
        }

        const { url } = await response.json();
        const range = quill.getSelection(true);
        quill.insertEmbed(range.index, 'image', url, 'user');
        quill.setSelection(range.index + 1);
    };
}
