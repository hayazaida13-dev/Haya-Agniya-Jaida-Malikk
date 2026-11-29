<?php

namespace App\Http\Controllers;

use App\Models\Catatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CatatanController extends Controller
{
    /** Query dasar: hanya catatan milik user login, aktif/arsip, + cari + urut. */
    private function queryUser(Request $request, bool $arsip)
    {
        $query = Catatan::where('user_id', auth()->id())
            ->where('is_archived', $arsip);

        if ($request->filled('cari')) {
            $keyword = '%' . $request->cari . '%';
            $query->where(function ($q) use ($keyword) {
                $q->where('judul', 'like', $keyword)
                  ->orWhere('isi', 'like', $keyword);
            });
        }

        $urut = $request->get('urut', 'terbaru');
        $query->orderBy('created_at', $urut === 'terlama' ? 'asc' : 'desc');

        return $query;
    }

    private function milikSaya($id)
    {
        return Catatan::where('id', $id)->where('user_id', auth()->id())->firstOrFail();
    }

    // Hari 20-22, 26: daftar aktif (cari + urut + pagination + jumlah)
    public function index(Request $request)
    {
        $catatan = $this->queryUser($request, false)->paginate(5)->withQueryString();

        $jumlah_aktif = Catatan::where('user_id', auth()->id())
            ->where('is_archived', false)
            ->count();

        return view('catatan.index', compact('catatan', 'jumlah_aktif'));
    }

    // Hari 19-22, 26: halaman arsip
    public function arsip(Request $request)
    {
        $catatan = $this->queryUser($request, true)->paginate(5)->withQueryString();

        $jumlah_arsip = Catatan::where('user_id', auth()->id())
            ->where('is_archived', true)
            ->count();

        return view('catatan.arsip', compact('catatan', 'jumlah_arsip'));
    }

    public function create()
    {
        return view('catatan.create');
    }

    // Hari 17: simpan dengan user_id
    public function store(Request $request)
    {
        $request->validate([
            'judul'    => 'required|max:255',
            'isi'      => 'required',
            'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,pdf,txt|max:2048',
        ]);

        $data = $request->only(['judul', 'isi']);
        $data['user_id'] = auth()->id();

        if ($request->hasFile('lampiran')) {
            $file = $request->file('lampiran');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->storeAs('lampiran', $filename, 'public');
            $data['lampiran'] = $filename;
        }

        Catatan::create($data);

        return redirect('/catatan')->with('sukses', 'Catatan berhasil disimpan!');
    }

    public function show($id)
    {
        $catatan = $this->milikSaya($id);

        return view('catatan.show', compact('catatan'));
    }

    public function edit($id)
    {
        $catatan = $this->milikSaya($id);

        return view('catatan.edit', compact('catatan'));
    }

    public function update(Request $request, $id)
    {
        $catatan = $this->milikSaya($id);

        $request->validate([
            'judul'    => 'required|max:255',
            'isi'      => 'required',
            'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,pdf,txt|max:2048',
        ]);

        $data = $request->only(['judul', 'isi']);

        if ($request->hasFile('lampiran')) {
            if ($catatan->lampiran) {
                Storage::disk('public')->delete('lampiran/' . $catatan->lampiran);
            }
            $file = $request->file('lampiran');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->storeAs('lampiran', $filename, 'public');
            $data['lampiran'] = $filename;
        }

        $catatan->update($data);

        return redirect("/catatan/{$catatan->id}")->with('sukses', 'Catatan berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $catatan = $this->milikSaya($id);

        if ($catatan->lampiran) {
            Storage::disk('public')->delete('lampiran/' . $catatan->lampiran);
        }

        $catatan->delete();

        return redirect('/catatan')->with('sukses', 'Catatan berhasil dihapus.');
    }

    // Hari 18: arsipkan / pulihkan
    public function archive($id)
    {
        $catatan = $this->milikSaya($id);
        $catatan->is_archived = true;
        $catatan->save();

        return redirect('/catatan')->with('sukses', 'Catatan telah diarsipkan.');
    }

    public function unarchive($id)
    {
        $catatan = $this->milikSaya($id);
        $catatan->is_archived = false;
        $catatan->save();

        return redirect('/catatan')->with('sukses', 'Catatan dipulihkan dari arsip.');
    }

    // Hari 27: ekspor CSV
    public function export()
    {
        $catatan = Catatan::where('user_id', auth()->id())
            ->where('is_archived', false)
            ->orderBy('created_at', 'desc')
            ->get();

        $filename = 'catatan_aktif_' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($catatan) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($handle, ['Judul', 'Isi', 'Tanggal Dibuat'], ',', '"', '\\');

            foreach ($catatan as $item) {
                fputcsv($handle, [
                    $item->judul,
                    $item->isi,
                    $item->created_at->format('Y-m-d H:i:s'),
                ], ',', '"', '\\');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    // Hari 28: impor CSV
    public function importForm()
    {
        return view('catatan.import');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:csv,txt|max:2048',
        ]);

        $handle = fopen($request->file('file')->getPathname(), 'r');

        // Lewati baris pertama (header)
        fgetcsv($handle, 0, ',', '"', '\\');

        $jumlah = 0;

        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            if (count($row) >= 2 && trim($row[0]) !== '') {
                Catatan::create([
                    'user_id'     => auth()->id(),
                    'judul'       => $row[0],
                    'isi'         => $row[1],
                    'is_archived' => false,
                ]);
                $jumlah++;
            }
        }

        fclose($handle);

        return redirect('/catatan')->with('sukses', "Berhasil mengimpor {$jumlah} catatan.");
    }
}
