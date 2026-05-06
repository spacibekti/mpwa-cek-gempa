<?php

namespace Plugins\CekGempa\Services;

use Illuminate\Support\Facades\Http;

class BmkgGempaService
{
    const FEED_URL = 'https://data.bmkg.go.id/DataMKG/TEWS/autogempa.xml';
    const SHAKEMAP_BASE = 'https://data.bmkg.go.id/DataMKG/TEWS/';

    /**
     * Fetch and parse the latest earthquake from BMKG TEWS feed.
     *
     * @return array|null  Returns parsed earthquake data or null on failure.
     */
    public function latest(): ?array
    {
        try {
            $response = Http::timeout(10)->get(self::FEED_URL);

            if (!$response->successful()) {
                return null;
            }

            $xml = simplexml_load_string($response->body(), 'SimpleXMLElement', LIBXML_NOCDATA);

            if ($xml === false) {
                return null;
            }

            $gempa = $xml->gempa ?? null;

            if (!$gempa) {
                return null;
            }

            $tanggal  = trim((string) ($gempa->Tanggal ?? ''));
            $jam      = trim((string) ($gempa->Jam ?? ''));
            $magnitude = trim((string) ($gempa->Magnitude ?? ''));
            $kedalaman = trim((string) ($gempa->Kedalaman ?? ''));
            $lintang   = trim((string) ($gempa->Lintang ?? ''));
            $bujur     = trim((string) ($gempa->Bujur ?? ''));
            $wilayah   = trim((string) ($gempa->Wilayah ?? ''));
            $potensi   = trim((string) ($gempa->Potensi ?? ''));
            $dirasakan = trim((string) ($gempa->Dirasakan ?? ''));
            $shakemap  = trim((string) ($gempa->Shakemap ?? ''));

            // Build signature to detect new events
            $signature = md5($tanggal . $jam . $magnitude . $lintang . $bujur);

            // Google Maps link
            $mapsUrl = '';
            if ($lintang && $bujur) {
                $mapsUrl = 'https://maps.google.com/?q=' . urlencode($lintang . ',' . $bujur);
            }

            // Shakemap full URL
            $shakemapUrl = $shakemap ? self::SHAKEMAP_BASE . $shakemap : null;

            return [
                'tanggal'     => $tanggal,
                'jam'         => $jam,
                'datetime'    => $tanggal . ' ' . $jam,
                'magnitude'   => $magnitude,
                'kedalaman'   => $kedalaman,
                'lintang'     => $lintang,
                'bujur'       => $bujur,
                'wilayah'     => $wilayah,
                'potensi'     => $potensi,
                'dirasakan'   => $dirasakan,
                'shakemap'    => $shakemapUrl,
                'maps_url'    => $mapsUrl,
                'signature'   => $signature,
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Format earthquake data as a WhatsApp-ready text message.
     */
    public function formatMessage(array $data): string
    {
        $lines = [];
        $lines[] = '🌍 *INFO GEMPA TERKINI - BMKG*';
        $lines[] = '';
        $lines[] = '📅 Waktu   : ' . $data['datetime'];
        $lines[] = '📊 Magnitudo: ' . $data['magnitude'] . ' SR';
        $lines[] = '🔽 Kedalaman: ' . $data['kedalaman'];
        $lines[] = '📍 Wilayah  : ' . $data['wilayah'];

        if ($data['potensi']) {
            $lines[] = '⚠️ Potensi  : ' . $data['potensi'];
        }

        if ($data['dirasakan']) {
            $lines[] = '🤲 Dirasakan: ' . $data['dirasakan'];
        }

        if ($data['maps_url']) {
            $lines[] = '🗺️ Maps     : ' . $data['maps_url'];
        }

        return implode("\n", $lines);
    }
}
