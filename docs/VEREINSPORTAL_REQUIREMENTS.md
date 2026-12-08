# VEREINSPORTAL_REQUIREMENTS.md – Entwicklungsauftrag Vereinsportal

Eigenständiger Entwicklungsauftrag für das bestehende Vereinsportal, mit
demselben KI-Agenten und getrennten Repository-Freigaben.

Repository: https://github.com/VDBS-e-V/vereinsportal

## Ausgangslage und Grenzen der Prüfung

Quellcode und Dokumentation im Repository wurden im Gespräch lesend
geprüft. Das vorhandene SSO basiert auf Laravel Passport und OpenID
Connect (Authorization Code mit PKCE S256, RS256-ID-Token, stabile UUID in
`sub`, `roles`/`groups`). Anbindungen und erlaubte Rollen lassen sich
administrieren. Userinfo liefert aktive Rollen und prüft aktive Konten.
Der aktuelle Logout widerruft nach Codeprüfung sämtliche Tokens des Kontos
und beendet die Portalsitzung. Qualifikationen sind nicht im
OIDC-Claim-Angebot enthalten.

Eine Qualifikationsverwaltung wurde bei der Code-Suche nicht gefunden; das
ist kein Beweis, dass sie in keinem Branch oder in der produktiven
Installation existiert. Die produktive Installation wurde nicht getestet.
Vor Änderungen aktuellen Branch, Tests und vorhandene Module erneut
prüfen; vorhandene Funktionen wiederverwenden. Keine Änderung wurde im
Rahmen der Planung vorgenommen.

## VP-01 – Qualifikationsverwaltung (Muss)

Falls nicht bereits vorhanden, zentrale Qualifikationsliste schaffen:
stabile UUID, Name, optionale Beschreibung, aktiv/inaktiv. Zuweisung und
Entzug für Teamende, Anzeige im Personenprofil, Vergabedatum und
vergebende Person (Vorschlag). Berechtigungen zur Pflege nach bestehendem
Governance-Modell festlegen und Änderungen protokollieren. Qualifikationen
sind weder Rollen noch Inhaltsrechte. Deaktivierte/entzogene
Qualifikationen nicht mehr als aktiv ausliefern; stabile IDs bei
Umbenennung. Gültigkeitszeiträume/Nachweise optional später. Keine zweite
Stammdatenverwaltung in MethodenMatrix.

**Abnahme:** berechtigte Person kann Qualifikation anlegen, einer Person
zuweisen und entziehen; UUID bleibt stabil; keine unberechtigte Zuweisung;
Rollen bleiben unverändert.

## VP-02 – Qualifikationen an Anwendungen übertragen (Muss)

Neue Scopes `qualifications` (eigene aktive Qualifikationen) und
`qualifications.catalog.read` (Katalog lesen) in Discovery,
Scope-Konfiguration, Einwilligungs-/Clientregeln aufnehmen. Userinfo
liefert nur aktive eigene Qualifikationen, stabile IDs und Namen, leere
Liste wenn keine. Neuer Endpunkt `GET /api/v1/qualifications` für den
Katalog: gültiges benutzergebundenes Bearer-Token, zugelassener Client,
Katalog-Scope und aktuell mindestens eine Verwaltungsrolle
`administration`, `coordination` oder `education_coordination`
erforderlich. Keine personenbezogenen Zuordnungen oder Nachweise.
Bestehende Clients ohne neue Scopes bleiben unverändert.

**Abnahme:** Zuordnung und Entzug beim nächsten autorisierten Abruf
sichtbar; fehlender Scope gibt keine Qualifikationsdaten. Katalog
verweigert fehlenden Scope, fehlende Verwaltungsrolle, gesperrtes Konto
oder Client. Keine Freigabe allein über Client-Credentials. Vertrag und
Beispiele dokumentiert.

## VP-03 – Zentrale selektive Abmeldung (Muss)

