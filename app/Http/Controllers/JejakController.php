<?php

namespace App\Http\Controllers;

use App\Models\JejakPerubahan;
use App\Models\Pengguna;
use Illuminate\Http\Request;

class JejakController extends Controller
{
    public function index(Request $request)
    {
        $query = JejakPerubahan::with('pengguna');

        if ($request->filled('tabel')) {
            $query->where('tabel', $request->tabel);
        }

        if ($request->filled('aksi')) {
            $query->where('aksi', 'like', '%'.$request->aksi.'%');
        }

        if ($request->filled('pengguna_id')) {
            $query->where('pengguna_id', $request->pengguna_id);
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('nilai_lama', 'like', "%{$q}%")
                    ->orWhere('nilai_baru', 'like', "%{$q}%")
                    ->orWhere('alasan', 'like', "%{$q}%");
            });
        }

        $jejak = $query->orderByDesc('waktu')->paginate(20)->withQueryString();
        $tabel = JejakPerubahan::select('tabel')->distinct()->orderBy('tabel')->pluck('tabel');
        $pengguna = Pengguna::orderBy('nama')->get();

        return view('jejak.index', compact('jejak', 'tabel', 'pengguna'));
    }
}
