<?php

namespace App\Libraries;

class ShippingService
{
    public static function getSupportedCities(): array
    {
        return [
            'CGK' => ['city' => 'Jakarta Selatan', 'province' => 'DKI Jakarta', 'zone' => 1, 'rajaongkir_id' => 153],
            'JKT' => ['city' => 'Jakarta Pusat', 'province' => 'DKI Jakarta', 'zone' => 1, 'rajaongkir_id' => 152],
            'BDO' => ['city' => 'Bandung', 'province' => 'Jawa Barat', 'zone' => 1, 'rajaongkir_id' => 23],
            'TNG' => ['city' => 'Tangerang', 'province' => 'Banten', 'zone' => 1, 'rajaongkir_id' => 456],
            'DPK' => ['city' => 'Depok', 'province' => 'Jawa Barat', 'zone' => 1, 'rajaongkir_id' => 115],
            'SRG' => ['city' => 'Semarang', 'province' => 'Jawa Tengah', 'zone' => 2, 'rajaongkir_id' => 399],
            'JOG' => ['city' => 'Yogyakarta', 'province' => 'DI Yogyakarta', 'zone' => 2, 'rajaongkir_id' => 501],
            'SUB' => ['city' => 'Surabaya', 'province' => 'Jawa Timur', 'zone' => 2, 'rajaongkir_id' => 444],
            'MLG' => ['city' => 'Malang', 'province' => 'Jawa Timur', 'zone' => 2, 'rajaongkir_id' => 256],
            'DPS' => ['city' => 'Denpasar', 'province' => 'Bali', 'zone' => 3, 'rajaongkir_id' => 114],
            'PLM' => ['city' => 'Palembang', 'province' => 'Sumatera Selatan', 'zone' => 3, 'rajaongkir_id' => 327],
            'MES' => ['city' => 'Medan', 'province' => 'Sumatera Utara', 'zone' => 4, 'rajaongkir_id' => 278],
            'BTJ' => ['city' => 'Banda Aceh', 'province' => 'Aceh', 'zone' => 4, 'rajaongkir_id' => 20],
            'UPG' => ['city' => 'Makassar', 'province' => 'Sulawesi Selatan', 'zone' => 4, 'rajaongkir_id' => 254],
            'BPN' => ['city' => 'Balikpapan', 'province' => 'Kalimantan Timur', 'zone' => 4, 'rajaongkir_id' => 19],
        ];
    }

    /**
     * Calculates shipping rates via live RajaOngkir API if configured,
     * or falls back to clearly labeled Development Shipping Simulation.
     *
     * @return array{is_simulated: bool, label: string, options: list<array<string, mixed>>}
     */
    public static function calculateRates(string $originCode, string $destCode, int $weightGram): array
    {
        $weightGram = max(100, $weightGram);
        $apiKey     = trim((string) env('shipping.rajaongkirKey', ''));
        $cities     = self::getSupportedCities();

        $origin = $cities[$originCode] ?? $cities['CGK'];
        $dest   = $cities[$destCode] ?? $cities['CGK'];

        if ($apiKey !== '' && ENVIRONMENT !== 'testing') {
            $liveOptions = self::fetchRajaOngkir($apiKey, (int) $origin['rajaongkir_id'], (int) $dest['rajaongkir_id'], $weightGram);
            if (! empty($liveOptions)) {
                return [
                    'is_simulated' => false,
                    'label'        => 'Tarif Resmi API RajaOngkir',
                    'options'      => $liveOptions,
                ];
            }
        }

        // Clearly labeled Development Zone Simulator (never unlabeled fake rates in production)
        $kg       = max(1, (int) ceil($weightGram / 1000));
        $zoneDiff = abs((int) $origin['zone'] - (int) $dest['zone']);
        $sameCity = ($originCode === $destCode);
        $baseRate = $sameCity ? 10000 : (14000 + ($zoneDiff * 9000));

        $options = [
            [
                'key'          => 'jne:REG',
                'courier_code' => 'jne',
                'courier_name' => 'JNE Express',
                'service_code' => 'REG',
                'service_name' => 'Layanan Reguler (Simulasi Dev)',
                'cost'         => (float) ($baseRate * $kg),
                'etd'          => $sameCity ? '1-2 Hari' : ((2 + $zoneDiff) . '-' . (3 + $zoneDiff) . ' Hari'),
                'is_simulated' => 1,
            ],
            [
                'key'          => 'jne:YES',
                'courier_code' => 'jne',
                'courier_name' => 'JNE Express',
                'service_code' => 'YES',
                'service_name' => 'Yakin Esok Sampai (Simulasi Dev)',
                'cost'         => (float) (round($baseRate * 1.65, -2) * $kg),
                'etd'          => $sameCity ? '1 Hari' : '1-2 Hari',
                'is_simulated' => 1,
            ],
            [
                'key'          => 'jnt:EZ',
                'courier_code' => 'jnt',
                'courier_name' => 'J&T Express',
                'service_code' => 'EZ',
                'service_name' => 'Regular EZ (Simulasi Dev)',
                'cost'         => (float) (($baseRate + 1000) * $kg),
                'etd'          => $sameCity ? '1-2 Hari' : ((2 + $zoneDiff) . '-' . (4 + $zoneDiff) . ' Hari'),
                'is_simulated' => 1,
            ],
            [
                'key'          => 'sicepat:REG',
                'courier_code' => 'sicepat',
                'courier_name' => 'SiCepat Ekspres',
                'service_code' => 'REG',
                'service_name' => 'SiUntung Reguler (Simulasi Dev)',
                'cost'         => (float) (max(9000, $baseRate - 1000) * $kg),
                'etd'          => $sameCity ? '1-2 Hari' : ((2 + $zoneDiff) . '-' . (3 + $zoneDiff) . ' Hari'),
                'is_simulated' => 1,
            ],
            [
                'key'          => 'pos:KILAT',
                'courier_code' => 'pos',
                'courier_name' => 'Pos Indonesia',
                'service_code' => 'KILAT',
                'service_name' => 'Pos Kilat Khusus (Simulasi Dev)',
                'cost'         => (float) (max(8500, $baseRate - 1500) * $kg),
                'etd'          => (2 + $zoneDiff) . '-' . (5 + $zoneDiff) . ' Hari',
                'is_simulated' => 1,
            ],
        ];

        return [
            'is_simulated' => true,
            'label'        => 'Mode Simulasi Pengiriman Development (API RajaOngkir belum dikonfigurasi)',
            'options'      => $options,
        ];
    }

