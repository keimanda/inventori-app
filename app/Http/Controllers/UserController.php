<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\PosSale;
use App\Models\PosSaleItem;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('role')->orderBy('name')->get();

        return view('users.index', compact('users'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'role' => 'required|in:admin,kasir',
            'password' => 'required|string|min:8|max:100|confirmed',
        ], [
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('users.index')
            ->with('success', "Akun {$validated['name']} ({$validated['role']}) berhasil ditambahkan!");
    }

    public function update(Request $request, User $user)
    {
        $rules = [
            'name' => 'required|string|max:100',
            'role' => 'required|in:admin,kasir',
            'password' => 'nullable|string|min:8|max:100|confirmed',
        ];

        if ($request->filled('password')) {
            $rules['current_password'] = 'required|string';
        }

        $validated = $request->validate($rules, [
            'current_password.required' => 'Wajib memasukkan password lama / password Admin saat ini untuk verifikasi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if ($user->id === auth()->id() && $validated['role'] !== 'admin') {
            return back()->with('error', 'Anda tidak dapat menurunkan role akun Anda sendiri.');
        }

        $data = [
            'name' => $validated['name'],
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $isSelf = $user->id === auth()->id();
            $targetHash = $isSelf ? $user->password : auth()->user()->password;

            if (! Hash::check($validated['current_password'], $targetHash)) {
                $msg = $isSelf
                    ? 'Verifikasi gagal: Password lama Anda tidak sesuai!'
                    : 'Verifikasi gagal: Password Admin Anda saat ini tidak sesuai!';

                return back()->with('error', $msg);
            }

            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('users.index')
            ->with('success', "Akun {$user->name} berhasil diperbarui!");
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('users.index')
            ->with('success', "Akun {$name} berhasil dihapus.");
    }

    public function resetData(Request $request)
    {
        $validated = $request->validate([
            'scope' => 'required|in:transactions_only,all_data',
            'reset_stock' => 'nullable|boolean',
            'current_password' => 'required|string',
            'confirm_text' => 'required|in:RESET',
        ], [
            'current_password.required' => 'Password Admin wajib diisi untuk reset data.',
            'confirm_text.in' => 'Ketik kata RESET dengan huruf kapital untuk konfirmasi.',
        ]);

        if (! Hash::check($validated['current_password'], auth()->user()->password)) {
            return back()->with('error', 'Verifikasi gagal: Password Admin tidak sesuai! Reset data dibatalkan.');
        }

        DB::transaction(function () use ($validated, $request) {
            PosSaleItem::query()->delete();
            PosSale::query()->delete();
            StockTransaction::query()->delete();

            if ($validated['scope'] === 'all_data') {
                Item::withTrashed()->forceDelete();
            } elseif ($request->boolean('reset_stock')) {
                Item::query()->update(['stock' => 0]);
            }
        });

        Log::warning('Admin menjalankan Reset Data Operasional', [
            'admin_id' => auth()->id(),
            'admin_email' => auth()->user()->email,
            'scope' => $validated['scope'],
            'reset_stock' => $request->boolean('reset_stock'),
        ]);

        $msg = $validated['scope'] === 'all_data'
            ? 'Seluruh riwayat transaksi, struk POS, dan data barang telah dikosongkan permanen (Akun & Kategori tetap aman).'
            : ($request->boolean('reset_stock')
                ? 'Seluruh riwayat transaksi & struk POS telah dikosongkan permanen, dan stok barang di-nolkan.'
                : 'Seluruh riwayat transaksi & struk POS telah dikosongkan permanen (Data Barang & Stok tetap utuh).');

        return redirect()->route('users.index')->with('success', $msg);
    }
}
