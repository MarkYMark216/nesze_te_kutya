<?php

use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\Inspection;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\Penalty;







Route::get('/', function () {
    return view('welcome');
});


// dashboard: kereső és beírás rögzítő oldal
Route::get('/dashboard', function () {
    return view('dashboard', [
        'talalat_nev' => null,
        'user' => null,
        'inspections' => collect(),
        'hiba' => null,
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::post('/dashboard', function (Request $request) {
    $nev = $request->input('nev');

    $user = User::where('name', $nev)->first();

   $inspections = collect();

if ($user) {

    $inspectionCount = Inspection::where('recordedid', $user->id)->count();
    $penaltyBlocks = Penalty::where('user_id', $user->id)->count();

    $currentPoints = max(0, $inspectionCount - ($penaltyBlocks * 4));

    $inspections = Inspection::with('recorder')
        ->where('recordedid', $user->id)
        ->orderBy('date', 'desc')
        ->take($currentPoints)
        ->get();
}

    return view('dashboard', [
        'talalat_nev' => $user?->name,
        'hiba' => $user ? null : 'Nincs ilyen nevű felhasználó!',
        'inspections' => $inspections,
        'user' => $user, 
    ]);
})->middleware(['auth', 'verified'])->name('dashboard.search');


// Beírás rögzítése
Route::post('/inspection/store', function(Request $request) {
    $user = Auth::user();

    // Felhasználó role-jainak lekérdezése a user_role táblából
    $roles = DB::table('user_role')->where('userid', $user->id)->pluck('roleid')->toArray();

    // Ellenőrzés: csak 1, 2 vagy 4 engedélyezett
    if (!array_intersect($roles, [1, 2, 4])) {
        return redirect()->route('dashboard')->with('hiba', 'Nincs jogosultságod beírást rögzíteni!');
    }

    // Validáció
    $request->validate([
        'record' => 'required|string',
        'recordedid' => 'required|integer|exists:users,id',
        'roomid' => 'required|integer|exists:rooms,roomid',
    ]);

    // Mentés
    Inspection::create([
        'record' => $request->record,
        'recordedid' => $request->recordedid,
        'recorderid' => $user->id,
        'roomid' => $request->roomid,
        'date' => now(),
        'user_presence' => '1',
    ]);

    return redirect()->route('dashboard')->with('success', 'Beírás mentve!');
})->middleware(['auth', 'verified'])->name('inspection.store');


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});



Route::get('/cards', function () {

    $users = User::all();

    foreach ($users as $user) {
        // Összes beírás lekérése időrendben
        $inspections = Inspection::where('recordedid', $user->id)
                                 ->orderBy('date')
                                 ->get();

        $totalCount = $inspections->count();
        $blocks = intdiv($totalCount, 4); // minden 4 beírás = 1 blokk

        $existingBlocks = Penalty::where('user_id', $user->id)
                                 ->count();

        for ($i = 1; $i <= $blocks; $i++) {
            // Az adott blokk utolsó beírásának dátuma
            $date = $inspections->slice(($i-1)*4, 4)->last()->date;

            if ($i <= $existingBlocks) {
                // Már létező kártya → csak frissítjük a dátumot
                $penaltyId = Penalty::where('user_id', $user->id)
                                     ->orderBy('penalty_date')
                                     ->skip($i-1)
                                     ->take(1)
                                     ->value('id');

                Penalty::where('id', $penaltyId)
                       ->update(['penalty_date' => $date]);

            } else {
                // Új blokk → új kártya
                Penalty::create([
                    'user_id' => $user->id,
                    'penalty_date' => $date,
                    'group_leader_id' => $user->group_leaderid ?? 1,
                ]);
            }
        }
    }

    $penalties = Penalty::with('user')
    ->where('status', 0)
    ->orderBy('penalty_date', 'desc')
    ->get();

    return view('cards', compact('penalties'));
})->middleware(['auth', 'verified'])->name('cards');



Route::post('/penalty/done/{id}', function ($id) {
    /** @var \App\Models\Penalty $penalty */
    $penalty = \App\Models\Penalty::findOrFail($id);

    /** @var \App\Models\User $user */
    $user = Auth::user(); // <-- Auth facadeként hívjuk

    // Lekérjük a szerepköröket
    $roles = DB::table('user_role')->where('userid', $user->id)->pluck('roleid')->toArray();

    if (!array_intersect($roles, [1,3])) { // 1=admin, 3=nevelő
        return redirect()->back()->with('hiba', 'Nincs jogosultságod teljesíteni a kártyát!');
    }

    // Átállítjuk státuszra "teljesítve"
    $penalty->status = 1;
    $penalty->save();

    return redirect()->back()->with('success', 'Kártya teljesítve!');
})->middleware(['auth','verified']);


//Naptár
Route::get('/calendar', function (Request $request) {

    // Query paraméterek: ha vannak, azokat használjuk, különben a mai dátum
    $year = $request->query('year', now()->year);
    $month = $request->query('month', now()->month);

    // Hónap napjainak generálása
    $startOfMonth = Carbon::create($year, $month, 1);
    $endOfMonth = $startOfMonth->copy()->endOfMonth();

    $days = [];
    $current = $startOfMonth->copy();
    while ($current <= $endOfMonth) {
        $days[] = (object)[
            'date' => $current->copy(),
            'status' => 0
        ];
        $current->addDay();
    }

    return view('calendar', compact('year', 'month', 'days'));

})->middleware(['auth', 'verified'])->name('calendar');



Route::prefix('admin')->middleware(['auth','verified'])->group(function () {

    Route::get('/', function () {

        $isAdmin = DB::table('user_role')
            ->where('userid', Auth::id())
            ->where('roleid', 1)
            ->exists();

        if (!$isAdmin) {
            abort(403);
        }

        return app(AdminController::class)->dashboard();

    })->name('admin.dashboard');

    Route::get('/users', [AdminController::class, 'usersForm'])->name('admin.users');

    Route::post('/users/search', [AdminController::class, 'searchUser'])->name('admin.users.search');

    Route::post('/users/{user}/roles', [AdminController::class, 'updateRoles'])->name('admin.users.updateRoles');

});



require __DIR__.'/auth.php';
