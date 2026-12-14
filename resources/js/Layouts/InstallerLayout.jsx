/**
 * Grundlayout fuer den Browser-Installer (M01.4). Bewusst ohne die
 * normale Navigation (Vereinsportal-Login etc. existieren vor
 * Installationsabschluss noch gar nicht) – nur Titel, Schrittanzeige und
 * zentrierte Karte.
 */
const STEPS = [
    { id: 'secret', label: 'Geheimnis' },
    { id: 'requirements', label: 'Systemprüfung' },
    { id: 'configuration', label: 'Konfiguration' },
    { id: 'migrate', label: 'Migration' },
    { id: 'portal', label: 'Vereinsportal' },
    { id: 'finish', label: 'Fertig' },
];

export default function InstallerLayout({ step, children }) {
    const currentIndex = STEPS.findIndex((s) => s.id === step);

    return (
        <div className="flex min-h-screen flex-col items-center bg-gray-50 px-4 py-10">
            <div className="w-full max-w-xl">
                <div className="flex items-center justify-center gap-3">
                    <img src="/images/brand/vdbs-bildmarke-breit.png" alt="VDBS e. V." className="h-8 w-auto" />
                    <h1 className="border-l border-gray-300 pl-3 text-2xl font-semibold text-gray-900">
                        MethodenMatrix – Installation
                    </h1>
                </div>

                <ol className="mt-6 flex flex-wrap items-center justify-center gap-x-2 gap-y-1 text-xs text-gray-500">
                    {STEPS.map((s, index) => (
                        <li
                            key={s.id}
                            className={
                                index === currentIndex
                                    ? 'font-semibold text-brand'
                                    : index < currentIndex
                                      ? 'text-gray-700'
                                      : 'text-gray-400'
                            }
                        >
                            {index + 1}. {s.label}
                            {index < STEPS.length - 1 && (
                                <span className="mx-1 text-gray-300">→</span>
                            )}
                        </li>
                    ))}
                </ol>

                <div className="mt-8 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    {children}
                </div>
            </div>
        </div>
    );
}
