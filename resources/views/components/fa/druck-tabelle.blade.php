{{-- x-fa::druck-tabelle — Tabelle für Druckblätter (DomPDF: kein Modul-CSS, Aussehen kommt aus table.liste in dokumente/blatt).
     Slot kopf = die th-Zellen, Hauptslot = die tr-Zeilen. --}}
@props(['kopf'])
<table {{ $attributes->class(['liste']) }}>
    <thead><tr>{{ $kopf }}</tr></thead>
    <tbody>{{ $slot }}</tbody>
</table>
