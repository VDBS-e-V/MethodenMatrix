// Kopiert das vollstaendige, selbst gehostete TinyMCE-Paket (Skins, Icons,
// Themes, Plugins, tinymce.min.js) nach public/tinymce, damit der Editor
// ausschliesslich vom eigenen Server ausgeliefert wird - keine Tiny-Cloud-
// CDN-Abhaengigkeit, kein API-Schluessel, kein "Phone-Home" (siehe
// docs/DECISIONS.md, 2026-12-15, und AGENTS.md: "keine kostenpflichtigen
// externen Dienste", "keine ... CDN-Abhaengigkeit zur Laufzeit"). Laeuft
// automatisch nach jedem `npm install` (siehe package.json-Skript
// "postinstall"); public/tinymce/ selbst ist in .gitignore, da es sich um
// eine reine 1:1-Kopie von node_modules/tinymce handelt.
import fse from 'fs-extra';
import path from 'node:path';

const projectRoot = import.meta.dirname;
const source = path.join(projectRoot, 'node_modules', 'tinymce');
const destination = path.join(projectRoot, 'public', 'tinymce');

fse.emptyDirSync(destination);
fse.copySync(source, destination, { overwrite: true });