Bestehenden globalen Logout nicht unbesehen ersetzen. Gewünschten
zentralen Abmeldeablauf ergänzen: auslösende App (MethodenMatrix)
vorausgewählt, weitere verbundene Anwendungen und ggf. Vereinsportal
auswählbar. Nutzerbestätigung und CSRF-Schutz; kein zustandsändernder GET
ohne geeignete Absicherung. Nur Tokens/Sitzungen der ausgewählten
Anwendungen im definierten Umfang widerrufen, nicht ungewollt andere
Anwendungen oder Geräte. Portal-Websitzung nur beenden, wenn ausgewählt.

MethodenMatrix lokale Sitzung beenden, auch bei Abbruch/Fehler gemäß
abgestimmter Semantik; keine automatische erneute Anmeldung direkt nach
Logout. Rückleitung nur an exakt registrierte erlaubte Adressen; Vorgang
an authentifizierte Identität und Client binden. Umfang „alle Geräte"
versus „aktuelle Sitzung" ausdrücklich entscheiden. Für andere Clients
prüfen, ob Tokenwiderruf genügt oder Back-Channel-Logout nötig ist; keine
globale Wirksamkeit behaupten, ohne Clients zu testen.

**Abnahme:** MethodenMatrix-only-Abmeldung beendet den
MethodenMatrix-Zugriff, Portal und nicht ausgewählte Apps bleiben gemäß
Vertrag angemeldet; alle ausgewählten Apps verlieren Zugriff; keine
fremden Tokens werden widerrufen. Bestehender globaler Logout bleibt
kompatibel bzw. erhält dokumentierte Migration.

## VP-04 – Zentrale Sitzungssteuerung (Muss)

Portal-Web-Sitzungsversion und OAuth-Sitzungen konsistent koppeln.
Zentrale Inaktivitäts-/Ablaufregeln, Kontosperrung, Rollenentzug, Widerruf
von Clientfreigaben, Passwort-/Sicherheitsereignisse müssen für
MethodenMatrix wirksam sein. Prüfen, ob Userinfo und Token-Refresh die
aktuellen erlaubten Clientrollen und Sitzungszustände prüfen; im
betrachteten Guard erfolgt Rollenprüfung vor Autorisierung, nicht sichtbar
in Userinfo selbst. Änderungen am Client/Benutzer müssen nicht bis zum
Ablauf alter Tokens unwirksam bleiben.

Bei nicht mehr gültiger Sitzung/Clientfreigabe geeignete 401/403 liefern;
Token-Erneuerung darf entzogene Rechte nicht wiederherstellen.
Sitzungszuordnung und Tokenfamilien sauber definieren. Keine eigene, davon
abweichende Inaktivitätsvorgabe in MethodenMatrix.

**Abnahme:** nach Rollenentzug, Sperrung, Widerruf und zentralem
Sitzungsende kein geschützter Zugriff beim nächsten Abruf; Refresh
verhindert Wiederbelebung. Separate normale Anmeldungen bleiben bei
selektiver Abmeldung gemäß Vertrag erhalten.

## VP-05 – SSO-Qualität und Regressionen (Muss vor M02-Abnahme)

Im zuvor geprüften `IdTokenResponse`/`GuardAuthorization` wird Nonce im
Cache nach Client-ID und Benutzer-ID adressiert; parallele Anmeldevorgänge
können sich überschreiben. Diese fehleranfällige Zuordnung vor M02
korrigieren; eine tatsächliche Ausnutzbarkeit ist nicht nachgewiesen.
Nonce pro Autorisierungsvorgang sicher an den ausgestellten Code binden,
atomar und einmalig bei Code-Einlösung verwenden; abgelaufene Vorgänge
bereinigen. Client prüft `state`, PKCE und erwartete Nonce; fehlende oder
falsche Nonce bei initialer Anmeldung ablehnen. `auth_time` muss die
ursprüngliche Authentifizierung abbilden, auch bei Refresh; Refresh darf
keine fremde Nonce verbrauchen. Exakte Redirect- und
Logout-URL-Validierung, Token-/Clientprüfung, Scope-Einschränkung und
Schlüsselverwaltung testen.

