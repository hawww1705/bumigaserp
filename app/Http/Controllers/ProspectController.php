<?php

namespace App\Http\Controllers;

use App\Models\Prospect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProspectController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());

        $prospects = Prospect::query()
            ->withCount('quotations')
            ->when($search !== '', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('kota', 'like', "%{$search}%")
                    ->orWhere('bidang_usaha', 'like', "%{$search}%")
                    ->orWhere('kontak_pic', 'like', "%{$search}%");
            })
            ->orderBy('nama')
            ->paginate(12)
            ->withQueryString();

        return view('prospects.index', [
            'prospects' => $prospects,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('prospects.form', [
            'prospect' => new Prospect(),
            'isEdit' => false,
            'mapsBrowserKey' => (string) config('services.google_maps.browser_key', ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateProspect($request);
        $data['created_by'] = $request->user()->id;

        $prospect = Prospect::query()->create($data);

        return redirect()
            ->route('prospects.index')
            ->with('success', "Prospek \"{$prospect->nama}\" berhasil ditambahkan.");
    }

    public function edit(Prospect $prospect): View
    {
        return view('prospects.form', [
            'prospect' => $prospect,
            'isEdit' => true,
            'mapsBrowserKey' => (string) config('services.google_maps.browser_key', ''),
        ]);
    }

    public function update(Request $request, Prospect $prospect): RedirectResponse
    {
        $data = $this->validateProspect($request);
        $prospect->update($data);

        return redirect()
            ->route('prospects.index')
            ->with('success', "Data prospek \"{$prospect->nama}\" berhasil diperbarui.");
    }

    public function destroy(Prospect $prospect): RedirectResponse
    {
        if ($prospect->quotations()->exists()) {
            return back()->with('error', 'Prospek ini sudah memiliki penawaran sehingga tidak dapat dihapus.');
        }

        $nama = $prospect->nama;
        $prospect->delete();

        return redirect()
            ->route('prospects.index')
            ->with('success', "Prospek \"{$nama}\" telah dihapus.");
    }

    private function validateProspect(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:180'],
            'bidang_usaha' => ['nullable', 'string', 'max:150'],
            'kota' => ['nullable', 'string', 'max:120'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'kontak_pic' => ['nullable', 'string', 'max:120'],
            'no_wa' => ['nullable', 'string', 'max:40'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama.required' => 'Nama klien / prospek wajib diisi.',
        ]);
    }
}
