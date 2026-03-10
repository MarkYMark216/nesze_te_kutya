<x-app-layout>
    <div style="padding: 40px">
        <h1>Admin panel</h1>

        <!-- Link a Felhasználók menedzsmenthez -->
        <h2>Felhasználók kezelése</h2>
        <a href="{{ route('admin.users') }}">Felhasználók kezelése</a>

        <!-- Felhasználók kereső form -->
        <form action="{{ route('admin.users.search') }}" method="POST" style="margin-top:20px;">
            @csrf
            <input type="text" name="name" placeholder="Felhasználó neve" required>
            <input type="email" name="email" placeholder="Email" required>
            <button type="submit">Keresés</button>
        </form>

        <!-- Hibák és visszajelzés -->
        @if(session('hiba'))
            <p style="color:red;">{{ session('hiba') }}</p>
        @endif

        @if(session('success'))
            <p style="color:green;">{{ session('success') }}</p>
        @endif

        <!-- Keresés eredménye -->
        @isset($user)
            <h3>Találat: {{ $user->name }} ({{ $user->email }})</h3>

            <!-- Role-ok frissítése -->
            <form action="{{ route('admin.users.updateRoles', $user) }}" method="POST" style="margin-top:10px;">
                @csrf
                @foreach(DB::table('roles')->get() as $role)
                    <label>
                        <input type="checkbox" name="roles[]" value="{{ $role->roleid }}"
                        {{ in_array($role->roleid, $roles ?? []) ? 'checked' : '' }}>
                        {{ $role->name }}
                    </label>
                    <br>
                @endforeach
                <button type="submit" style="margin-top:10px;">Role-ok frissítése</button>
            </form>
        @endisset
    </div>
</x-app-layout>