@php
    $animals = (isset($animals) && count($animals) > 0) ? $animals : collect([
        [
            'id' => 1, 'type' => 'lost', 'reporter_name' => 'Rizky Ramadhan', 'title' => 'Simba',
            'city' => 'Surabaya', 'address_detail' => 'Jalan Dharmawangsa No. 28, Gubeng', 'district' => 'Gubeng', 'district_label' => 'Jalan Dharmawangsa No. 28, Gubeng, Surabaya',
            'species' => 'kucing', 'radius_km' => 2,
            'description' => 'Kucing persia mix jantan warna cokelat krem, bulu lebat, ekor agak pendek. Terakhir terlihat bermain di teras depan rumah.',
            'reward_or_fee' => 'Rp 500.000', 'code' => 'Kalung Kulit Cokelat', 'phone' => '081234567891',
            'photo_url' => 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=600&q=85',
            'time_label' => '20 menit lalu',
        ],
        [
            'id' => 2, 'type' => 'lost', 'reporter_name' => 'Jessica Tanuwidjaja', 'title' => 'Bruno',
            'city' => 'Surabaya', 'address_detail' => 'Citraland Northwest Lake, Sambikerep', 'district' => 'Sambikerep', 'district_label' => 'Citraland Northwest Lake, Sambikerep, Surabaya',
            'species' => 'anjing', 'radius_km' => 3,
            'description' => 'Golden retriever jantan usia 2 tahun, warna pirang emas, sangat ramah pada manusia. Memakai kalung nilon warna merah.',
            'reward_or_fee' => 'Rp 2.000.000', 'code' => 'Microchip ID: 98514100234', 'phone' => '081398765432',
            'photo_url' => 'https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=600&q=85',
            'time_label' => '1 jam lalu',
        ],
        [
            'id' => 3, 'type' => 'lost', 'reporter_name' => 'Hendro Wibowo', 'title' => 'Chiko',
            'city' => 'Sidoarjo', 'address_detail' => 'Pondok Jati Blok AS No. 12, Sidoarjo', 'district' => 'Sidoarjo', 'district_label' => 'Pondok Jati Blok AS No. 12, Sidoarjo, Sidoarjo',
            'species' => 'burung', 'radius_km' => 4,
            'description' => 'Burung kakatua putih jambul kuning, jinak bisa bersiul dan memanggil nama sendiri. Terlepas saat jemur kandang pagi hari.',
            'reward_or_fee' => 'Rp 1.000.000', 'code' => 'Ring Kuningan BKSDA-JK-092', 'phone' => '082155667788',
            'photo_url' => 'https://images.unsplash.com/photo-1544943910-4c1dc44a0b38?auto=format&fit=crop&w=600&q=85',
            'time_label' => '3 jam lalu',
        ],
        [
            'id' => 4, 'type' => 'lost', 'reporter_name' => 'Anisa Rahmawati', 'title' => 'Koko',
            'city' => 'Malang', 'address_detail' => 'Perumahan Sulfat Garden Kav 4, Blimbing', 'district' => 'Blimbing', 'district_label' => 'Perumahan Sulfat Garden Kav 4, Blimbing, Malang',
            'species' => 'lainnya', 'radius_km' => 1,
            'description' => 'Sugar glider jantan warna abu-abu corak hitam, sangat jinak suka tidur di pouch kantong kain. Loncat keluar saat membuka jendela balkon.',
            'reward_or_fee' => 'Rp 350.000', 'code' => 'Pouch Beludru Biru', 'phone' => '087811223344',
            'photo_url' => 'https://images.unsplash.com/photo-1548767797-d8c844163c4c?auto=format&fit=crop&w=600&q=85',
            'time_label' => '5 jam lalu',
        ],
        [
            'id' => 5, 'type' => 'lost', 'reporter_name' => 'Dimas Kurniawan', 'title' => 'Oreo',
            'city' => 'Gresik', 'address_detail' => 'Jalan Dr. Wahidin Sudirohusodo No. 14, Kebomas', 'district' => 'Kebomas', 'district_label' => 'Jalan Dr. Wahidin Sudirohusodo No. 14, Kebomas, Gresik',
            'species' => 'kucing', 'radius_km' => 2,
            'description' => 'Kucing betina corak 3 warna (hitam, putih, oranye), telinga kiri ada bekas goresan kecil sembuh. Memakai kalung pita motif polkadot.',
            'reward_or_fee' => 'Rp 250.000', 'code' => 'Kalung Lonceng Kecil', 'phone' => '085699887766',
            'photo_url' => null,
            'time_label' => '8 jam lalu',
        ],
        [
            'id' => 6, 'type' => 'lost', 'reporter_name' => 'Maya Kartika', 'title' => 'Bella',
            'city' => 'Surabaya', 'address_detail' => 'Kertajaya Indah Timur XI No. 8, Mulyorejo', 'district' => 'Mulyorejo', 'district_label' => 'Kertajaya Indah Timur XI No. 8, Mulyorejo, Surabaya',
            'species' => 'anjing', 'radius_km' => 2,
            'description' => 'Anjing toy poodle betina bulu keriting mengembang warna apricot pirang kemerahan. Pemalu dan takut dengan suara motor bising.',
            'reward_or_fee' => 'Rp 1.500.000', 'code' => 'Kalung Pink Liontin Tulang', 'phone' => '081299001122',
            'photo_url' => 'https://images.unsplash.com/photo-1583511655857-d19b40a7a54e?auto=format&fit=crop&w=600&q=85',
            'time_label' => '1 hari lalu',
        ],
    ])->map(fn ($a) => is_array($a) ? (object) $a : $a);
@endphp
@foreach ($animals as $animal)
    @include('animals.partials.card', ['animal' => $animal, 'index' => $loop->index])
@endforeach
