# Schutz temporärer Zahlungsbuchungen

Ab Version 3.11.8 gehören neue Hobex-Z-Buchungen über `pay_owner` zur
Browsersitzung. Der Wert ist ein Hash aus serverseitiger Sitzungs-ID und
Domain-Präfix. Eine vom Browser übermittelte Buchungs-ID allein erlaubt weder
Zahlungsstart noch Löschung. Die Zuordnung bleibt auch erhalten, wenn ein
zweiter Tab den bisherigen Session-Zeiger `tempBookingId` verändert.

## Zustandswechsel

- **Kartenformular nur geöffnet:** `pay_started_at` ist leer. Zurückgehen und
  Öffnen eines zweiten Buchungsformulars dürfen den unbenutzten Checkout
  verwerfen. Der Gast kann eine andere Karte wählen. Ein altes Zahlungsfenster
  bekommt anschließend keine Freigabe mehr.
- **Vorprüfung erfolgreich:** `onCheckBooking` setzt `pay_started_at` mit einem
  bedingten UPDATE, bevor es die Kartenübermittlung an Hobex freigibt.
  Navigation und die bisherigen Bereinigungen nach 15 beziehungsweise 30
  Minuten löschen ausschließlich Z-Zeilen ohne diesen Schutz.
- **Ergebnis noch offen:** Der Gast kann die Maske weiter öffnen und zwischen
  Schritten wechseln. Ein erneuter Abschluss in derselben Sitzung zeigt einen
  Hinweis auf die eigene laufende Zahlung statt einer fremden Belegung. Es
  wird weder eine weitere Zahlung noch eine Rechnungsbuchung angelegt. Die
  möglicherweise bereits bezahlten Buchungsdaten werden nicht überschrieben.
- **Verifizierter Erfolg:** Der vorhandene Hobex-Callback wandelt genau diese
  Buchung in B um. Sie unterliegt danach wieder der normalen Belegungsprüfung.

UPDATE und DELETE konkurrieren um dieselbe Datenbankzeile. Löscht die
Navigation zuerst, gibt die Vorprüfung keine Zahlung frei. Setzt die
Vorprüfung zuerst den Schutz, trifft die Löschbedingung nicht mehr zu.
Auch eine wiederholte Vorprüfung erteilt keine zweite Zahlungsfreigabe.

## Bewusste Grenzen

Ein Schutz bedeutet „Übermittlung freigegeben“, nicht „Hobex hat abgebucht“.
Auch ein Browserabbruch direkt nach der Vorprüfung kann eine geschützte
Z-Buchung zurücklassen. Fehlende Rückkehr, Timeout oder eine Fehlermeldung
geben sie allein nicht frei. Meldet Hobex für den gespeicherten Checkout
eine endgültige Nichtzahlung aus der Liste in `classes/HobexNonPayment.php`,
prüft das Plugin die Händlerreferenz und die Zahlungsart DB. Betrag und Währung
werden abgeglichen, wenn Hobex sie in der Ablehnung mitliefert. Einen
expliziten Checkout-Abbruch ohne Transaktionsdaten ordnet das Plugin über die
von Hobex zurückgegebene Checkout-ID zu. Bei Übereinstimmung entfernt
es die zugehörige gestartete Z-Buchung vor der Weiterleitung auf die
konfigurierte Fehlerseite. Der Gast kann dann sofort erneut buchen.
Ab Version 3.11.8 prüft eine spätere
Belegungsabfrage für dasselbe Objekt oder ein erneuter Abschlussversuch des
Gastes gestartete Hobex-Checkouts, wenn die Buchung mindestens 35 Minuten alt
ist. Pro Belegungsabfrage wird höchstens
ein Checkout geprüft; derselbe Checkout wird frühestens nach fünf Minuten
erneut abgefragt. Für die Statusabfrage gilt dieselbe Entscheidung wie für
den Rücklauf. Unter anderem bleibt `100.396.104` geschützt, weil Hobex
den Abbruch nur vermutet. Ein
laufender, erfolgreicher, unbekannter oder nicht erreichbarer Zahlungsstatus
hält die Sperre aufrecht. Ein Erfolg wird weiterhin über den bestehenden
Zahlungsrücklauf bestätigt. Ein ausbleibender Rücklauf bei bereits
erfolgreicher Zahlung und dauerhaft unklare Fälle brauchen eine manuelle
Prüfung; die Bereinigung löst keine Erstattung oder neue Zahlung aus. Ohne
weitere Belegungsabfrage läuft keine Bereinigung. Ein Gast erhält bis zur
Klärung den Hinweis, den Vermieter zu kontaktieren.

Der bestehende asynchrone Hook in `payment2.htm` gilt für Kartenzahlungen
(VISA, MASTER, MAESTRO, VPAY, AMEX) und den PayPal-Button im Standardpartial.
Bei PayPal führt erst das Absenden des Virtual-Account-Formulars zur
Vorprüfung. Zurückgehen vor dem Absenden gibt die temporäre Buchung frei.
PayPal-Partials ohne diese Anbindung und andere Zahlungsarten werden vorsorglich
bereits unmittelbar vor Ausgabe ihres Checkouts geschützt, weil das aktuelle
Partial dort keine entsprechende Vorprüfung einbindet. Das ist eine bewusst
frühere Sperre; ein unbenutztes Formular dieser Zahlungsarten lässt sich nicht
automatisch durch einen neuen Zahlungsversuch ersetzen.

Die Migration schützt bereits vorhandene Z-Buchungen mit Checkout-ID
vorsorglich, da ihr bisheriger Übermittlungszustand unbekannt ist. Sie erhalten
keine nachträglich erratene Sitzungszuordnung. Bereits abgesendete Zahlungen
können über ihren Callback weiterhin abgeschlossen werden. Offene Altfälle
benötigen einen Abgleich. Migration und PHP-Code müssen gemeinsam installiert
werden. Individuelle Zahlungs-Partials müssen den bestehenden
`onCheckBooking`-Hook vor der Kartenübermittlung aufrufen.

Explizites Löschen durch Mitarbeiter oder das vollständige Zurücksetzen einer
Installation bleiben außerhalb dieses automatischen Navigationsschutzes.

## Hinweistext anpassen

Der Hinweis kann je Buchungsmasken-Komponente unter **Fehlertexte → Zahlung
bereits gestartet** angepasst werden, auch in den vorhandenen Sprachgruppen.
`[buchungsnummer]` wird durch die betroffene Buchungsnummer ersetzt. Der Inhalt
wird als reiner Text mit Zeilenumbrüchen angezeigt. Leere Übersetzungen fallen
auf den Basistext der Komponente zurück; fehlt auch dieser, gilt der bisherige
Standardhinweis. Die Zahlungssperre bleibt unabhängig vom gewählten Text aktiv.

## Prüfung

`php tests/security/pending-payment.php` führt die tatsächliche Vorprüfung,
den Navigations-Reset und den Callback mit SQLite und einem Hobex-Testdouble
aus. Geprüft werden beide Reihenfolgen von Vorprüfung und Löschung, beide
Ablauffristen, Sitzungszuordnung, doppelte Übermittlung, verspäteter Erfolg
und die Migration. Dazu kommen Statusabfrage, Drosselung und Nichtfreigabe
bei offenem oder erfolgreichem Status. `php tests/security/run.php` prüft die bisherigen
Sicherheitsregressionen. Diese Tests senden keine externen Zahlungen.
