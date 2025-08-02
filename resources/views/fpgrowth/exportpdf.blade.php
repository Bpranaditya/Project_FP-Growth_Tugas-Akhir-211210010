<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>FP-Growth Analysis Report</title>
    <style>
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 20px;
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 24px;
            margin: 0 0 10px 0;
        }
        
        .header p {
            color: #666;
            margin: 5px 0;
        }
        
        .info-section {
            background-color: #f8f9fa;
            padding: 15px;
            margin-bottom: 25px;
            border-left: 4px solid #007bff;
        }
        
        .info-row {
            display: flex;
            margin-bottom: 8px;
        }
        
        .info-label {
            font-weight: bold;
            width: 180px;
            color: #2c3e50;
        }
        
        .info-value {
            flex: 1;
        }
        
        .section-title {
            background-color: #2c3e50;
            color: white;
            padding: 10px 15px;
            margin: 25px 0 15px 0;
            font-size: 16px;
            font-weight: bold;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        table th {
            background-color: #34495e;
            color: white;
            padding: 10px 8px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #2c3e50;
        }
        
        table td {
            padding: 8px;
            border: 1px solid #ddd;
            vertical-align: top;
        }
        
        table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        table tr:hover {
            background-color: #e8f4f8;
        }
        
        .rule-description {
            background-color: #e8f5e8;
            padding: 12px;
            margin-bottom: 10px;
            border-left: 4px solid #28a745;
            border-radius: 4px;
        }
        
        .rule-number {
            font-weight: bold;
            color: #155724;
        }
        
        .rule-text {
            margin-top: 5px;
        }
        
        .rule-stats {
            font-size: 10px;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #6c757d;
            font-style: italic;
            background-color: #f8f9fa;
            border: 1px dashed #dee2e6;
        }
        
        .footer {
            margin-top: 40px;
            text-align: center;
            color: #6c757d;
            font-size: 10px;
            border-top: 1px solid #dee2e6;
            padding-top: 15px;
        }
        
        .page-break {
            page-break-before: always;
        }
        
        .summary-stats {
            display: flex;
            flex-direction: column; /* Ubah dari default (row) ke column */
            align-items: center; /* Opsional: untuk memusatkan kotak statistik */
            margin-bottom: 20px;
        }

        .stat-box {
            background-color: #007bff;
            color: white;
            padding: 15px;
            text-align: center;
            border-radius: 4px;
            flex: 1;
            margin-bottom: 10px; /* Kurangi margin bottom karena sudah vertikal */
        }

        .stat-number {
            font-size: 24px;
            font-weight: bold;
        }
        
        .stat-label {
            font-size: 12px;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <div class="header">
        <h1>Laporan Analisis FP-Growth</h1>
        <p>Sistem Rekomendasi Kombinasi Menu Menggunakan Algoritma FP-Growth</p>
        <p>Generated on: {{ $generated_at }}</p>
    </div>

    <!-- Parameter Information -->
    <div class="info-section">
        <h3 style="margin-top: 0; color: #2c3e50;">Parameter Analisis</h3>
        <div class="info-row">
            <div class="info-label">Rentang Tanggal:</div>
            <div class="info-value">{{ $date_from }} s/d {{ $date_to }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Kategori:</div>
            <div class="info-value">{{ $categories }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Event/Acara:</div>
            <div class="info-value">{{ $events }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Item Spesifik:</div>
            <div class="info-value">{{ $selected_item }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Minimum Support:</div>
            <div class="info-value">{{ $min_support }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Minimum Confidence:</div>
            <div class="info-value">{{ $min_confidence }}</div>
        </div>
    </div>

    <!-- Summary Statistics -->
    <div class="summary-stats">
        <div class="stat-box">
            <div class="stat-label">Total Transaksi</div>
            <div class="stat-number">{{ $total_transactions }}</div>
        </div>
        <div class="stat-box">
            <div class="stat-label">Aturan Asosiasi</div>
            <div class="stat-number">{{ count($association_rules) }}</div>

        </div>
        <div class="stat-box">
            <div class="stat-label">Item Frequent</div>
            <div class="stat-number">{{ count($item_frequency) }}</div>
            
        </div>
    </div>
    <br>
    <!-- Item Frequency Table -->
    <div class="section-title">Frekuensi Item</div>
    @if(count($item_frequency) > 0)
        <table>
            <thead>
                <tr>
                    <th style="width: 50%">Nama Item</th>
                    <th style="width: 20%">Frekuensi</th>
                    <th style="width: 15%">Persentase</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $sortedItems = collect($item_frequency)->sortByDesc(function($freq, $item) { return $freq; });
                @endphp
                @foreach($sortedItems as $item => $frequency)
                    @php
                        $support = $frequency / $total_transactions;
                        $percentage = round($support * 100, 1);
                    @endphp
                    <tr>
                        <td>{{ $item }}</td>
                        <td>{{ $frequency }}</td>
                        <td>{{ $percentage }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="no-data">Tidak ada data frekuensi item yang ditemukan</div>
    @endif

    <!-- Association Rules Table -->
    <div class="section-title">Tabel Aturan Asosiasi</div>
    @if(count($association_rules) > 0)
        <table>
            <thead>
                <tr>
                    <th style="width: 35%">Antecedent (Jika)</th>
                    <th style="width: 35%">Consequent (Maka)</th>
                    <th style="width: 15%">Support</th>
                    <th style="width: 15%">Confidence</th>
                </tr>
            </thead>
            <tbody>
                @foreach($association_rules as $rule)
                    <tr>
                        <td>{{ implode(', ', $rule['antecedent']) }}</td>
                        <td>{{ implode(', ', $rule['consequent']) }}</td>
                        <td>{{ number_format($rule['support'], 4) }}</td>
                        <td>{{ number_format($rule['confidence'], 4) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="no-data">Tidak ada aturan asosiasi yang ditemukan dengan parameter yang diberikan</div>
    @endif

    <!-- Rules in Text Format -->
    @if(count($association_rules) > 0)
        <div class="page-break"></div>
        <div class="section-title">Representasi Aturan dalam Kalimat</div>
        @foreach($association_rules as $index => $rule)
            <div class="rule-description">
                <div class="rule-number">Aturan {{ $index + 1 }}:</div>
                <div class="rule-text">
                    <strong>Jika</strong> pelanggan membeli <em>{{ implode(' dan ', $rule['antecedent']) }}</em>, 
                    <strong>maka</strong> pelanggan juga akan membeli <em>{{ implode(' dan ', $rule['consequent']) }}</em>
                </div>
                <div class="rule-stats">
                    Support: {{ number_format($rule['support'], 4) }} | 
                    Confidence: {{ number_format($rule['confidence'] * 100, 1) }}%
                </div>
            </div>
        @endforeach
    @endif

    <!-- Footer -->
    <div class="footer">
        <p>Laporan ini dibuat secara otomatis oleh sistem FP-Growth Analysis</p>
        <p>{{ date('Y') }}</p>
    </div>
</body>
</html>