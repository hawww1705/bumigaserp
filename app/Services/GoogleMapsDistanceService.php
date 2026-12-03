<?php

namespace App\Services;

use App\Models\DistanceCache;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menghitung jarak jalan sekali jalan (km) dari Mother Station (Pengaturan) ke lokasi klien
 * menggunakan Google Routes API (server key terpisah), dengan cache database dan fallback manual.
 */
class GoogleMapsDistanceService
{
    public function calculateDistance(
        float $destLat,
        float $destLng,
        bool $forceRefresh = false,
        ?float $originLat = null,
        ?float $originLng = null
    ): array {
        $origin = Setting::originStation();
        $oLat = $originLat ?? $origin['lat'];
        $oLng = $originLng ?? $origin['lng'];

        if ($oLat === null || $oLng === null) {
            return [
                'ok' => false,
                'source' => 'manual',
                'cached' => false,
                'distance_km' => null,
                'duration_text' => null,
                'encoded_polyline' => null,
                'calculated_at' => null,
                'message' => 'Koordinat titik asal (Mother Station) belum diatur di menu Pengaturan. Silakan isi jarak secara manual.',
            ];
        }

        $cacheKey = $this->makeCacheKey($oLat, $oLng, $destLat, $destLng);

        if (! $forceRefresh) {
            $cached = DistanceCache::query()->where('cache_key', $cacheKey)->first();
            if ($cached) {
                return [
                    'ok' => true,
                    'source' => 'google',
                    'cached' => true,
                    'distance_km' => (float) $cached->distance_km,
                    'duration_text' => $cached->duration_text,
                    'encoded_polyline' => $cached->encoded_polyline,
                    'calculated_at' => $cached->calculated_at?->toIso8601String(),
                    'message' => 'Jarak diambil dari cache perhitungan Google Maps.',
                ];
            }
        }

        $serverKey = (string) config('services.google_maps.server_key', '');
        if (trim($serverKey) === '') {
            return [
                'ok' => false,
                'source' => 'manual',
                'cached' => false,
                'distance_km' => null,
                'duration_text' => null,
                'encoded_polyline' => null,
                'calculated_at' => null,
                'message' => 'GOOGLE_MAPS_SERVER_KEY belum diisi di .env. Sistem tetap berjalan dengan input jarak manual.',
            ];
        }

        try {
            $result = $this->callRoutesApi($serverKey, $oLat, $oLng, $destLat, $destLng);

            if (! $result['ok']) {
                // Fallback ke Distance Matrix API jika Routes API belum diaktifkan di project GCP
                $result = $this->callDistanceMatrixApi($serverKey, $oLat, $oLng, $destLat, $destLng);
            }

            if (! $result['ok']) {
                return [
                    'ok' => false,
                    'source' => 'manual',
                    'cached' => false,
                    'distance_km' => null,
                    'duration_text' => null,
                    'encoded_polyline' => null,
                    'calculated_at' => null,
                    'message' => $result['message'] ?? 'Gagal menghitung jarak dari Google Maps. Silakan masukkan jarak manual.',
                ];
            }

            $now = now();
            DistanceCache::query()->updateOrCreate(
                ['cache_key' => $cacheKey],
                [
                    'origin_lat' => $oLat,
                    'origin_lng' => $oLng,
                    'dest_lat' => $destLat,
                    'dest_lng' => $destLng,
                    'distance_km' => $result['distance_km'],
                    'duration_text' => $result['duration_text'],
                    'encoded_polyline' => $result['encoded_polyline'],
                    'provider' => $result['provider'],
                    'raw_response' => $result['raw'] ?? null,
                    'calculated_at' => $now,
                ]
            );

            return [
                'ok' => true,
                'source' => 'google',
                'cached' => false,
                'distance_km' => $result['distance_km'],
                'duration_text' => $result['duration_text'],
                'encoded_polyline' => $result['encoded_polyline'],
                'calculated_at' => $now->toIso8601String(),
                'message' => 'Jarak jalan berhasil dihitung melalui Google Maps.',
            ];
        } catch (Throwable $e) {
            Log::warning('Google Maps distance calculation failed', [
                'error' => $e->getMessage(),
                'origin' => [$oLat, $oLng],
                'dest' => [$destLat, $destLng],
            ]);

            return [
                'ok' => false,
                'source' => 'manual',
                'cached' => false,
                'distance_km' => null,
                'duration_text' => null,
                'encoded_polyline' => null,
                'calculated_at' => null,
                'message' => 'Layanan Google Maps sedang tidak dapat dijangkau. Gunakan input jarak manual.',
            ];
        }
    }

