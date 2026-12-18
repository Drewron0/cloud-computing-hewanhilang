<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAnimalRequest;
use App\Jobs\SendAnimalReportReceipt;
use App\Models\Animal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AnimalController extends Controller
{
    /**
     * Display a listing of animals.
     */
    public function index(): View
    {
        $animals = Animal::latest()->orderByDesc('id')->get();

        return view('animals.index', [
            'animals' => $animals,
        ]);
    }

    public function cards(): View
    {
        return view('animals.partials.cards', ['animals' => Animal::latest()->orderByDesc('id')->get()]);
    }

    /**
     * Store a newly created animal registration in storage.
     */
    public function store(StoreAnimalRequest $request): RedirectResponse|JsonResponse
    {
        abort_unless($request->bearerToken(), 401, 'Masuk untuk mengirim laporan.');
        $validated = $request->validated();

        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store('animals', 'public');
        } elseif ($request->filled('temp_photo_path')) {
            $tempPath = $request->input('temp_photo_path');
            if (Storage::disk('public')->exists($tempPath)) {
                $newPath = 'animals/'.basename($tempPath);
                Storage::disk('public')->move($tempPath, $newPath);
                $validated['photo_path'] = $newPath;
            }
        }

        $city = $validated['city'] ?? 'Surabaya';
        $address = $validated['address_detail'] ?? ($validated['district'] ?? '');

        $validated['type'] = 'lost';
        $validated['city'] = $city;
        $validated['address_detail'] = $address;
        $validated['district'] = $address ?: $city;
        $validated['district_label'] = ($address && $address !== $city) ? "{$address}, {$city}" : $city;
        $validated['map_x'] = random_int(20, 80);
        $validated['map_y'] = random_int(20, 80);

        $animal = DB::transaction(function () use ($request, $validated): Animal {
            $animal = Animal::create($validated);
            $animal->forceFill(['receipt_status' => 'pending'])->save();
            SendAnimalReportReceipt::dispatch($animal->id);
            $response = Http::withToken($request->bearerToken())
                ->withHeaders(['apikey' => config('services.supabase.key')])
                ->connectTimeout(4)->timeout(12)
                ->post(rtrim(config('services.supabase.url'), '/').'/rest/v1/animals', [
                    ...$animal->only(['title', 'species', 'city', 'address_detail', 'contact_phone', 'description', 'reward_or_fee']),
                    'reporter_name' => $animal->reporter_name ?: 'Pelapor',
                    'status' => 'lost',
                ]);
            abort_if($response->unauthorized() || $response->forbidden(), 403, 'Masuk kembali untuk mengirim laporan.');
            abort_unless($response->successful(), 503, 'Laporan belum dapat diterbitkan. Coba lagi.');

            return $animal;
        });

        $request->session()->put('last_report_id', $animal->id);
        $request->session()->flash('success', 'Laporan berhasil tersimpan dan sudah terbit di Jelajah Satwa.');

        if ($request->expectsJson()) {
            return response()->json(['id' => $animal->id, 'receipt_status' => 'pending'], 201);
        }

        return redirect()->route('animals.index');
    }

    public function receiptStatus(Request $request): JsonResponse
    {
        $status = Animal::whereKey($request->session()->get('last_report_id'))->value('receipt_status');

        return response()->json(['status' => $status])->header('Cache-Control', 'no-store');
    }
}
