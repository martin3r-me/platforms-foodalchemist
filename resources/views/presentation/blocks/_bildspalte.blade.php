{{-- Bilder rechts neben den Speisen (chapter_loop bilder_rechts). Am Handy ein Streifen zum Wischen. --}}
<div class="pt-bildspalte" data-count="{{ count($bilder) }}">
    @foreach($bilder as $bild)
        <img class="pt-bildspalte-img pt-zoomable" src="{{ $bild['url'] }}" alt="" loading="lazy" @if(($ausschnitt = \Platform\FoodAlchemist\Support\BildAusschnitt::css($bild)) !== '')style="{{ $ausschnitt }}"@endif>
    @endforeach
</div>
