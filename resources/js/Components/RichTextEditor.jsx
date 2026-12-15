import { useRef } from 'react';
import { Editor } from '@tinymce/tinymce-react';

/**
 * F-04 Rich-Text-Editor (M03): Grundformatierung, Ueberschriften, Listen,
 * Tabellen, Bilder, Links, Undo/Redo (PROJECT_SPEC.md Abschnitt 5).
 *
 * TinyMCE (GPLv2+, selbst gehostet) statt des zuvor verwendeten Quill:
 * Quill@2.0.3 war von einer ungepatchten XSS-Schwachstelle betroffen
 * (GHSA-v3m3-f69x-jf25, "Patched versions: None") und wurde auf
 * ausdruecklichen Wunsch des Projektverantwortlichen ersetzt (siehe
 * docs/DECISIONS.md, 2026-12-15). Damit entfaellt auch die bisherige
 * CI-Gate-Ausnahme fuer diese eine GHSA-ID.
 *
 * Selbst gehostet (`postinstall-tinymce.js` kopiert node_modules/tinymce
 * nach public/tinymce, `tinymceScriptSrc`/`licenseKey="gpl"` statt Tiny
 * Cloud) - keine kostenpflichtigen externen Dienste, kein API-Schluessel,
 * keine CDN-Abhaengigkeit zur Laufzeit (AGENTS.md-Leitplanken).
 *
 * Tabellen sind jetzt Teil der Toolbar: Der Sanitizer
 * (HtmlSanitizerService) erlaubt table/thead/tbody/tr/th/td bereits seit
 * M03 (urspruenglich nur fuer Import-Inhalte gedacht), Quill bot dafuer
 * aber nie einen eigenen Toolbar-Button (siehe bisherige bekannte
 * Einschraenkung in docs/PROGRESS.md) - TinyMCEs `table`-Plugin schliesst
 * diese Luecke, ohne dass der Sanitizer angepasst werden musste.
 *
 * HTML wird weiterhin ausschliesslich serverseitig bereinigt
 * (HtmlSanitizerService); dieser Editor erzeugt lediglich den Rohtext fuer
 * den Server, es findet keine clientseitige Sicherheitspruefung statt.
 * `value` wird nur als Startinhalt verwendet (nicht fortlaufend
 * kontrolliert), analog zum bisherigen Verhalten mit
 * `quill.clipboard.dangerouslyPasteHTML()`.
 */
export default function RichTextEditor({ value, onChange, uploadUrl, disabled = false }) {
    const editorRef = useRef(null);

    return (
        <Editor
            licenseKey="gpl"
            tinymceScriptSrc="/tinymce/tinymce.min.js"
            disabled={disabled}
            initialValue={value || ''}
            onInit={(_evt, editor) => {
                editorRef.current = editor;
            }}
            onEditorChange={(html) => onChange(isEmptyContent(html) ? '' : html)}
            init={{
                height: 280,
                menubar: false,
                statusbar: false,
                branding: false,
                promotion: false,
                plugins: 'lists link image table',
                toolbar:
                    'blocks | bold italic underline | bullist numlist | link image table | removeformat | undo redo',
                // Nur die vom Sanitizer erlaubten Ueberschriften-Ebenen
                // anbieten (h1 ist dem Methodentitel vorbehalten, siehe
                // HtmlSanitizerService::blockElement('h1')).
                block_formats: 'Absatz=p; Überschrift 2=h2; Überschrift 3=h3; Überschrift 4=h4',
                images_upload_handler: (blobInfo) => uploadImage(blobInfo, uploadUrl),
            }}
        />
    );
}

function isEmptyContent(html) {
    return html === '' || html === '<p></p>' || html === '<p><br></p>' || html === '<p>&nbsp;</p>';
}

async function uploadImage(blobInfo, uploadUrl) {
    const formData = new FormData();
    formData.append('image', blobInfo.blob(), blobInfo.filename());
    formData.append(
        '_token',
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
    );

    const response = await fetch(uploadUrl, { method: 'POST', body: formData });
    if (!response.ok) {
        throw new Error('Bild-Upload fehlgeschlagen.');
    }

    const { url } = await response.json();
    return url;
}
