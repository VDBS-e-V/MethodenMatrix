import { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

/**
 * F-09 Workshop-Reihen-Übersicht (M04, PROJECT_SPEC.md Abschnitt 10):
 * "Übersicht als Karten mit Name, Beschreibung, Methodenanzahl." Für
 * jede authentifizierte Person lesbar; Anlegen nur für Verwaltungsrollen
 * (serverseitig per `ensureManager()` erzwungen - das Formular hier wird
 * daher nur gezeigt, wenn ein Anlegen tatsächlich möglich ist, erkennbar
 * am geteilten `auth.user.canManage`-Prop).
 */
export default function WorkshopSeriesIndex({ series }) {
    const { auth, status } = usePage().props;
    const canManage = auth?.user?.canManage ?? false;
    const [name, setName] = useState('');
    const [description, setDescription] = useState('');

    function create(event) {
        event.preventDefault();

        if (name.trim() === '') {
            return;
        }

        router.post('/workshop-reihen', { name, description }, {
            onSuccess: () => {
                setName('');
                setDescription('');
            },
        });
    }

    return (
        <PublicLayout>
            <Head title="Workshop-Reihen" />

            <h1 className="text-2xl font-semibold text-gray-900">Workshop-Reihen</h1>

            {status && (
                <div className="mt-4 rounded border border-success bg-success-soft px-4 py-3 text-sm text-success">
                    {status}
                </div>
            )}

            {series.length === 0 ? (
                <p className="mt-8 text-sm text-gray-500">Noch keine Workshop-Reihen angelegt.</p>
            ) : (
                <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {series.map((item) => (
                        <Link
                            key={item.id}
                            href={`/workshop-reihen/${item.id}`}
                            className="rounded border border-gray-200 bg-white p-4 hover:border-gray-300 hover:shadow-sm"
                        >
                            <h2 className="font-semibold text-gray-900">{item.name}</h2>
                            {item.description && (
                                <p className="mt-1 line-clamp-2 text-sm text-gray-600">{item.description}</p>
                            )}
                            <p className="mt-3 text-xs text-gray-500">
                                {item.methodsCount} {item.methodsCount === 1 ? 'Methode' : 'Methoden'}
                            </p>
                        </Link>
                    ))}
                </div>
            )}

            {canManage && (
                <form onSubmit={create} className="mt-8 max-w-md rounded border border-gray-200 bg-white p-4">
                    <h2 className="font-semibold text-gray-900">Neue Workshop-Reihe</h2>
                    <div className="mt-3">
                        <label className="block text-sm font-medium text-gray-700" htmlFor="series-name">
                            Name
                        </label>
                        <input
                            id="series-name"
                            type="text"
                            value={name}
                            onChange={(event) => setName(event.target.value)}
                            className="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div className="mt-3">
                        <label className="block text-sm font-medium text-gray-700" htmlFor="series-description">
                            Beschreibung (optional)
                        </label>
                        <textarea
                            id="series-description"
                            value={description}
                            onChange={(event) => setDescription(event.target.value)}
                            rows={2}
                            className="mt-1 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <button
                        type="submit"
                        className="mt-3 rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"
                    >
                        Anlegen
                    </button>
                </form>
            )}
        </PublicLayout>
    );
}
