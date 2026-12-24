<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak ID Card | {{ $activityName }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .id-card {
            max-width: 28rem;
            margin: 1rem auto;
            border: 2px solid #0d6efd;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            .card-footer {
                background-color: #0dcaf0 !important;
                color: #000 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .page-break {
                page-break-after: always;
            }
        }
    </style>
</head>

<body class="bg-light py-3">
    <div class="text-center mb-3 no-print">
        <button onclick="window.print()" class="btn btn-primary">Cetak ID Card</button>
    </div>

    @foreach ($mhs as $mahasiswa)
        <div class="card id-card shadow-sm">
            <div class="card-body">
                <div class="text-center mt-2 mb-3">
                    <img src="{{ asset('assets/img/logo.png') }}" width="90" alt="Logo UNTAD">
                </div>
                <h4 class="card-title text-center fw-bold mb-0">PESERTA</h4>
                <h5 class="card-title text-center text-primary mb-3">{{ strtoupper($activityName) }}</h5>

                <table class="table table-sm table-borderless mb-3">
                    <tr>
                        <th width="32%">Nama</th>
                        <td>: {{ $mahasiswa['nama'] }}</td>
                    </tr>
                    <tr>
                        <th>NIM</th>
                        <td>: {{ $mahasiswa['nim'] }}</td>
                    </tr>
                    <tr>
                        <th>Prodi</th>
                        <td>: {{ $mahasiswa['prodi'] }}</td>
                    </tr>
                    <tr>
                        <th>Fakultas</th>
                        <td>: {{ $mahasiswa['fakultas'] }}</td>
                    </tr>
                    <tr>
                        <th>Lokasi / Ruang</th>
                        <td>: {{ $mahasiswa['gugus'] }} / {{ $mahasiswa['ruangan'] }}</td>
                    </tr>
                </table>

                <div class="text-center my-2">
                    <img src="{{ $mahasiswa['qrcode'] }}" style="width: 160px; height: 160px;" alt="QR Code {{ $mahasiswa['nim'] }}">
                </div>
            </div>
            <div class="card-footer text-center bg-info">
                <h6 class="mb-0">KEMAHASISWAAN</h6>
                <h5 class="mb-0 fw-bold">UNIVERSITAS TADULAKO</h5>
            </div>
        </div>
        @if (! $loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach

    <script>
        window.onload = function () {
            window.print();
        };
    </script>
</body>

</html>