    public static function resolveSelectedOption(string $originCode, string $destCode, int $weightGram, string $selectedKey): array
    {
        $calc = self::calculateRates($originCode, $destCode, $weightGram);
        foreach ($calc['options'] as $opt) {
            if ($opt['key'] === $selectedKey) {
                return $opt;
            }
        }
        return $calc['options'][0];
    }

    public static function appendTrackingEvent(?string $existingJson, string $status, string $title, string $location): string
    {
        $history = [];
        if (! empty($existingJson)) {
            $decoded = json_decode($existingJson, true);
            if (is_array($decoded)) {
                $history = $decoded;
            }
        }
        array_unshift($history, [
            'timestamp' => date('Y-m-d H:i:s'),
            'status'    => $status,
            'title'     => $title,
            'location'  => $location,
        ]);
        return json_encode($history, JSON_UNESCAPED_UNICODE);
    }

    protected static function fetchRajaOngkir(string $apiKey, int $originId, int $destId, int $weightGram): array
    {
        try {
            $options = [];
            foreach (['jne', 'pos'] as $courier) {
                $ch = curl_init('https://api.rajaongkir.com/starter/cost');
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST           => true,
                    CURLOPT_TIMEOUT        => 6,
                    CURLOPT_POSTFIELDS     => http_build_query([
                        'origin'      => $originId,
                        'destination' => $destId,
                        'weight'      => $weightGram,
                        'courier'     => $courier,
                    ]),
                    CURLOPT_HTTPHEADER => [
                        'content-type: application/x-www-form-urlencoded',
                        'key: ' . $apiKey,
                    ],
                ]);
                $resp = curl_exec($ch);
                curl_close($ch);
                if (! $resp) {
                    continue;
                }
                $data = json_decode($resp, true);
                $results = $data['rajaongkir']['results'] ?? [];
                foreach ($results as $res) {
                    foreach ($res['costs'] ?? [] as $svc) {
                        $costVal = $svc['cost'][0]['value'] ?? 0;
                        $etdVal  = $svc['cost'][0]['etd'] ?? '2-4';
                        if ($costVal > 0) {
                            $options[] = [
                                'key'          => strtolower($res['code']) . ':' . $svc['service'],
                                'courier_code' => strtolower($res['code']),
                                'courier_name' => $res['name'],
                                'service_code' => $svc['service'],
                                'service_name' => $svc['description'],
                                'cost'         => (float) $costVal,
                                'etd'          => $etdVal . ' Hari',
                                'is_simulated' => 0,
                            ];
                        }
                    }
                }
            }
            return $options;
        } catch (\Throwable $e) {
            return [];
        }
    }
}
