<x-app-layout>
    <link rel="stylesheet" href="{{ asset('css/calendar.css') }}">

    @php
        $current = \Carbon\Carbon::create($year, $month, 1);
        $prevMonth = $current->copy()->subMonth();
        $nextMonth = $current->copy()->addMonth();
    @endphp

    {{-- Hónap navigáció --}}
    <div class="month-navigation" style="text-align:center; margin-bottom:15px;">
        <a href="{{ route('calendar', ['year' => $prevMonth->year, 'month' => $prevMonth->month]) }}">&laquo; Prev</a>
        <span style="margin:0 20px; font-weight:bold;">
            {{ $current->format('F Y') }}
        </span>
        <a href="{{ route('calendar', ['year' => $nextMonth->year, 'month' => $nextMonth->month]) }}">Next &raquo;</a>
    </div>

    {{-- Naptár --}}
    <table class="calendar">
        <thead>
            <tr>
                <th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th><th>Sun</th>
            </tr>
        </thead>
        <tbody>
            @php
                $firstDayOfWeek = $current->dayOfWeekIso;
                $dayCounter = 1;
                $today = now();
            @endphp

            <tr>
            @for($i = 1; $i < $firstDayOfWeek; $i++)
                <td style="cursor:default;"></td>
                @php $dayCounter++; @endphp
            @endfor

            @foreach($days as $day)
                @php
                    $isToday = $day->date->isSameDay($today);
                    $cssClass = "calendar-day" . ($isToday ? " today" : "");
                    $bgColor = "";
                    if ($day->status == 1) $bgColor = "cbx-yellow";
                    if ($day->status == 2) $bgColor = "cbx-green";
                @endphp

                <td class="{{ $cssClass }} {{ $bgColor }}" day="{{ $day->date->format('Ymd') }}">
                    {{ $day->date->day }}
                </td>

                @if($dayCounter % 7 == 0)
                    </tr><tr>
                @endif

                @php $dayCounter++; @endphp
            @endforeach
            </tr>
        </tbody>
    </table>

    {{-- Csak F5 / refresh esetén redirect a mai hónapra --}}
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const navType = performance.getEntriesByType("navigation")[0]?.type;
            const perf = performance.navigation?.type; // fallback

            const isReload = navType === "reload" || perf === performance.navigation.TYPE_RELOAD;

            if (isReload) {
                const today = new Date();
                const currentYear = today.getFullYear();
                const currentMonth = today.getMonth() + 1;

                const urlParams = new URLSearchParams(window.location.search);
                const year = parseInt(urlParams.get("year"));
                const month = parseInt(urlParams.get("month"));

                if (year !== currentYear || month !== currentMonth) {
                    window.location.href = `{{ route('calendar') }}?year=${currentYear}&month=${currentMonth}`;
                }
            }
        });
    </script>
</x-app-layout>