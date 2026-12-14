<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index()
    {
        $user = User::with('dosen', 'mahasiswa')->orderBy('created_at', 'desc')->get();

        return view('admin.account', compact('user'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|string|in:admin,dosen,mahasiswa',
            'name' => ['required', 'string', 'max:255', Rule::when($request->input('role') === 'dosen', ['unique:dosens,nama_dosen'])],
            'nim' => ['nullable', 'required_if:role,mahasiswa', 'string', 'max:20', Rule::when($request->input('role') === 'mahasiswa', ['unique:mahasiswas,nim'])],
            'program_studi' => ['nullable', 'required_if:role,mahasiswa', 'string', Rule::in(Mahasiswa::PROGRAM_STUDI)],
        ], $this->pesanValidasiProgramStudi());

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'email' => $validated['email'],
                'password' => bcrypt($validated['password']),
                'role' => $validated['role'],
            ]);

            if ($validated['role'] === 'dosen') {
                Dosen::create([
                    'id_pengguna' => $user->id,
                    'nama_dosen' => $validated['name'] ?? '',
                    'kuota_bimbingan' => 0,
                ]);
            } elseif ($validated['role'] === 'mahasiswa') {
                Mahasiswa::create([
                    'id_pengguna' => $user->id,
                    'nama_mahasiswa' => $validated['name'] ?? '',
                    'nim' => $validated['nim'] ?? '',
                    'program_studi' => $validated['program_studi'] ?? '',
                ]);
            }
        });

        return redirect()->back()->with('success', 'Akun berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'email' => 'required|string|email|max:255|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'role' => 'required|string|in:admin,dosen,mahasiswa',
            'name' => 'required|string|max:255',
            'nim' => 'nullable|required_if:role,mahasiswa|string|max:20',
            'program_studi' => ['nullable', 'required_if:role,mahasiswa', 'string', Rule::in(Mahasiswa::pilihanProgramStudi($user->mahasiswa?->program_studi))],
        ], $this->pesanValidasiProgramStudi());

        DB::transaction(function () use ($validated, $user) {
            $user->update([
                'email' => $validated['email'],
                'password' => isset($validated['password']) ? bcrypt($validated['password']) : $user->password,
                'role' => $validated['role'],
            ]);

            if ($validated['role'] === 'dosen') {
                $dosen = Dosen::firstOrNew(['id_pengguna' => $user->id]);
                $dosen->nama_dosen = $validated['name'] ?? '';
                $dosen->save();
            } elseif ($validated['role'] === 'mahasiswa') {
                $mahasiswa = Mahasiswa::firstOrNew(['id_pengguna' => $user->id]);
                $mahasiswa->nama_mahasiswa = $validated['name'] ?? '';
                $mahasiswa->nim = $validated['nim'] ?? '';
                $mahasiswa->program_studi = $validated['program_studi'] ?? '';
                $mahasiswa->save();
            }
        });
        $message = isset($validated['password'])
            ? 'Akun berhasil diperbarui dan kata sandi telah direset.'
            : 'Akun berhasil diperbarui.';

        return redirect()->back()->with('success', $message);
    }

    public function destroy(Request $request, User $user)
    {
        DB::transaction(function () use ($user) {
            if ($user->role === 'dosen') {
                Dosen::where('id_pengguna', $user->id)->delete();
            } elseif ($user->role === 'mahasiswa') {
                Mahasiswa::where('id_pengguna', $user->id)->delete();
            }
            $user->delete();
        });

        return redirect()->back()->with('success', 'Akun berhasil dihapus.');
    }

    /**
     * @return array<string, string>
     */
    private function pesanValidasiProgramStudi(): array
    {
        return [
            'program_studi.required_if' => 'Pilih program studi untuk akun mahasiswa.',
            'program_studi.in' => 'Program studi harus salah satu dari: '.implode(', ', Mahasiswa::PROGRAM_STUDI).'.',
        ];
    }
}
