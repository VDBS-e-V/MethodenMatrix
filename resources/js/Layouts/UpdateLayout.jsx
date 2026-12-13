/**
 * Grundlayout für den Browser-Update-Assistenten (M08). Angelehnt an
 * InstallerLayout.jsx, aber ohne Schrittanzeige (nur zwei Ansichten:
 * Geheimnis-Eingabe und Übersicht, kein mehrstufiger Assistent wie beim
 * Installer).
 */
export default function UpdateLayout({ children }) {
    return (
        <div className="flex min-h-screen flex-col items-center bg-gray-50 px-4 py-10">
            <div className="w-full max-w-3xl">
                <h1 className="text-center text-2xl font-semibold text-gray-900">
                    MethodenMatrix – Update-Assistent
                </h1>

                <div className="mt-8 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    {children}
                </div>
            </div>
        </div>
    );
}
