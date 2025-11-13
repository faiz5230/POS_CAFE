<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Table;
use Illuminate\Http\Request;

class TableController extends Controller
{
    public function index()
    {
        $tables = Table::orderBy('code')->paginate(20);
        return view('admin.tables.index', compact('tables'));
    }

    public function create()
    {
        return view('admin.tables.form', ['table' => new Table()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:tables,code',
            'name' => 'required|string|max:100',
            'capacity' => 'required|integer|min:1|max:50',
            'location' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $table = Table::create($data);

        return redirect()->route('tables.index')
            ->with('success', "Meja {$table->name} berhasil dibuat. QR code sudah otomatis dihasilkan.");
    }

    public function edit(Table $table)
    {
        return view('admin.tables.form', compact('table'));
    }

    public function update(Request $request, Table $table)
    {
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:tables,code,' . $table->id,
            'name' => 'required|string|max:100',
            'capacity' => 'required|integer|min:1|max:50',
            'location' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
            'status' => 'nullable|in:available,occupied,reserved,unavailable',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $table->update($data);

        return redirect()->route('tables.index')->with('success', 'Meja diperbarui.');
    }

    public function destroy(Table $table)
    {
        // Jangan hapus kalau ada order aktif
        if ($table->orders()->whereIn('kitchen_status', ['pending', 'preparing', 'ready'])->exists()) {
            return back()->withErrors(['table' => 'Tidak bisa dihapus — meja masih punya pesanan aktif.']);
        }

        $table->delete();
        return redirect()->route('tables.index')->with('success', 'Meja dihapus.');
    }

    /**
     * Tampilkan QR code yang siap diprint dan ditempel di meja.
     */
    public function qr(Table $table)
    {
        $setting = \App\Models\Setting::first();
        return view('admin.tables.qr', compact('table', 'setting'));
    }

    /**
     * Regenerate QR token (misalnya kalau ada kebocoran).
     */
    public function regenerateQr(Table $table)
    {
        $table->update(['qr_token' => \Illuminate\Support\Str::random(40)]);
        return redirect()->route('tables.qr', $table)
            ->with('success', 'QR code baru berhasil dibuat. QR code lama sudah tidak berlaku.');
    }
}
