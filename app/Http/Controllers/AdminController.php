<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    // Dashboard nézet
    public function dashboard()
    {
        return view('admin.admin');
    }

    // Felhasználók kereső form megjelenítése
    public function usersForm()
    {
        // Mindenhez az admin.admin-t használjuk
        return view('admin.admin');
    }

    // Felhasználó keresése név és email alapján
    public function searchUser(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'email' => 'required|email'
        ]);

        $user = User::where('name', $request->name)
                    ->where('email', $request->email)
                    ->first();

       if (!$user) {
            return redirect()->route('admin.users')->with('hiba', 'Nincs ilyen felhasználó!');
        }


        // role-ok lekérése a user_role táblából
        $roles = DB::table('user_role')->where('userid', $user->id)->pluck('roleid')->toArray();

        // Visszaadjuk ugyanazt a view-t, nincs külön users.blade.php
        return view('admin.admin', compact('user', 'roles'));
    }

    // Role-ok frissítése
    public function updateRoles(Request $request, User $user)
{
    $newRoles = $request->input('roles', []);

    // jelenlegi role-ok
    $currentRoles = DB::table('user_role')
        ->where('userid', $user->id)
        ->pluck('roleid')
        ->toArray();

    // hozzáadandó role-ok
    $rolesToAdd = array_diff($newRoles, $currentRoles);

    // törlendő role-ok
    $rolesToRemove = array_diff($currentRoles, $newRoles);

    // új role-ok beszúrása
    foreach ($rolesToAdd as $roleId) {
        DB::table('user_role')->insert([
            'userid' => $user->id,
            'roleid' => $roleId
        ]);
    }

    // role-ok törlése
    if (!empty($rolesToRemove)) {
        DB::table('user_role')
            ->where('userid', $user->id)
            ->whereIn('roleid', $rolesToRemove)
            ->delete();
    }

    return redirect()->route('admin.users')
        ->with('success', 'Role-ok frissítve!');
    }

}