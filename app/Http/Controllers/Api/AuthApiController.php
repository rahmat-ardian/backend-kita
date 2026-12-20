<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthApiController extends Controller
{
    /**
     * Login — semua role (admin, pimpinan, customer).
     * Kembalikan Sanctum token.
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('username', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Username atau password salah.',
            ], 401);
        }

        // Revoke token lama (opsional: satu perangkat satu token)
        $user->tokens()->where('name', 'mobile')->delete();

        $token = $user->createToken('mobile')->plainTextToken;

        $userData = [
            'id_user'  => $user->id_user,
            'nama'     => $user->nama_user,
            'username' => $user->username,
            'role'     => $user->role,
        ];

        // Sertakan data pelanggan jika role customer
        if ($user->isCustomer() && $user->pelanggan) {
            $userData['pelanggan'] = [
                'id_pelanggan'   => $user->pelanggan->id_pelanggan,
                'nama_pelanggan' => $user->pelanggan->nama_pelanggan,
                'no_hp'          => $user->pelanggan->no_hp,
                'alamat'         => $user->pelanggan->alamat,
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'token'   => $token,
            'user'    => $userData,
        ]);
    }

    /**
     * Logout — revoke token yang dipakai saat ini.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * Me — data user yang sedang login.
     */
    public function me(Request $request)
    {
        $user = $request->user()->load('pelanggan');

        $userData = [
            'id_user'  => $user->id_user,
            'nama'     => $user->nama_user,
            'username' => $user->username,
            'role'     => $user->role,
        ];

        if ($user->isCustomer() && $user->pelanggan) {
            $userData['pelanggan'] = [
                'id_pelanggan'   => $user->pelanggan->id_pelanggan,
                'nama_pelanggan' => $user->pelanggan->nama_pelanggan,
                'no_hp'          => $user->pelanggan->no_hp,
                'alamat'         => $user->pelanggan->alamat,
            ];
        }

        return response()->json([
            'success' => true,
            'user'    => $userData,
        ]);
    }

    /**
     * Update profil — nama, username, password.
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'nama_user' => 'required|string|max:100',
            'username'  => 'required|string|max:50|unique:users,username,' . $user->id_user . ',id_user',
            'password'  => 'nullable|string|min:6|confirmed',
        ]);

        $data = [
            'nama_user' => $request->nama_user,
            'username'  => $request->username,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'user'    => [
                'id_user'  => $user->id_user,
                'nama'     => $user->nama_user,
                'username' => $user->username,
                'role'     => $user->role,
            ],
        ]);
    }
}