Userinfo ist im zuvor geprüften Stand mit `throttle:120,1` versehen. Vor
M02 tatsächlichen Limiter-Schlüssel und Cache-Treiber prüfen; nicht
pauschal einen gemeinsamen IP-Bucket unterstellen. Benannten Limiter nach
verifizierter Client-ID plus Benutzer-ID einsetzen, ergänzt um
aggregierte Client-/Dienstgrenzen und geeigneten Schutz
unauthentifizierter Anfragen. Keine Identitäten aus ungeprüften Headern.
MethodenMatrix ruft Userinfo regulär einmal je geschützter
Backend-Anfrage ab (kontrollierte Token-Erneuerung ausgenommen); nur
anfrageinterne Wiederverwendung. Keine Rollen-/Sitzungs-Caches über
Anfragen hinweg. Unnötige Requests reduzieren und parallele
Token-Erneuerung koordinieren. Grenzwerte auf STRATO anhand realistischer
Last festlegen; bestehende Clients nicht brechen.

**Abnahme vor M02:** parallele Logins mit getrennten Nonces,
falsche/fehlende Nonce, Code-Replay, abgelaufene/gesperrte Tokens, falsche
Redirects, Rollenentzug, Refresh und Rate-Limit-Szenarien automatisiert
getestet; reale Lasttests und Portal-Regressionstests bestanden. **Ohne
diese Nachweise keine M02-Freigabe.**

## VP-06 – Clientregistrierung (Muss)

Über vorhandene Admin-Anbindungen zwei vertrauliche Clients
(Test/Produktion) mit exakter HTTPS-Callback- und Abmelde-Rückleitung
registrieren. PKCE S256; erlaubte Scopes `openid profile roles
qualifications` sowie `qualifications.catalog.read` ausschließlich für
Verwaltungsberechtigte. Client und Rolle beim Scope-Grant und beim
Katalogabruf prüfen; bei Rollenaufstieg ggf. erneute Autorisierung, bei
Entzug sofort sperren. Nur interne Rollen `administration`,
`coordination`, `education_coordination`, `team` erlauben. Zustimmung
gemäß bestehender interner Portalregelung; Secrets nur serverseitig und
getrennt je Umgebung. Keine Zugangsdaten in Git oder Dokumentation.
Basis-URL und Schnittstellenvertrag übergeben.

**Abnahme:** reale Testclients nutzbar; nicht zugelassene Rollen und
falsche Callback-URLs abgelehnt; getrennte Umgebungen.

## Entwicklungsorganisation

Derselbe KI-Agent arbeitet in beiden Repositories, aber pro Repository mit
eigenem Feature-Branch, PR, Tests, Changelog und Freigabe. Keine
Änderungen ohne freigegebenen Arbeitsauftrag. M01 der MethodenMatrix kann
parallel erfolgen; M02 erfordert die freigegebenen, real verfügbaren
Schnittstellen. Keine Kopplung über direkte Zugriffe auf die
Portal-Datenbank. SSO-Vertrag gemeinsam aktualisieren (siehe
[SSO_CONTRACT.md](SSO_CONTRACT.md)).

## Geprüfte Quellcode-Referenzen

- [SSO-Anbindungsdokumentation](https://github.com/VDBS-e-V/vereinsportal/blob/main/docs/72_SSO_ANBINDUNG.md)
- [OIDC-Claims und Rollen](https://github.com/VDBS-e-V/vereinsportal/blob/main/app/Modules/Sso/Services/OidcClaims.php)
- [OIDC-Controller](https://github.com/VDBS-e-V/vereinsportal/blob/main/app/Modules/Sso/Http/Controllers/OidcController.php)
- [SSO-Routen](https://github.com/VDBS-e-V/vereinsportal/blob/main/app/Modules/Sso/Http/routes.php)
- [Autorisierungs-Middleware](https://github.com/VDBS-e-V/vereinsportal/blob/main/app/Modules/Sso/Http/Middleware/GuardAuthorization.php)
- [ID-Token-Ausgabe](https://github.com/VDBS-e-V/vereinsportal/blob/main/app/Modules/Sso/Support/IdTokenResponse.php)
- [Konten und Sitzungsversion](https://github.com/VDBS-e-V/vereinsportal/blob/main/docs/39_KONTO.md)
