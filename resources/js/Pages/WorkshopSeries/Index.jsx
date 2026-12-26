import { useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';
import Highlight from '@/Components/Highlight';
import Input from '@/Components/Forms/Input';
import Textarea from '@/Components/Forms/Textarea';
import Button from '@/Components/Forms/Button';
import Alert from '@/Components/Forms/Alert';
import Teaser from '@/Components/Teaser';
import EmptyState from '@/Components/EmptyState';
import { IconPlus } from '@/Components/Forms/icons';

/**
 * F-09 Workshop-Reihen-Übersicht (M04, PROJECT_SPEC.md Abschnitt 10):
 * "Übersicht als Karten mit Name, Beschreibung, Methodenanzahl." Für
 * jede authentifizierte Person lesbar; Anlegen nur für Verwaltungsrollen
 * (serverseitig per `ensureManager()` erzwungen - das Formular hier wird
 * daher nur gezeigt, wenn ein Anlegen tatsächlich möglich ist, erkennbar
 * am geteilten `auth.user.canManage`-Prop).
 *
 * Überarbeitet auf Hinweis des Projektverantwortlichen ("VDBS-Design,
 * UI/UX mehr am Nutzer orientiert", Screenshot der Seite): echte
 * `vdbs-teaser`-Karten (`Teaser.jsx`) statt roher Tailwind-Rahmen; das
 * "Neue Workshop-Reihe"-Formular steht nicht mehr dauerhaft unter der
 * Liste, sondern wird über einen Knopf ein-/ausgeblendet (progressive
 * disclosure - weniger Ablenkung beim üblichen, rein lesenden Besuch,
 * siehe docs/DECISIONS.md); leerer Zustand mit `EmptyState` statt reinem
 * Fließtext; Formular zeigt jetzt auch serverseitige Validierungsfehler
 * (`errors.name`, z. B. doppelter Name) und eine clientseitige
 * Rückmeldung bei leerem Pflichtfeld statt stillem Nichtstun.
 */
export default function WorkshopSeriesIndex({ series }) {
    const { auth, status, errors } = usePage().props;
    const canManage = auth?.user?.canManage ?? false;
    const [showForm, setShowForm] = useState(canManage && series.length === 0);
    const [name, setName] = useState('');
    const [description, setDescription] = useState('');
    const [nameMissing, setNameMissing] = useState(false);

    // Input.jsx leitet kein `ref` an das eigentliche <input>-Element
    // weiter (kein forwardRef) - Fokus daher über die feste, bekannte
    // Feld-ID statt eines Refs; vermeidet eine Änderung an der
    // gemeinsamen Formularkomponente nur für diesen einen Anwendungsfall.
    function focusNameField() {
        window.setTimeout(() => document.getElementById('series-name')?.focus(), 0);
    }

    function openForm() {
        setShowForm(true);
        focusNameField();
    }

    function closeForm() {
        setShowForm(false);
        setName('');
        setDescription('');
        setNameMissing(false);
    }

    function create(event) {
        event.preventDefault();

        if (name.trim() === '') {
            setNameMissing(true);
            focusNameField();
            return;
        }

        router.post('/workshop-reihen', { name, description }, {
            onSuccess: () => {
                setName('');
                setDescription('');
                setNameMissing(false);
                setShowForm(false);
            },
        });
    }

    return (
        <PublicLayout>
            <Head title="Workshop-Reihen" />

            <div className="flex items-start justify-between gap-4">
                <div>
                    <h1 className="inline-block"><Highlight>Workshop-Reihen</Highlight></h1>
                    <p className="mt-1 text-sm text-gray-600">
                        Bündeln mehrere Methoden zu einer thematischen Reihe.
                    </p>
                </div>
                {canManage && !showForm && (
                    <Button variant="secondary" size="s" className="shrink-0" onClick={openForm}>
                        <span className="inline-flex items-center gap-2">
                            <IconPlus width={16} height={16} />
                            Neue Workshop-Reihe
                        </span>
                    </Button>
                )}
            </div>

            {status && (
                <Alert variant="success" className="mt-4">
                    {status}
                </Alert>
            )}

            {series.length === 0 ? (
                <EmptyState
                    className="mt-6"
                    message={
                        canManage
                            ? 'Noch keine Workshop-Reihen angelegt. Lege unten die erste Reihe an.'
                            : 'Noch keine Workshop-Reihen angelegt. Schau später wieder vorbei.'
                    }
                />
            ) : (
                <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {series.map((item) => (
                        <Teaser
                            key={item.id}
                            href={`/workshop-reihen/${item.id}`}
                            title={item.name}
                            text={item.description}
                            category={`${item.methodsCount} ${item.methodsCount === 1 ? 'Methode' : 'Methoden'}`}
                        />
                    ))}
                </div>
            )}

            {canManage && showForm && (
                <form onSubmit={create} className="vdbs-card mt-8 max-w-md">
                    <h2 className="vdbs-card__title text-lg font-semibold text-gray-900">Neue Workshop-Reihe</h2>
                    <div className="vdbs-card__body">
                        <Input
                            name="name"
                            id="series-name"
                            label="Name"
                            value={name}
                            error={nameMissing ? 'Bitte einen Namen eingeben.' : errors?.name}
                            onChange={(event) => {
                                setName(event.target.value);
                                if (nameMissing) {
                                    setNameMissing(false);
                                }
                            }}
                        />
                        <Textarea
                            name="description"
                            id="series-description"
                            label="Beschreibung"
                            optional
                            rows={2}
                            className="mt-3"
                            value={description}
                            onChange={(event) => setDescription(event.target.value)}
                        />
                    </div>
                    <div className="vdbs-card__actions flex gap-2">
                        <Button type="submit" variant="primary">
                            Anlegen
                        </Button>
                        <Button type="button" variant="text" onClick={closeForm}>
                            Abbrechen
                        </Button>
                    </div>
                </form>
            )}
        </PublicLayout>
    );
}
