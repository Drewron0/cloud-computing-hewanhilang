<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;

class SupabaseAnimalController extends Controller
{
    /**
     * Sort orders the board may request from PostgREST.
     *
     * @var list<string>
     */
    private const SORT_ORDERS = ['id.desc', 'id.asc', 'title.asc'];

    /**
     * Build an HTTP client configured for the Supabase PostgREST API.
     */
    private function supabase(Request $request): PendingRequest
    {
        $url = rtrim((string) config('services.supabase.url'), '/');
        $key = (string) config('services.supabase.key');
        $bearer = $request->bearerToken() ?: $key;

        return Http::baseUrl("{$url}/rest/v1")
            ->withHeaders([
                'apikey' => $key,
                'Authorization' => "Bearer {$bearer}",
                'Content-Type' => 'application/json',
            ]);
    }

    /**
     * List all lost-animal reports from Supabase with optional filters and sorting.
     */
    public function index(Request $request): JsonResponse
    {
        $query = [
            'select' => '*,sightings(location,seen_at)',
            'sightings.order' => 'seen_at.desc',
        ];

        if ($request->filled('title')) {
            $query['title'] = 'ilike.*'.$request->string('title')->trim().'*';
        }

        if ($request->filled('species') && $request->string('species')->toString() !== 'all') {
            $query['species'] = 'ilike.'.$request->string('species')->trim();
        }

        if ($request->filled('status') && $request->string('status')->toString() !== 'all') {
            $query['status'] = 'eq.'.$request->string('status')->trim();
        }

        $order = $request->string('order')->toString();
        $query['order'] = in_array($order, self::SORT_ORDERS, true) ? $order : 'id.desc';

        $response = $this->supabase($request)->get('/animals', $query);

        if ($response->failed()) {
            return response()->json([
                'error' => $response->json('message') ?? 'Gagal mengambil data hewan dari Supabase.',
            ], $response->status() >= 400 ? $response->status() : 400);
        }

        return response()->json($response->json());
    }

    /**
     * Fetch a single lost-animal report by ID from Supabase.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $response = $this->supabase($request)
            ->withHeaders(['Accept' => 'application/vnd.pgrst.object+json'])
            ->get('/animals', [
                'select' => '*',
                'id' => "eq.{$id}",
            ]);

        if ($response->failed()) {
            return response()->json(['error' => 'Laporan hewan tidak ditemukan.'], 404);
        }

        return response()->json($response->json());
    }

    /**
     * Insert a new lost-animal report into Supabase.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateAnimal($request);

        $response = $this->supabase($request)
            ->withHeaders(['Prefer' => 'return=representation'])
            ->post('/animals', $validated);

        if ($response->failed()) {
            if (! $request->bearerToken() && in_array($response->status(), [401, 403], true)) {
                return response()->json([
                    'error' => 'Silakan login terlebih dahulu untuk membuat laporan.',
                ], 401);
            }

            return response()->json([
                'error' => $response->json('message') ?? 'Gagal menyimpan laporan hewan.',
            ], 400);
        }

        return response()->json($response->json(), 201);
    }

    /**
     * Update an existing lost-animal report in Supabase.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $validated = $this->validateAnimal($request);

        $response = $this->supabase($request)
            ->withHeaders(['Prefer' => 'return=representation'])
            ->patch("/animals?id=eq.{$id}", $validated);

        if ($response->failed()) {
            return response()->json([
                'error' => $response->json('message') ?? 'Gagal memperbarui laporan hewan.',
            ], 400);
        }

        if (empty($response->json())) {
            return $this->noRowsAffectedResponse($request);
        }

        return response()->json($response->json());
    }

    /**
     * Delete a lost-animal report from Supabase.
     */
    public function destroy(Request $request, string $id): Response|JsonResponse
    {
        $response = $this->supabase($request)
            ->withHeaders(['Prefer' => 'return=representation'])
            ->delete("/animals?id=eq.{$id}");

        if ($response->failed()) {
            return response()->json([
                'error' => $response->json('message') ?? 'Gagal menghapus laporan hewan.',
            ], 400);
        }

        if (empty($response->json())) {
            return $this->noRowsAffectedResponse($request);
        }

        return response()->noContent();
    }

    /**
     * Respond when Supabase changed no rows: the row is missing or Row Level Security hid it from a guest.
     */
    private function noRowsAffectedResponse(Request $request): JsonResponse
    {
        if (! $request->bearerToken()) {
            return response()->json([
                'error' => 'Silakan login terlebih dahulu untuk mengubah atau menghapus laporan.',
            ], 401);
        }

        return response()->json([
            'error' => 'Hanya pelapor yang bisa mengubah atau menghapus laporan ini.',
        ], 403);
    }

    /**
     * List the sightings residents sent for one lost animal, newest first.
     */
    public function sightings(Request $request, string $id): JsonResponse
    {
        $response = $this->supabase($request)->get('/sightings', [
            'select' => '*',
            'animal_id' => "eq.{$id}",
            'order' => 'seen_at.desc',
        ]);

        if ($response->failed()) {
            return response()->json([
                'error' => $response->json('message') ?? 'Gagal mengambil laporan penampakan.',
            ], 400);
        }

        return response()->json($response->json());
    }

    /**
     * Store a sighting of a lost animal sent by a signed-in resident.
     */
    public function storeSighting(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'reporter_name' => ['required', 'string', 'max:100'],
            'location' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'seen_at' => ['nullable', 'date', 'before_or_equal:+5 minutes'],
        ]);

        $payload = array_filter(
            [...$validated, 'animal_id' => (int) $id],
            fn (mixed $value): bool => $value !== null,
        );

        $response = $this->supabase($request)
            ->withHeaders(['Prefer' => 'return=representation'])
            ->post('/sightings', $payload);

        if ($response->failed()) {
            if (! $request->bearerToken() && in_array($response->status(), [401, 403], true)) {
                return response()->json([
                    'error' => 'Silakan login terlebih dahulu untuk mengirim penampakan.',
                ], 401);
            }

            return response()->json([
                'error' => $response->json('message') ?? 'Gagal mengirim laporan penampakan.',
            ], 400);
        }

        return response()->json($response->json(), 201);
    }

    /**
     * Validate lost-animal report payload.
     *
     * @return array<string, mixed>
     */
    private function validateAnimal(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'species' => ['required', 'string', 'max:100'],
            'reporter_name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'address_detail' => ['required', 'string', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:50'],
            'reward_or_fee' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:lost,found'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
