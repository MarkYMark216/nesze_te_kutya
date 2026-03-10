<!-- resources/views/cards.blade.php -->
<x-app-layout>
    <div class="cards-container" style="display:flex; flex-wrap:wrap; gap:15px;">
        @foreach($penalties as $penalty)
            <div class="card" style="border:1px solid #ccc; padding:10px; width:200px;">
                <h3>{{ $penalty->user->name }}</h3>
                <p>Dátum: {{ \Carbon\Carbon::parse($penalty->penalty_date)->format('Y-m-d') }}</p>

                <!-- Teljesítve gomb -->
                <form method="POST" action="{{ url('/penalty/done/' . $penalty->id) }}">
                    @csrf
                    <button type="submit" style="background:red; color:white; padding:5px; margin-top:5px;">
                        Teljesítve
                    </button>
                </form>
            </div>
        @endforeach
    </div>
</x-app-layout>