    private function callRoutesApi(string $key, float $oLat, float $oLng, float $dLat, float $dLng): array
    {
        $response = Http::timeout(8)
            ->withHeaders([
                'X-Goog-Api-Key' => $key,
                'X-Goog-FieldMask' => 'routes.distanceMeters,routes.duration,routes.polyline.encodedPolyline',
            ])
            ->post('https://routes.googleapis.com/directions/v2:computeRoutes', [
                'origin' => [
                    'location' => ['latLng' => ['latitude' => $oLat, 'longitude' => $oLng]],
                ],
                'destination' => [
                    'location' => ['latLng' => ['latitude' => $dLat, 'longitude' => $dLng]],
                ],
                'travelMode' => 'DRIVE',
                'routingPreference' => 'TRAFFIC_UNAWARE',
                'languageCode' => 'id',
                'units' => 'METRIC',
            ]);

        if (! $response->successful()) {
            return ['ok' => false, 'message' => 'Routes API menolak permintaan (' . $response->status() . ').'];
        }

        $data = $response->json();
        $route = $data['routes'][0] ?? null;
        if (! $route || ! isset($route['distanceMeters'])) {
            return ['ok' => false, 'message' => 'Rute tidak ditemukan oleh Routes API.'];
        }

        $distanceKm = round(((float) $route['distanceMeters']) / 1000, 2);
        $durationText = $this->formatSecondsDuration($route['duration'] ?? null);

        return [
            'ok' => true,
            'provider' => 'google_routes',
            'distance_km' => $distanceKm,
            'duration_text' => $durationText,
            'encoded_polyline' => $route['polyline']['encodedPolyline'] ?? null,
            'raw' => $data,
        ];
    }

    private function callDistanceMatrixApi(string $key, float $oLat, float $oLng, float $dLat, float $dLng): array
    {
        $response = Http::timeout(8)->get('https://maps.googleapis.com/maps/api/distancematrix/json', [
            'origins' => "{$oLat},{$oLng}",
            'destinations' => "{$dLat},{$dLng}",
            'mode' => 'driving',
            'language' => 'id',
            'key' => $key,
        ]);

        if (! $response->successful()) {
            return ['ok' => false, 'message' => 'Distance Matrix API gagal (' . $response->status() . ').'];
        }

        $data = $response->json();
        $element = $data['rows'][0]['elements'][0] ?? null;
        if (! $element || ($element['status'] ?? '') !== 'OK') {
            return ['ok' => false, 'message' => 'Rute tidak ditemukan oleh Distance Matrix API.'];
        }

        $distanceKm = round(((float) $element['distance']['value']) / 1000, 2);

        return [
            'ok' => true,
            'provider' => 'google_distance_matrix',
            'distance_km' => $distanceKm,
            'duration_text' => $element['duration']['text'] ?? null,
            'encoded_polyline' => null,
            'raw' => $data,
        ];
    }

    private function formatSecondsDuration(?string $duration): ?string
    {
        if (! $duration || ! preg_match('/^(\d+)s$/', $duration, $m)) {
            return null;
        }

        $seconds = (int) $m[1];
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($hours > 0) {
            return "{$hours} jam {$minutes} menit";
        }

        return "{$minutes} menit";
    }

    private function makeCacheKey(float $oLat, float $oLng, float $dLat, float $dLng): string
    {
        $sig = sprintf('%.5f,%.5f->%.5f,%.5f', $oLat, $oLng, $dLat, $dLng);

        return hash('sha256', $sig);
    }
}
