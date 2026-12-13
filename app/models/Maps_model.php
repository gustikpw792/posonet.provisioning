<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require 'vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class Maps_model extends CI_Model {
    
    private $client;
    
    public function __construct() {
        parent::__construct();
        $this->load->database();
        
        // Inisialisasi Guzzle Client
        $this->client = new Client([
            'timeout' => 10,
            'allow_redirects' => [
                'max' => 5,
                'strict' => true,
                'referer' => true,
                'protocols' => ['http', 'https'],
                'track_redirects' => true,
                ],
            // 'verify' => false, // Tambahkan baris ini HANYA untuk testing lokal
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.5',
            ]
        ]);
    }
    
    /**
     * Ambil semua data link dari database
     */
    public function get_all_maps_links() {
        // Sesuaikan dengan nama tabel dan kolom Anda
        $query = $this->db->query("SELECT id_pelanggan, no_pelanggan,nama_pelanggan, lokasi_map,latitude,longitude 
        FROM pelanggan 
        WHERE lokasi_map != '' AND (latitude = '' OR longitude ='')");
        return $query->result_array();
    }

    /**
     * Update data dengan latitude dan longitude
     * @latitude float
     */
    public function update_coordinates($id, $latitude, $longitude) {
        $data = [
            'latitude' => $latitude,
            'longitude' => $longitude,
            // 'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $this->db->where('id_pelanggan', $id);
        return $this->db->update('pelanggan', $data);
    }
    
    /**
     * Ekstrak koordinat dari URL Google Maps
     */
    public function extract_coordinates($url) {
        if (empty($url)) {
            return [
                'error' => 'Koordinat tidak ditemukan',
                'url_decode' => '',
                'url' => $url,
                'latitude' => '',
                'longitude' => '',
            ];
        }

        try {
            // 1. Ikuti redirect untuk mendapatkan URL akhir
            $response = $this->client->get($url, [
                'on_stats' => function (\GuzzleHttp\TransferStats $stats) use (&$effectiveUrl) {
                    $effectiveUrl = $stats->getEffectiveUri()->__toString();
                }
            ]);
            
            // 2. Parse URL untuk mendapatkan koordinat
            $coordinates = $this->parse_coordinates($effectiveUrl);
            // $coordinates = $effectiveUrl;
            
            return $coordinates;
            
        } catch (RequestException $e) {
            log_message('error', 'Guzzle Error: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Parse koordinat dari berbagai format URL Google Maps
     */
    public function parse_coordinates($url) {

    // Decode URL jika perlu
    $url = str_replace(' ','',urldecode($url));
        // Pattern untuk mencari koordinat dalam berbagai format
        // 1. Cek Format Pertama: //@lat,lng
        if (preg_match('/@(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/', $url, $matches)) {
            return [
                'latitude'  => $matches[1],
                'longitude' => $matches[2]
            ];
        }

        // 2. Cek Format Kedua: !3dlat!4dlng
        if (preg_match('/!3d(-?\d+(?:\.\d+)?)\!4d(-?\d+(?:\.\d+)?)/', $url, $matches)) {
            // var_dump($matches);

            return [
                'latitude'  => $matches[1],
                'longitude' => $matches[2]
            ];
        }

        // https://maps.app.goo.gl/3r3R1qp7DJRGH8AX8
        // https://www.google.com/maps/search/-2.123158,+120.704909?entry=tts
        if (preg_match('/\/search\/(.*?\d+\.\d+,.*?\d+\.\d+)/', $url, $matches)) {
            // var_dump($matches);

            return [
                'latitude'  => explode(',', $matches[1])[0],
                'longitude' => explode(',', $matches[1])[1],
            ];
        }

        // https://maps.app.goo.gl/4YSaE1ek15mFYFNs5
        // https://www.google.com/maps/place/-2.072461,120.681886/data=!4m6!3m5!1s0!7e2!8m2!3d-2.0724606!4d120.6818862?utm_source=mstt_1&entry=gps&coh=192189&g_ep=CAESBzI1LjE5LjYYACD67A0qdSw5NDI1OTU1MSw5NDIyMzI5OSw5NDIxNjQxMyw5NDIxMjQ5Niw5NDIwNzM5NCw5NDIwNzUwNiw5NDIwODUwNiw5NDIxNzUyMyw5NDIxODY1Myw5NDIyOTgzOSw0NzA4NDM5Myw5NDIxMzIwMCw5NDI1ODMyNUICSUQ%3D&skid=cfcdff39-4f0d-4d3b-a522-6a9f6861ed4f
        if (preg_match('/\/place\/(.*?\d+\.\d+,.*?\d+\.\d+)\/data/', $url, $matches)) {
            var_dump($matches);

            return [
                'latitude'  => explode(',', $matches[1])[0],
                'longitude' => explode(',', $matches[1])[1],
            ];
        }

        // https://goo.gl/maps/uNF89z8kYcbvXJAHA
        // https://www.google.com/maps/place/2%C2%B007'24.9%22S+120%C2%B042'16.7%22E/@-2.1235807,120.7040948,189m/data=!3m2!1e3!4b1!4m6!3m5!1s0x0:0x0!7e2!8m2!3d-2.1235821!4d120.7046425?shorturl=1
        if (preg_match('/place\/.*?\/@(-?\d+\.\d+,-?\d+\.\d+).*?\//', $url, $matches)) {
            var_dump($matches);

            return [
                'latitude'  => explode(',', $matches[1])[0],
                'longitude' => explode(',', $matches[1])[1],
            ];
        }

        return [
            'latitude'  => null,
            'longitude' => null,
        ]; // Jika kedua pola tidak cocok
        
    }
    
    /**
     * Proses batch semua data
     */
    public function process_all_data() {
        $results = [];
        $data = $this->get_all_maps_links();
        
        foreach ($data as $item) {
            $url = urldecode($item['lokasi_map']); // Sesuaikan dengan nama kolom
            
            // Ekstrak koordinat
            $coordinates = $this->extract_coordinates($url);
            
            if (!isset($coordinates['error'])) {
                // Update database
                $this->update_coordinates(
                    $item['id_pelanggan'],
                    $coordinates['latitude'],
                    $coordinates['longitude']
                );
                
                $results[] = [
                    'id' => $item['id_pelanggan'],
                    'latitude' => $coordinates['latitude'],
                    'longitude' => $coordinates['longitude'],
                    'status' => 'success'
                ];
            } else {
                $results[] = [
                    'id' => $item['id_pelanggan'],
                    'error' => $coordinates['error'],
                    'status' => 'failed'
                ];
            }
            
            // Delay untuk menghindari blokir (opsional)
            usleep(500000); // 0.5 detik
        }
        
        return $results;
    }

    public function haversine()
    {
        $acuan = $this->config->item('koordinat_acuan');
        // 1. Koordinat Acuan (Titik Awal)
        $lat_acuan = $acuan['lat_acuan']; // Contoh: Jakarta Pusat
        $lng_acuan = $acuan['lng_acuan'];

        // 2. Data Lokasi yang akan diurutkan
        // $daftar_lokasi = [
        //     ["nama" => "Ancol", "lat" => -6.126233, "lng" => 106.840742],
        //     ["nama" => "Borobudur", "lat" => -7.607865, "lng" => 110.203714],
        //     ["nama" => "Monas", "lat" => -6.175392, "lng" => 106.827153],
        //     ["nama" => "Taman Mini", "lat" => -6.302446, "lng" => 106.895155]
        // ];
        $daftar_lokasi = $this->data_json();
        // echo json_encode($daftar_lokasi);
        // return;
        // 3. Fungsi Rumus Haversine untuk menghitung jarak (Hasil dalam Kilometer)
        function hitungJarakHaversine($lat1, $lon1, $lat2, $lon2)
        {
            $earth_radius = 6371; // Jari-jari bumi dalam kilometer

            $dLat = deg2rad($lat2 - $lat1);
            $dLon = deg2rad($lon2 - $lon1);

            $a = sin($dLat / 2) * sin($dLat / 2) +
                cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
                sin($dLon / 2) * sin($dLon / 2);

            $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

            return $earth_radius * $c; // Jarak dalam KM
        }

        // 4. Hitung jarak untuk setiap lokasi dan masukkan ke dalam array
        foreach ($daftar_lokasi as $key => $lokasi) {
            $daftar_lokasi[$key]['jarak_km'] = hitungJarakHaversine($lat_acuan, $lng_acuan, $lokasi['latitude'], $lokasi['longitude']);
        }

        // 5. Urutkan berdasarkan jarak dari yang PALING JAUH ke paling dekat
        usort($daftar_lokasi, function ($a, $b) {
            // Gunakan $b - $a untuk Paling Jauh -> Paling Dekat (Descending)
            // Jika ingin Paling Dekat -> Paling Jauh, ubah menjadi $a['jarak_km'] <=> $b['jarak_km']
            return $a['jarak_km'] <=> $b['jarak_km'];
        });

        // 6. ISI VARIABEL 'sort' BERDASARKAN NO URUT (1, 2, 3, dst.)
        $data_update    = [];
        $sort_start     = 100;
        foreach ($daftar_lokasi as $index => $lokasi) {
            $data_update[$index]['id_pelanggan'] = $sort_start++; // $index dimulai dari 0, jadi ditambah 1
            $data_update[$index]['sort'] = $sort_start++; // $index dimulai dari 0, jadi ditambah 1
        }

        // 6. Tampilkan Hasil
        echo "<h3>Urutan Lokasi dari yang Paling Dekat dari Acuan:</h3>";
        echo "<pre>";
        print_r($daftar_lokasi);
        echo "</pre>";
    }


    public function data_json()
    {
        $this->db->select('id_pelanggan,nama_pelanggan,latitude,longitude,sort');
        $this->db->where('id_wilayah',85);
        $query = $this->db->get('pelanggan');
        return $query->result_array();

        return $pelanggan = array(
            array(
                "id_pelanggan" => 2,
                "no_pelanggan" => "800",
                "nama_pelanggan" => "FANDY",
                "sort" => 103,
                "latitude" => "-2.1459992",
                "longitude" => "120.73488789999999",
            ),
            array(
                "id_pelanggan" => 3,
                "no_pelanggan" => "801",
                "nama_pelanggan" => "EVA MOTOR L",
                "sort" => 102,
                "latitude" => "-2.146283",
                "longitude" => "120.734734",
            ),
            array(
                "id_pelanggan" => 7,
                "no_pelanggan" => "802",
                "nama_pelanggan" => "DILAA TUMONGGI",
                "sort" => 109,
                "latitude" => "-2.144212",
                "longitude" => "120.740475",
            ),
            array(
                "id_pelanggan" => 14,
                "no_pelanggan" => "803",
                "nama_pelanggan" => "NUR ROHMAN",
                "sort" => 120,
                "latitude" => "-2.146790",
                "longitude" => "120.742737",
            ),
            array(
                "id_pelanggan" => 15,
                "no_pelanggan" => "804",
                "nama_pelanggan" => "AZAS SABABA",
                "sort" => 204,
                "latitude" => "-2.147987",
                "longitude" => "120.747231",
            ),
            array(
                "id_pelanggan" => 16,
                "no_pelanggan" => "805",
                "nama_pelanggan" => "ALINDI",
                "sort" => 202,
                "latitude" => "-2.147601",
                "longitude" => "120.747153",
            ),
            array(
                "id_pelanggan" => 17,
                "no_pelanggan" => "806",
                "nama_pelanggan" => "MAS DUKI",
                "sort" => 206,
                "latitude" => "-2.147378",
                "longitude" => "120.747940",
            ),
            array(
                "id_pelanggan" => 18,
                "no_pelanggan" => "807",
                "nama_pelanggan" => "NURDIN",
                "sort" => 201,
                "latitude" => "-2.14743",
                "longitude" => "120.74682",
            ),
            array(
                "id_pelanggan" => 19,
                "no_pelanggan" => "808",
                "nama_pelanggan" => "AHMAD SYARIF ARJUN",
                "sort" => 250,
                "latitude" => "-2.1532046",
                "longitude" => "120.75652029999999",
            ),
            array(
                "id_pelanggan" => 20,
                "no_pelanggan" => "809",
                "nama_pelanggan" => "SITI NURHALIMAH",
                "sort" => 121,
                "latitude" => "-2.146954",
                "longitude" => "120.743483",
            ),
            array(
                "id_pelanggan" => 21,
                "no_pelanggan" => "810",
                "nama_pelanggan" => "DALLEK",
                "sort" => 205,
                "latitude" => "-2.14786",
                "longitude" => "120.74772",
            ),
            array(
                "id_pelanggan" => 22,
                "no_pelanggan" => "811",
                "nama_pelanggan" => "MISWADI",
                "sort" => 210,
                "latitude" => "-2.14714",
                "longitude" => "120.74989",
            ),
            array(
                "id_pelanggan" => 23,
                "no_pelanggan" => "812",
                "nama_pelanggan" => "JIHAN ARIF HIDAYAT",
                "sort" => 207,
                "latitude" => "-2.14738",
                "longitude" => "120.74925",
            ),
            array(
                "id_pelanggan" => 24,
                "no_pelanggan" => "813",
                "nama_pelanggan" => "SUPARDI",
                "sort" => 209,
                "latitude" => "-2.146849",
                "longitude" => "120.749593",
            ),
            array(
                "id_pelanggan" => 25,
                "no_pelanggan" => "814",
                "nama_pelanggan" => "NURDIANA",
                "sort" => 208,
                "latitude" => "-2.1471608",
                "longitude" => "120.7494781",
            ),
            array(
                "id_pelanggan" => 26,
                "no_pelanggan" => "815",
                "nama_pelanggan" => "ANDI AMIR",
                "sort" => 212,
                "latitude" => "-2.146565",
                "longitude" => "120.750505",
            ),
            array(
                "id_pelanggan" => 27,
                "no_pelanggan" => "816",
                "nama_pelanggan" => "MUH TANG",
                "sort" => 203,
                "latitude" => "-2.147058",
                "longitude" => "120.747057",
            ),
            array(
                "id_pelanggan" => 28,
                "no_pelanggan" => "817",
                "nama_pelanggan" => "HERLIANA",
                "sort" => 105,
                "latitude" => "-2.146379",
                "longitude" => "120.736806",
            ),
            array(
                "id_pelanggan" => 29,
                "no_pelanggan" => "818",
                "nama_pelanggan" => "ANDI IRWAN LAU",
                "sort" => 101,
                "latitude" => "-2.1467837",
                "longitude" => "120.7332527",
            ),
            array(
                "id_pelanggan" => 30,
                "no_pelanggan" => "819",
                "nama_pelanggan" => "PUTU LINDA YANTI",
                "sort" => 111,
                "latitude" => "-2.144072",
                "longitude" => "120.741815",
            ),
            array(
                "id_pelanggan" => 31,
                "no_pelanggan" => "820",
                "nama_pelanggan" => "I KOMANG SUKANADA",
                "sort" => 112,
                "latitude" => "-2.146109",
                "longitude" => "120.740635",
            ),
            array(
                "id_pelanggan" => 33,
                "no_pelanggan" => "821",
                "nama_pelanggan" => "INDA SUKMA",
                "sort" => 200,
                "latitude" => "-2.147439",
                "longitude" => "120.746679",
            ),
            array(
                "id_pelanggan" => 34,
                "no_pelanggan" => "822",
                "nama_pelanggan" => "MARLIANTI",
                "sort" => 230,
                "latitude" => "-2.150191",
                "longitude" => "120.754350",
            ),
            array(
                "id_pelanggan" => 35,
                "no_pelanggan" => "823",
                "nama_pelanggan" => "MUH HALIMAH",
                "sort" => 256,
                "latitude" => "-2.154204",
                "longitude" => "120.758313",
            ),
            array(
                "id_pelanggan" => 36,
                "no_pelanggan" => "824",
                "nama_pelanggan" => "NI KOMANG DIANTI",
                "sort" => 110,
                "latitude" => "-2.144626",
                "longitude" => "120.739120",
            ),
            array(
                "id_pelanggan" => 38,
                "no_pelanggan" => "825",
                "nama_pelanggan" => "ANDI ASRI",
                "sort" => 220,
                "latitude" => "-2.144155",
                "longitude" => "120.750574",
            ),
            array(
                "id_pelanggan" => 39,
                "no_pelanggan" => "826",
                "nama_pelanggan" => "ANDI AHMAD",
                "sort" => 218,
                "latitude" => "-2.144495",
                "longitude" => "120.750662",
            ),
            array(
                "id_pelanggan" => 41,
                "no_pelanggan" => "827",
                "nama_pelanggan" => "RUDI",
                "sort" => 219,
                "latitude" => "-2.144293",
                "longitude" => "120.750607",
            ),
            array(
                "id_pelanggan" => 42,
                "no_pelanggan" => "828",
                "nama_pelanggan" => "IWAN",
                "sort" => 115,
                "latitude" => "-2.141027",
                "longitude" => "120.738383",
            ),
            array(
                "id_pelanggan" => 43,
                "no_pelanggan" => "829",
                "nama_pelanggan" => "SUKANI",
                "sort" => 217,
                "latitude" => "-2.145146",
                "longitude" => "120.750803",
            ),
            array(
                "id_pelanggan" => 44,
                "no_pelanggan" => "830",
                "nama_pelanggan" => "ANDI FITRI",
                "sort" => 215,
                "latitude" => "-2.145639",
                "longitude" => "120.751025",
            ),
            array(
                "id_pelanggan" => 45,
                "no_pelanggan" => "831",
                "nama_pelanggan" => "IMAM SUBROTO",
                "sort" => 116,
                "latitude" => "-2.140849",
                "longitude" => "120.738050",
            ),
            array(
                "id_pelanggan" => 46,
                "no_pelanggan" => "832",
                "nama_pelanggan" => "BASO IRWANTO",
                "sort" => 215,
                "latitude" => "-2.145759",
                "longitude" => "120.751099",
            ),
            array(
                "id_pelanggan" => 47,
                "no_pelanggan" => "833",
                "nama_pelanggan" => "AGUS",
                "sort" => 216,
                "latitude" => "-2.145714",
                "longitude" => "120.750589",
            ),
            array(
                "id_pelanggan" => 48,
                "no_pelanggan" => "834",
                "nama_pelanggan" => "TAGGILING",
                "sort" => 213,
                "latitude" => "-2.146109",
                "longitude" => "120.751128",
            ),
            array(
                "id_pelanggan" => 49,
                "no_pelanggan" => "835",
                "nama_pelanggan" => "JAMAL",
                "sort" => 214,
                "latitude" => "-2.145995",
                "longitude" => "120.751088",
            ),
            array(
                "id_pelanggan" => 54,
                "no_pelanggan" => "836",
                "nama_pelanggan" => "SAMPIR",
                "sort" => 117,
                "latitude" => "-2.141142",
                "longitude" => "120.736841",
            ),
            array(
                "id_pelanggan" => 55,
                "no_pelanggan" => "837",
                "nama_pelanggan" => "PAIDIT PRIYANTO",
                "sort" => 221,
                "latitude" => "-2.144513",
                "longitude" => "120.751536",
            ),
            array(
                "id_pelanggan" => 56,
                "no_pelanggan" => "838",
                "nama_pelanggan" => "SUYADI",
                "sort" => 222,
                "latitude" => "-2.144499",
                "longitude" => "120.751682",
            ),
            array(
                "id_pelanggan" => 57,
                "no_pelanggan" => "839",
                "nama_pelanggan" => "IRMANSYAH",
                "sort" => 223,
                "latitude" => "-2.144488",
                "longitude" => "120.751802",
            ),
            array(
                "id_pelanggan" => 58,
                "no_pelanggan" => "840",
                "nama_pelanggan" => "MUH YUSUP",
                "sort" => 228,
                "latitude" => "-2.150097",
                "longitude" => "120.754258",
            ),
            array(
                "id_pelanggan" => 59,
                "no_pelanggan" => "841",
                "nama_pelanggan" => "ANDI HAMSA",
                "sort" => 211,
                "latitude" => "-2.146688",
                "longitude" => "120.750014",
            ),
            array(
                "id_pelanggan" => 60,
                "no_pelanggan" => "842",
                "nama_pelanggan" => "ALAM AKSA",
                "sort" => 224,
                "latitude" => "-2.145974",
                "longitude" => "120.753071",
            ),
            array(
                "id_pelanggan" => 61,
                "no_pelanggan" => "843",
                "nama_pelanggan" => "MOH TAUFIK",
                "sort" => 226,
                "latitude" => "-2.147055",
                "longitude" => "120.753053",
            ),
            array(
                "id_pelanggan" => 62,
                "no_pelanggan" => "844",
                "nama_pelanggan" => "ANDI ALIMUDIN",
                "sort" => 229,
                "latitude" => "-2.149816",
                "longitude" => "120.754250",
            ),
            array(
                "id_pelanggan" => 63,
                "no_pelanggan" => "845",
                "nama_pelanggan" => "NURUL AYU SETIYORINI",
                "sort" => 227,
                "latitude" => "-2.147812",
                "longitude" => "120.753269",
            ),
            array(
                "id_pelanggan" => 71,
                "no_pelanggan" => "846",
                "nama_pelanggan" => "KOMANG CARINA",
                "sort" => 113,
                "latitude" => "-2.145327",
                "longitude" => "120.741269",
            ),
            array(
                "id_pelanggan" => 73,
                "no_pelanggan" => "847",
                "nama_pelanggan" => "RINA YULIASTUTI",
                "sort" => 107,
                "latitude" => "-2.1470626",
                "longitude" => "120.7360363",
            ),
            array(
                "id_pelanggan" => 74,
                "no_pelanggan" => "848",
                "nama_pelanggan" => "DEVI KUMALASARI",
                "sort" => 225,
                "latitude" => "-2.146203888117255",
                "longitude" => "120.75163060000001",
            ),
            array(
                "id_pelanggan" => 75,
                "no_pelanggan" => "849",
                "nama_pelanggan" => "SITI MARIANA",
                "sort" => 100,
                "latitude" => "-2.148010",
                "longitude" => "120.732893",
            ),
            array(
                "id_pelanggan" => 76,
                "no_pelanggan" => "850",
                "nama_pelanggan" => "NURHAYATI",
                "sort" => 104,
                "latitude" => "-2.145603",
                "longitude" => "120.736088",
            ),
            array(
                "id_pelanggan" => 77,
                "no_pelanggan" => "851",
                "nama_pelanggan" => "RIFKI",
                "sort" => 106,
                "latitude" => "-2.1470058",
                "longitude" => "120.7361452",
            ),
            array(
                "id_pelanggan" => 79,
                "no_pelanggan" => "852",
                "nama_pelanggan" => "I KETUT SUARDANA",
                "sort" => 114,
                "latitude" => "-2.144905",
                "longitude" => "120.742601",
            ),
            array(
                "id_pelanggan" => 80,
                "no_pelanggan" => "853",
                "nama_pelanggan" => "SAHARUDDING",
                "sort" => 217,
                "latitude" => "-2.145736",
                "longitude" => "120.749327",
            ),
            array(
                "id_pelanggan" => 81,
                "no_pelanggan" => "854",
                "nama_pelanggan" => "SAMSUALANG",
                "sort" => 217,
                "latitude" => "-2.145650",
                "longitude" => "120.749693",
            ),
            array(
                "id_pelanggan" => 82,
                "no_pelanggan" => "855",
                "nama_pelanggan" => "NIKI AZAHRA",
                "sort" => 122,
                "latitude" => "-2.146994",
                "longitude" => "120.745508",
            ),
            array(
                "id_pelanggan" => 83,
                "no_pelanggan" => "856",
                "nama_pelanggan" => "RINA DAMAYANTI",
                "sort" => 122,
                "latitude" => "-2.146363",
                "longitude" => "120.745214",
            ),
            array(
                "id_pelanggan" => 84,
                "no_pelanggan" => "857",
                "nama_pelanggan" => "JUMARDI S",
                "sort" => 223,
                "latitude" => "-2.146115",
                "longitude" => "120.751785",
            ),
            array(
                "id_pelanggan" => 85,
                "no_pelanggan" => "858",
                "nama_pelanggan" => "WAYAN BAGAWANTA",
                "sort" => 111,
                "latitude" => "-2.144057",
                "longitude" => "120.740824",
            ),
            array(
                "id_pelanggan" => 86,
                "no_pelanggan" => "859",
                "nama_pelanggan" => "WIJI RUSMINA",
                "sort" => 210,
                "latitude" => "-2.146959",
                "longitude" => "120.749337",
            ),
            array(
                "id_pelanggan" => 87,
                "no_pelanggan" => "860",
                "nama_pelanggan" => "DZULMAHRI",
                "sort" => 225,
                "latitude" => "-2.145846",
                "longitude" => "120.753871",
            ),
            array(
                "id_pelanggan" => 89,
                "no_pelanggan" => "861",
                "nama_pelanggan" => "EMA",
                "sort" => 104,
                "latitude" => "-2.1451184",
                "longitude" => "120.73539819999999",
            ),
            array(
                "id_pelanggan" => 90,
                "no_pelanggan" => "862",
                "nama_pelanggan" => "RAHMAT",
                "sort" => 119,
                "latitude" => "-2.147670",
                "longitude" => "120.741628",
            ),
            array(
                "id_pelanggan" => 91,
                "no_pelanggan" => "863",
                "nama_pelanggan" => "NASRUL",
                "sort" => 252,
                "latitude" => "-2.153226",
                "longitude" => "120.758279",
            ),
            array(
                "id_pelanggan" => 93,
                "no_pelanggan" => "864",
                "nama_pelanggan" => "SAPARUDDIN",
                "sort" => 262,
                "latitude" => "-2.155934",
                "longitude" => "120.761755",
            ),
            array(
                "id_pelanggan" => 94,
                "no_pelanggan" => "865",
                "nama_pelanggan" => "JUMARDIN PERI",
                "sort" => 280,
                "latitude" => "-2.156387",
                "longitude" => "120.763403",
            ),
            array(
                "id_pelanggan" => 95,
                "no_pelanggan" => "866",
                "nama_pelanggan" => "ANDI SENI",
                "sort" => 213,
                "latitude" => "-2.147092",
                "longitude" => "120.751424",
            ),
            array(
                "id_pelanggan" => 96,
                "no_pelanggan" => "867",
                "nama_pelanggan" => "RAMLAN",
                "sort" => 261,
                "latitude" => "-2.155452",
                "longitude" => "120.761728",
            ),
            array(
                "id_pelanggan" => 97,
                "no_pelanggan" => "868",
                "nama_pelanggan" => "KOMANG WIRAPUTRA",
                "sort" => 117,
                "latitude" => "-2.141882",
                "longitude" => "120.738726",
            ),
            array(
                "id_pelanggan" => 98,
                "no_pelanggan" => "869",
                "nama_pelanggan" => "ALIF HERIL",
                "sort" => 263,
                "latitude" => "-2.155989",
                "longitude" => "120.761899",
            ),
            array(
                "id_pelanggan" => 99,
                "no_pelanggan" => "870",
                "nama_pelanggan" => "AHMAR",
                "sort" => 260,
                "latitude" => "-2.155325",
                "longitude" => "120.761480",
            ),
            array(
                "id_pelanggan" => 100,
                "no_pelanggan" => "871",
                "nama_pelanggan" => "SITI RAHAYU",
                "sort" => 223,
                "latitude" => "-2.145796",
                "longitude" => "120.752667",
            ),
            array(
                "id_pelanggan" => 101,
                "no_pelanggan" => "872",
                "nama_pelanggan" => "ANDI MUS",
                "sort" => 217,
                "latitude" => "-2.145566",
                "longitude" => "120.748619",
            ),
            array(
                "id_pelanggan" => 102,
                "no_pelanggan" => "873",
                "nama_pelanggan" => "RUSE",
                "sort" => 255,
                "latitude" => "-2.154808",
                "longitude" => "120.759793",
            ),
            array(
                "id_pelanggan" => 103,
                "no_pelanggan" => "874",
                "nama_pelanggan" => "FITRI",
                "sort" => 253,
                "latitude" => "-2.153391",
                "longitude" => "120.757634",
            ),
            array(
                "id_pelanggan" => 109,
                "no_pelanggan" => "875",
                "nama_pelanggan" => "KASMA",
                "sort" => 256,
                "latitude" => "-2.154872",
                "longitude" => "120.759888",
            ),
            array(
                "id_pelanggan" => 110,
                "no_pelanggan" => "876",
                "nama_pelanggan" => "DANDI",
                "sort" => 258,
                "latitude" => "-2.154560",
                "longitude" => "120.760209",
            ),
            array(
                "id_pelanggan" => 113,
                "no_pelanggan" => "877",
                "nama_pelanggan" => "SULIANTO",
                "sort" => 223,
                "latitude" => "-2.144831",
                "longitude" => "120.752637",
            ),
            array(
                "id_pelanggan" => 114,
                "no_pelanggan" => "878",
                "nama_pelanggan" => "IDHAN MUKLIS",
                "sort" => 254,
                "latitude" => "-2.1540164",
                "longitude" => "120.7573337",
            ),
            array(
                "id_pelanggan" => 116,
                "no_pelanggan" => "879",
                "nama_pelanggan" => "QINARA",
                "sort" => 261,
                "latitude" => "-2.155325",
                "longitude" => "120.761607",
            ),
            array(
                "id_pelanggan" => 118,
                "no_pelanggan" => "880",
                "nama_pelanggan" => "SAPAR",
                "sort" => 281,
                "latitude" => "-2.156701",
                "longitude" => "120.764706",
            ),
            array(
                "id_pelanggan" => 124,
                "no_pelanggan" => "881",
                "nama_pelanggan" => "DAHE",
                "sort" => 255,
                "latitude" => "-2.154156",
                "longitude" => "120.757130",
            ),
            array(
                "id_pelanggan" => 125,
                "no_pelanggan" => "882",
                "nama_pelanggan" => "H SOMPE",
                "sort" => 253,
                "latitude" => "-2.153673",
                "longitude" => "120.757281",
            ),
            array(
                "id_pelanggan" => 126,
                "no_pelanggan" => "883",
                "nama_pelanggan" => "PA SIJI",
                "sort" => 252,
                "latitude" => "-2.153602",
                "longitude" => "120.757173",
            ),
            array(
                "id_pelanggan" => 127,
                "no_pelanggan" => "884",
                "nama_pelanggan" => "USMAN",
                "sort" => 251,
                "latitude" => "-2.153574",
                "longitude" => "120.757061",
            ),
            array(
                "id_pelanggan" => 128,
                "no_pelanggan" => "885",
                "nama_pelanggan" => "JUMARDIN PABE",
                "sort" => 257,
                "latitude" => "-2.154382",
                "longitude" => "120.758636",
            ),
            array(
                "id_pelanggan" => 131,
                "no_pelanggan" => "886",
                "nama_pelanggan" => "ANDI ERWIN",
                "sort" => 259,
                "latitude" => "-2.154799",
                "longitude" => "120.760541",
            ),
            array(
                "id_pelanggan" => 140,
                "no_pelanggan" => "887",
                "nama_pelanggan" => "HAFIS",
                "sort" => 226,
                "latitude" => "-2.145755",
                "longitude" => "120.754180",
            ),
            array(
                "id_pelanggan" => 141,
                "no_pelanggan" => "888",
                "nama_pelanggan" => "ANDI IRWAN AMIRUDDIN",
                "sort" => 226,
                "latitude" => "-2.146142",
                "longitude" => "120.754143",
            ),
            array(
                "id_pelanggan" => 143,
                "no_pelanggan" => "889",
                "nama_pelanggan" => "ZAHRA SALSABILA",
                "sort" => 119,
                "latitude" => "-2.147723",
                "longitude" => "120.741343",
            ),
            array(
                "id_pelanggan" => 152,
                "no_pelanggan" => "890",
                "nama_pelanggan" => "RISMAYANTI",
                "sort" => 255,
                "latitude" => "-2.1548472999999997",
                "longitude" => "120.75988179999999",
            ),
            array(
                "id_pelanggan" => 153,
                "no_pelanggan" => "891",
                "nama_pelanggan" => "ZAINAB ANJAYANI",
                "sort" => 105,
                "latitude" => "-2.1439578",
                "longitude" => "120.73626189999999",
            ),
            array(
                "id_pelanggan" => 158,
                "no_pelanggan" => "892",
                "nama_pelanggan" => "ASMIRANDA",
                "sort" => 255,
                "latitude" => "-2.155004",
                "longitude" => "120.75962299999999",
            ),
            array(
                "id_pelanggan" => 159,
                "no_pelanggan" => "893",
                "nama_pelanggan" => "MUTIARA",
                "sort" => 257,
                "latitude" => "-2.1546798",
                "longitude" => "120.7591593",
            ),
            array(
                "id_pelanggan" => 160,
                "no_pelanggan" => "894",
                "nama_pelanggan" => "HERLAN MAMAN",
                "sort" => 225,
                "latitude" => "-2.146197",
                "longitude" => "120.751504",
            ),
            array(
                "id_pelanggan" => 161,
                "no_pelanggan" => "895",
                "nama_pelanggan" => "ANDI USMAN",
                "sort" => 252,
                "latitude" => "-2.153219",
                "longitude" => "120.757376",
            ),
            array(
                "id_pelanggan" => 162,
                "no_pelanggan" => "896",
                "nama_pelanggan" => "I KADEK SETIAWAN",
                "sort" => 114,
                "latitude" => "-2.145287",
                "longitude" => "120.741419",
            ),
            array(
                "id_pelanggan" => 163,
                "no_pelanggan" => "897",
                "nama_pelanggan" => "MUHTAR",
                "sort" => 259,
                "latitude" => "-2.1551112999999997",
                "longitude" => "120.7603864",
            ),
            array(
                "id_pelanggan" => 164,
                "no_pelanggan" => "898",
                "nama_pelanggan" => "PUTU SUANO",
                "sort" => 223,
                "latitude" => "-2.1447659",
                "longitude" => "120.752102",
            ),
            array(
                "id_pelanggan" => 165,
                "no_pelanggan" => "899",
                "nama_pelanggan" => "H JUMARDI",
                "sort" => 256,
                "latitude" => "-2.1541590999999998",
                "longitude" => "120.7581343",
            ),
        );
    }

    // Fungsi untuk update masal nilai sort berdasarkan id
    public function update_urutan_batch($data)
    {
        // 'id' adalah nama kolom primary key yang menjadi acuan update
        return $this->db->update_batch('pelanggan', $data, 'id_pelanggan');
    }
}