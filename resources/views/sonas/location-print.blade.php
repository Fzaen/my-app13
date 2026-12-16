<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Lokasi LHSO</title>
    <style>
        @page {
            size: 80mm auto;
            margin: 3mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            width: 74mm;
            margin: 0 auto;
            color: #000;
            font-family: Arial, sans-serif;
            font-size: 10px;
        }

        h1,
        p {
            margin: 0 0 4px;
            text-align: center;
        }

        h1 {
            font-size: 14px;
        }

        .actions {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin: 10px 0;
        }

        button {
            min-height: 36px;
            padding: 6px 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 4px 2px;
            text-align: center;
        }

        th:nth-child(2),
        td:nth-child(2) {
            font-weight: 700;
        }

        @media print {
            .actions {
                display: none;
            }
        }
    </style>
</head>
<body>
    <h1>LOKASI LHSO</h1>
    <p>Tahap {{ $stage ?? '-' }}</p>

    <div class="actions">
        <button type="button" onclick="window.print()">Cetak</button>
        <button type="button" onclick="window.close()">Tutup</button>
    </div>

    <table>
        <thead>
            <tr>
                <th>NO</th>
                <th>RAK</th>
                <th>ITEM</th>
                <th>TAHAP</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row->rak }}.{{ $row->subrak }}</td>
                    <td>{{ $row->plu }}</td>
                    <td>{{ $row->stage ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Tidak ada lokasi aktif.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        window.addEventListener("load", () => window.print(), { once: true });
        window.addEventListener("afterprint", () => window.close(), { once: true });
    </script>
</body>
</html>
