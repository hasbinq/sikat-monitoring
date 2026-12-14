<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AkunController extends Controller
{
    public function index(Request $request)
    {
        $akun = User::with(['role', 'bidang'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', '%'.$request->q.'%')->orWhere('username', 'like', '%'.$request->q.'%')))
            ->when($request->filled('role_id'), fn ($q) => $q->where('role_id', $request->integer('role_id')))
            ->orderBy('nama')->paginate(15)->withQueryString();

        $perRole = User::selectRaw('role_id, count(*) as n')->where('status_aktif', true)->groupBy('role_id')->pluck('n', 'role_id');
        return view('akun.index', [
            'akun' => $akun,
            'roles' => Role::orderBy('role_id')->get(),
            'perRole' => $perRole,
            'nonaktif' => User::where('status_aktif', false)->count(),
        ]);
    }

    public function create()
    {
        return view('akun.form', ['akun' => new User(['status_aktif' => true]), 'roles' => Role::orderBy('role_id')->get(), 'bidang' => Bidang::orderBy('nama_bidang')->get()]);
    }

    public function edit(User $akun)
    {
        return view('akun.form', ['akun' => $akun, 'roles' => Role::orderBy('role_id')->get(), 'bidang' => Bidang::orderBy('nama_bidang')->get()]);
    }

    private function aturan(?User $akun = null): array
    {
        $roleUser = Role::where('kode', 'user')->value('role_id');
        return [
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'alpha_dash', 'max:50', Rule::unique('pengguna', 'username')->ignore($akun?->user_id, 'user_id')],
            'role_id' => ['required', 'exists:roles,role_id'],
            'bidang_id' => ['nullable', 'required_if:role_id,'.$roleUser, 'exists:bidang,bidang_id'],
            'password' => [$akun ? 'nullable' : 'required', Password::min(8)],
            'status_aktif' => ['boolean'],
        ];
    }

    private function pesan(): array
    {
        return ['bidang_id.required_if' => 'Bidang wajib diisi untuk peran User.'];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->aturan(), $this->pesan(), ['role_id' => 'peran', 'bidang_id' => 'bidang', 'password' => 'kata sandi']);
        $data['status_aktif'] = $request->boolean('status_aktif');
        User::create($data);
        return redirect()->route('akun.index')->with('sukses', 'Akun '.$data['username'].' berhasil dibuat.');
    }

    public function update(Request $request, User $akun)
    {
        $data = $request->validate($this->aturan($akun), $this->pesan(), ['role_id' => 'peran', 'bidang_id' => 'bidang', 'password' => 'kata sandi']);
        $data['status_aktif'] = $request->boolean('status_aktif');
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        if ($akun->user_id === $request->user()->user_id && ! $data['status_aktif']) {
            return back()->withInput()->withErrors(['status_aktif' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }
        $akun->update($data);
        return redirect()->route('akun.index')->with('sukses', 'Akun '.$akun->username.' berhasil diperbarui.');
    }

    public function toggle(Request $request, User $akun)
    {
        if ($akun->user_id === $request->user()->user_id) {
            return back()->withErrors(['akun' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }
        $akun->update(['status_aktif' => ! $akun->status_aktif]);
        return back()->with('sukses', 'Akun '.$akun->username.' '.($akun->status_aktif ? 'diaktifkan' : 'dinonaktifkan').'.');
    }
}
