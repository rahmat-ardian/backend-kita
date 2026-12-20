<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\StokBarang;
use App\Models\TarifAntarJemput;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Master data untuk ADMIN:
 * Pelanggan, Layanan, Stok Barang, Tarif Antar Jemput, User Management.
 */
class MasterApiController extends Controller
{
    // =========================================================================
    // PELANGGAN
    // =========================================================================

    public function pelangganIndex(Request $request)
    {
        $query = Pelanggan::with('user')->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $query->where('nama_pelanggan', 'like', '%' . $request->search . '%')
                  ->orWhere('no_hp', 'like', '%' . $request->search . '%');
        }

        $pelanggans = $query->paginate(15);

        return response()->json([
            'success' => true,
            'data'    => collect($pelanggans->items())->map(fn($p) => [
                'id_pelanggan'   => $p->id_pelanggan,
                'nama_pelanggan' => $p->nama_pelanggan,
                'no_hp'          => $p->no_hp,
                'alamat'         => $p->alamat,
                'punya_akun'     => !is_null($p->user),
                'username'       => $p->user?->username,
                'created_at'     => $p->created_at,
            ]),
            'meta' => [
                'current_page' => $pelanggans->currentPage(),
                'last_page'    => $pelanggans->lastPage(),
                'total'        => $pelanggans->total(),
            ],
        ]);
    }

    public function pelangganStore(Request $request)
    {
        $request->validate([
            'nama_pelanggan' => 'required|string|max:100',
            'no_hp'          => ['required', 'string', 'max:15', 'regex:/^(08|628|62)[0-9]{8,13}$/'],
            'alamat'         => 'required|string',
            'buat_akun'      => 'nullable|boolean',
            'username'       => 'required_if:buat_akun,1|nullable|string|max:50|unique:users,username',
            'password'       => 'required_if:buat_akun,1|nullable|string|min:6|confirmed',
        ], [
            'no_hp.regex'          => 'Format nomor HP tidak valid. Gunakan format: 08xxx atau 628xxx',
            'username.required_if' => 'Username wajib diisi jika membuat akun pelanggan.',
            'password.required_if' => 'Password wajib diisi jika membuat akun pelanggan.',
        ]);

        DB::beginTransaction();
        try {
            $pelanggan = Pelanggan::create([
                'nama_pelanggan' => $request->nama_pelanggan,
                'no_hp'          => $request->no_hp,
                'alamat'         => $request->alamat,
            ]);

            $user = null;
            if ($request->boolean('buat_akun')) {
                $user = User::create([
                    'nama_user'    => $pelanggan->nama_pelanggan,
                    'username'     => $request->username,
                    'password'     => Hash::make($request->password),
                    'role'         => 'customer',
                    'id_pelanggan' => $pelanggan->id_pelanggan,
                ]);
            }

            DB::commit();

            return response()->json([
                'success'   => true,
                'message'   => 'Data pelanggan berhasil ditambahkan.',
                'pelanggan' => [
                    'id_pelanggan'   => $pelanggan->id_pelanggan,
                    'nama_pelanggan' => $pelanggan->nama_pelanggan,
                    'no_hp'          => $pelanggan->no_hp,
                    'alamat'         => $pelanggan->alamat,
                    'username'       => $user?->username,
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal: ' . $e->getMessage()], 500);
        }
    }

    public function pelangganShow($id)
    {
        $pelanggan = Pelanggan::with('user')->findOrFail($id);
        return response()->json([
            'success' => true,
            'data'    => [
                'id_pelanggan'   => $pelanggan->id_pelanggan,
                'nama_pelanggan' => $pelanggan->nama_pelanggan,
                'no_hp'          => $pelanggan->no_hp,
                'alamat'         => $pelanggan->alamat,
                'punya_akun'     => !is_null($pelanggan->user),
                'username'       => $pelanggan->user?->username,
                'created_at'     => $pelanggan->created_at,
            ],
        ]);
    }

    public function pelangganUpdate(Request $request, $id)
    {
        $pelanggan = Pelanggan::findOrFail($id);

        $request->validate([
            'nama_pelanggan' => 'required|string|max:100',
            'no_hp'          => ['required', 'string', 'max:15', 'regex:/^(08|628|62)[0-9]{8,13}$/'],
            'alamat'         => 'required|string',
        ], ['no_hp.regex' => 'Format nomor HP tidak valid.']);

        $pelanggan->update($request->only(['nama_pelanggan', 'no_hp', 'alamat']));

        return response()->json(['success' => true, 'message' => 'Data pelanggan berhasil diperbarui.']);
    }

    public function pelangganDestroy($id)
    {
        DB::beginTransaction();
        try {
            $pelanggan = Pelanggan::with('user')->findOrFail($id);
            $pelanggan->user?->delete();
            $pelanggan->delete();
            DB::commit();
            return response()->json(['success' => true, 'message' => 'Data pelanggan berhasil dihapus.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal: ' . $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // LAYANAN
    // =========================================================================

    public function layananIndex()
    {
        $layanans = Layanan::orderBy('nama_layanan')->get()->map(fn($l) => [
            'id_layanan'   => $l->id_layanan,
            'nama_layanan' => $l->nama_layanan,
            'harga_per_kg' => (float) $l->harga_per_kg,
            'keterangan'   => $l->keterangan,
            'created_at'   => $l->created_at,
        ]);

        return response()->json(['success' => true, 'data' => $layanans]);
    }

    public function layananStore(Request $request)
    {
        $request->validate([
            'nama_layanan' => 'required|string|max:100',
            'harga_per_kg' => 'required|numeric|min:0',
            'keterangan'   => 'nullable|string',
        ]);

        $layanan = Layanan::create($request->only(['nama_layanan', 'harga_per_kg', 'keterangan']));

        return response()->json([
            'success' => true,
            'message' => 'Layanan berhasil ditambahkan.',
            'data'    => ['id_layanan' => $layanan->id_layanan, 'nama_layanan' => $layanan->nama_layanan],
        ], 201);
    }

    public function layananUpdate(Request $request, $id)
    {
        $layanan = Layanan::findOrFail($id);

        $request->validate([
            'nama_layanan' => 'required|string|max:100',
            'harga_per_kg' => 'required|numeric|min:0',
            'keterangan'   => 'nullable|string',
        ]);

        $layanan->update($request->only(['nama_layanan', 'harga_per_kg', 'keterangan']));

        return response()->json(['success' => true, 'message' => 'Layanan berhasil diperbarui.']);
    }

    public function layananDestroy($id)
    {
        Layanan::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Layanan berhasil dihapus.']);
    }

    // =========================================================================
    // STOK BARANG / PEWANGI
    // =========================================================================

    public function stokIndex()
    {
        $stoks = StokBarang::orderBy('nama_barang')->get()->map(fn($s) => [
            'id_barang'    => $s->id_barang,
            'nama_barang'  => $s->nama_barang,
            'satuan'       => $s->satuan,
            'stok'         => $s->stok,
            'minimum_stok' => $s->minimum_stok,
            'low_stock'    => $s->isLowStock(),
            'created_at'   => $s->created_at,
        ]);

        return response()->json(['success' => true, 'data' => $stoks]);
    }

    public function stokStore(Request $request)
    {
        $request->validate([
            'nama_barang'  => 'required|string|max:100',
            'satuan'       => 'required|string|max:20',
            'stok'         => 'required|integer|min:0',
            'minimum_stok' => 'required|integer|min:0',
        ]);

        $stok = StokBarang::create($request->only(['nama_barang', 'satuan', 'stok', 'minimum_stok']));

        return response()->json([
            'success' => true,
            'message' => 'Stok barang berhasil ditambahkan.',
            'data'    => ['id_barang' => $stok->id_barang],
        ], 201);
    }

    public function stokUpdate(Request $request, $id)
    {
        $stok = StokBarang::findOrFail($id);

        $request->validate([
            'nama_barang'  => 'required|string|max:100',
            'satuan'       => 'required|string|max:20',
            'stok'         => 'required|integer|min:0',
            'minimum_stok' => 'required|integer|min:0',
        ]);

        $stok->update($request->only(['nama_barang', 'satuan', 'stok', 'minimum_stok']));

        return response()->json(['success' => true, 'message' => 'Stok barang berhasil diperbarui.']);
    }

    public function stokDestroy($id)
    {
        StokBarang::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Stok barang berhasil dihapus.']);
    }

    // =========================================================================
    // TARIF ANTAR JEMPUT
    // =========================================================================

    public function tarifIndex()
    {
        $tarifs = TarifAntarJemput::all()->map(fn($t) => [
            'id'         => $t->id,
            'tipe'       => $t->tipe,
            'label'      => $t->label,
            'harga'      => (float) $t->harga,
            'keterangan' => $t->keterangan,
        ]);

        return response()->json(['success' => true, 'data' => $tarifs]);
    }

    public function tarifUpdate(Request $request, $id)
    {
        $tarif = TarifAntarJemput::findOrFail($id);

        $request->validate([
            'harga'      => 'required|numeric|min:0',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $tarif->update(['harga' => $request->harga, 'keterangan' => $request->keterangan]);

        return response()->json(['success' => true, 'message' => 'Tarif ' . $tarif->label . ' berhasil diperbarui.']);
    }

    // =========================================================================
    // USER MANAGEMENT (admin only)
    // =========================================================================

    public function userIndex(Request $request)
    {
        $users = User::where('role', '!=', 'customer')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data'    => collect($users->items())->map(fn($u) => [
                'id_user'    => $u->id_user,
                'nama_user'  => $u->nama_user,
                'username'   => $u->username,
                'role'       => $u->role,
                'created_at' => $u->created_at,
            ]),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page'    => $users->lastPage(),
                'total'        => $users->total(),
            ],
        ]);
    }

    public function userStore(Request $request)
    {
        $request->validate([
            'nama_user' => 'required|string|max:100',
            'username'  => 'required|string|max:50|unique:users,username',
            'password'  => 'required|string|min:6|confirmed',
            'role'      => 'required|in:admin,pimpinan,customer',
        ]);

        $user = User::create([
            'nama_user' => $request->nama_user,
            'username'  => $request->username,
            'password'  => Hash::make($request->password),
            'role'      => $request->role,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User berhasil ditambahkan.',
            'data'    => ['id_user' => $user->id_user],
        ], 201);
    }

    public function userUpdate(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'nama_user' => 'required|string|max:100',
            'username'  => 'required|string|max:50|unique:users,username,' . $id . ',id_user',
            'password'  => 'nullable|string|min:6|confirmed',
            'role'      => 'required|in:admin,pimpinan,customer',
        ]);

        $data = [
            'nama_user' => $request->nama_user,
            'username'  => $request->username,
            'role'      => $request->role,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return response()->json(['success' => true, 'message' => 'User berhasil diperbarui.']);
    }

    public function userDestroy(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($user->id_user === $request->user()->id_user) {
            return response()->json(['success' => false, 'message' => 'Tidak dapat menghapus akun sendiri.'], 422);
        }

        $user->delete();

        return response()->json(['success' => true, 'message' => 'User berhasil dihapus.']);
    }
}
