        @extends('layouts.app')
        @section('title', 'Dashboard - Sistem Analisis Pola Transaksi')
        @section('styles')
        <style>
            .dashboard-container {
                max-width: 1200px;
                margin: 0 auto;
            }
            
            .welcome-section {
                background: linear-gradient(135deg, #4467DC 0%, #5a7ae6 100%);
                color: white;
                padding: 40px 30px;
                border-radius: 12px;
                margin-bottom: 30px;
                box-shadow: 0 8px 25px rgba(68, 103, 220, 0.15);
            }
            
            .welcome-title {
                font-size: 2.5rem;
                font-weight: 700;
                margin-bottom: 10px;
                text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            }
            
            .welcome-subtitle {
                font-size: 1.1rem;
                opacity: 0.9;
                font-weight: 300;
            }
            
            .stats-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 25px;
                margin-bottom: 40px;
            }
            
            .stat-card {
                background: white;
                padding: 30px;
                border-radius: 12px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
                border: 1px solid #e9ecef;
                transition: all 0.3s ease;
                position: relative;
                overflow: hidden;
            }
            
            .stat-card::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 4px;
                background: linear-gradient(90deg, #4467DC, #5a7ae6);
            }
            
            .stat-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
            }
            
            .stat-icon {
                width: 60px;
                height: 60px;
                border-radius: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 24px;
                margin-bottom: 20px;
                color: white;
            }
            
            .stat-icon.transactions {
                background: linear-gradient(135deg, #28a745, #34ce57);
            }
            
            .stat-icon.items {
                background: linear-gradient(135deg, #17a2b8, #20c997);
            }
            
            .stat-icon.categories {
                background: linear-gradient(135deg, #ffc107, #ffcd39);
            }
            
            .stat-icon.events {
                background: linear-gradient(135deg, #dc3545, #e74c3c);
            }
            
            .stat-number {
                font-size: 2.5rem;
                font-weight: 700;
                color: #2c3e50;
                margin-bottom: 5px;
                line-height: 1;
            }
            
            .stat-label {
                font-size: 1rem;
                color: #6c757d;
                font-weight: 500;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            
            .info-section {
                background: white;
                padding: 40px;
                border-radius: 12px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
                border: 1px solid #e9ecef;
            }
            
            .info-title {
                font-size: 1.8rem;
                font-weight: 600;
                color: #2c3e50;
                margin-bottom: 20px;
                display: flex;
                align-items: center;
            }
            
            .info-title i {
                margin-right: 15px;
                color: #4467DC;
                font-size: 1.5rem;
            }
            
            .info-text {
                font-size: 1.1rem;
                line-height: 1.7;
                color: #495057;
                text-align: justify;
            }
            
            .feature-highlight {
                background: linear-gradient(135deg, #f8f9ff 0%, #e8f0fe 100%);
                border: 1px solid #e3f2fd;
                border-radius: 8px;
                padding: 20px;
                margin-top: 25px;
            }
            
            .feature-list {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 15px;
                margin-top: 20px;
            }
            
            .feature-item {
                display: flex;
                align-items: center;
                color: #495057;
                font-weight: 500;
            }
            
            .feature-item i {
                color: #28a745;
                margin-right: 10px;
                font-size: 1.1rem;
            }
            
            .loading-skeleton {
                background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
                background-size: 200% 100%;
                animation: loading 1.5s infinite;
                border-radius: 8px;
            }
            
            @keyframes loading {
                0% { background-position: 200% 0; }
                100% { background-position: -200% 0; }
            }
            
            @media (max-width: 768px) {
                .welcome-section {
                    padding: 25px 20px;
                }
                
                .welcome-title {
                    font-size: 2rem;
                }
                
                .stat-card {
                    padding: 20px;
                }
                
                .info-section {
                    padding: 25px 20px;
                }
                
                .stats-grid {
                    grid-template-columns: 1fr;
                }
            }
            .chart-section {
                background: white;
                padding: 30px;
                border-radius: 12px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
                border: 1px solid #e9ecef;
                margin-bottom: 30px;
            }

            .chart-title {
                font-size: 1.5rem;
                font-weight: 600;
                color: #2c3e50;
                margin: 0;
            }

            .chart-container {
                position: relative;
                width: 100%;
                height: 400px;
                background: #f8f9fa;
                border-radius: 8px;
                padding: 20px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .chart-placeholder {
                text-align: center;
                color: #6c757d;
            }

            .chart-placeholder i {
                font-size: 3rem;
                margin-bottom: 15px;
                color: #dee2e6;
            }

            .btn-primary {
                background: linear-gradient(135deg, #4467DC, #5a7ae6);
                border: none;
                padding: 8px 20px;
                border-radius: 6px;
                font-weight: 500;
                transition: all 0.3s ease;
            }

            .btn-primary:hover {
                transform: translateY(-1px);
                box-shadow: 0 4px 12px rgba(68, 103, 220, 0.3);
            }

            #chartInfo {
                font-style: italic;
                display: block;
                text-align: center;
            }

            @media (max-width: 768px) {
                .chart-header {
                    flex-direction: column;
                    align-items: flex-start !important;
                    gap: 15px;
                }
                
                .chart-container {
                    height: 300px;
                    padding: 15px;
                }
            }
        </style>
        @endsection

        @section('content')
        <div class="dashboard-container">
            <!-- Welcome Section -->
            <div class="welcome-section">
                <h1 class="welcome-title">
                    <i class="fas fa-chart-line mr-3"></i>
                    Dashboard 
                </h1>
                <p class="welcome-subtitle">
                    Sistem Rekomendasi Kombinasi Menu Menggunakan Algoritma FP-Growth 
                </p>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon transactions">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="stat-number" id="total-transactions">
                        <div class="loading-skeleton" style="width: 80px; height: 40px;"></div>
                    </div>
                    <div class="stat-label">Total Transaksi</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon items">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-number" id="total-items">
                        <div class="loading-skeleton" style="width: 80px; height: 40px;"></div>
                    </div>
                    <div class="stat-label">Total Item</div>
                </div>

            </div>
            <div class="chart-section">
                <div class="chart-header d-flex justify-content-between align-items-center mb-4">
                    <h3 class="chart-title">
                        <i class="fas fa-chart-bar mr-2"></i>
                        Analisis Harga Total Transaksi
                    </h3>
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#chartFilterModal">
                        <i class="fas fa-filter mr-2"></i>
                        Filter Data
                    </button>
                </div>

                <div class="chart-container" id="chartContainer">
                    <canvas id="transactionChart" width="400" height="200" style="display: none;"></canvas>
                    <div class="chart-placeholder" id="chartPlaceholder">
                        <i class="fas fa-chart-bar"></i>
                        <h5>Pilih Filter untuk Menampilkan Data</h5>
                        <p>Gunakan tombol filter untuk memilih periode data yang ingin ditampilkan</p>
                    </div>
                </div>

                <div class="chart-info mt-3">
                    <small class="text-muted" id="chartInfo">Menampilkan data transaksi</small>
                </div>
            </div>

            <!-- Filter Modal -->
            <div class="modal fade" id="chartFilterModal" tabindex="-1" role="dialog" aria-labelledby="chartFilterModalLabel" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="chartFilterModalLabel">Filter Data Chart</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <form id="chartFilterForm">
                                <div class="form-group">
                                    <label for="filterType">Pilih Periode:</label>
                                    <select class="form-control" id="filterType" name="filter_type" required>
                                        <option value="">Pilih periode...</option>
                                        <option value="yearly">Dalam Setahun (per Bulan)</option>
                                        <option value="monthly">Dalam Bulan (per Hari)</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="yearSelect">Pilih Tahun:</label>
                                    <select class="form-control" id="yearSelect" name="year" required>
                                        <option value="">Pilih tahun...</option>
                                    </select>
                                </div>
                                
                                <div class="form-group" id="monthGroup" style="display: none;">
                                    <label for="monthSelect">Pilih Bulan:</label>
                                    <select class="form-control" id="monthSelect" name="month">
                                        <option value="">Pilih bulan...</option>
                                        <option value="1">Januari</option>
                                        <option value="2">Februari</option>
                                        <option value="3">Maret</option>
                                        <option value="4">April</option>
                                        <option value="5">Mei</option>
                                        <option value="6">Juni</option>
                                        <option value="7">Juli</option>
                                        <option value="8">Agustus</option>
                                        <option value="9">September</option>
                                        <option value="10">Oktober</option>
                                        <option value="11">November</option>
                                        <option value="12">Desember</option>
                                    </select>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-primary" id="applyFilter">Terapkan Filter</button>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Information Section -->
            <div class="info-section">
                <h2 class="info-title">
                    <i class="fas fa-info-circle"></i>
                    Tentang Sistem
                </h2>
                <p class="info-text">
                    Website ini merupakan Sistem Rekomendasi Kombinasi Menu menggunakan Algoritma FP-Growth. Sistem ini membantu mengelola data transaksi serta menyimpan data transaksi baru secara manual atau melalui file Excel. Mengimplementasikan algoritma FP-Growth dengan memanfaatkan data transaksi yang menghasilkan kombinasi menu.
                </p>
                <div class="feature-highlight">
                    <h4 class="mb-3" style="color: #4467DC; font-weight: 600;">
                        <i class="fas fa-star mr-2"></i>
                        Fitur Utama Sistem
                    </h4>
                    <div class="feature-list">
                        <div class="feature-item">
                            <i class="fas fa-check-circle"></i>
                            <span>Manajemen data transaksi</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-check-circle"></i>
                            <span>Import data dari Excel</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-check-circle"></i>
                            <span>Implementasi Algoritma FP-Growth</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-check-circle"></i>
                            <span>Manajemen kategori dan Acara</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endsection

@section('scripts')
<script>
    $(document).ready(function() {
        let transactionChart = null;

        // Function to animate numbers
        function animateNumber(element, finalNumber, duration = 1000) {
            finalNumber = parseInt(finalNumber) || 0;

            if(finalNumber === 0) {
                element.text('0');
                return;
            }

            const start = 0;
            const range = Math.abs(finalNumber - start);
            const increment = finalNumber > start ? Math.ceil(range/50) : -Math.ceil(range/50);
            const stepTime = Math.floor(duration/50);
            let current = start;

            const timer = setInterval(function(){
                current += increment;

                if((increment > 0 && current >= finalNumber) || (increment < 0 && current <= finalNumber)) {
                    current = finalNumber;
                    clearInterval(timer);
                }

                element.text(current.toLocaleString());
            }, stepTime);
        }

        // Load dashboard statistics
        function loadDashboardStats() {
            console.log('Loading dashboard stats...');

            $.ajax({
                url: '/dashboard/stats',
                method: 'GET',
                dataType: 'json',
                timeout: 10000,
                success: function(response) {
                    console.log('Dashboard stats response:', response);

                    if(typeof response !== 'object' || response === null) {
                        console.error('Invalid response format:', response);
                        showErrorState();
                        return;
                    }

                    setTimeout(function(){
                        $('#total-transactions').html('').text('0');
                        $('#total-items').html('').text('0');
                        $('#total-categories').html('').text('0');
                        $('#total-events').html('').text('0');

                        animateNumber($('#total-transactions'), response.transactions || 0);
                        animateNumber($('#total-items'), response.items || 0);
                        animateNumber($('#total-categories'), response.categories || 0);
                        animateNumber($('#total-events'), response.events || 0);
                    }, 300);
                },
                error: function(xhr, status, error) {
                    console.error('Error loading dashboard stats:', status, error);
                    showErrorState();
                    showToast('Gagal memuat statistik dashboard: ' + error, 'error');
                }
            });
        }

        // Function to show error state
        function showErrorState() {
            $('#total-transactions').html('<span class="text-danger" style="font-size:1.5rem;">0</span>');
            $('#total-items').html('<span class="text-danger" style="font-size:1.5rem;">0</span>');
            $('#total-categories').html('<span class="text-danger" style="font-size:1.5rem;">0</span>');
            $('#total-events').html('<span class="text-danger" style="font-size:1.5rem;">0</span>');
        }

        // Load available years when page loads
        function loadAvailableYears() {
            $.ajax({
                url: '{{ route("dashboard.available-years") }}',
                method: 'GET',
                success: function(response) {
                    console.log('Available years response:', response);
                    const yearSelect = $('#yearSelect');
                    yearSelect.empty().append('<option value="">Pilih tahun...</option>');
                    
                    if(response.years && response.years.length > 0) {
                        response.years.forEach(function(year) {
                            yearSelect.append(`<option value="${year}">${year}</option>`);
                        });
                        
                        // Load default chart dengan data terbaru
                        loadDefaultChart(response.years[0]); // tahun pertama (terbaru)
                    } else {
                        console.warn('No years available');
                        showToast('Tidak ada data tahun tersedia', 'warning');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error loading years:', status, error, xhr.responseText);
                    showToast('Gagal memuat data tahun: ' + error, 'error');
                }
            });
        }
        function loadDefaultChart(latestYear) {
            const currentMonth = new Date().getMonth() + 1;
            
            console.log('Loading default chart for year:', latestYear, 'month:', currentMonth);
            
            // Load chart data untuk bulan saat ini dengan flag isDefault
            loadChartData('monthly', latestYear, currentMonth, true);
        }

        // Handle filter type change
        $('#filterType').on('change', function() {
            const filterType = $(this).val();
            const monthGroup = $('#monthGroup');
            const monthSelect = $('#monthSelect');
            
            if(filterType === 'monthly') {
                monthGroup.show();
                monthSelect.attr('required', true);
            } else {
                monthGroup.hide();
                monthSelect.attr('required', false);
                monthSelect.val('');
            }
        });

        // Apply filter and load chart data
        $('#applyFilter').on('click', function() {
            const filterType = $('#filterType').val();
            const year = $('#yearSelect').val();
            const month = $('#monthSelect').val();
            
            console.log('Apply filter clicked:', {filterType, year, month});
            
            // Validation
            if(!filterType || !year) {
                showToast('Harap pilih periode dan tahun', 'error');
                return;
            }
            
            if(filterType === 'monthly' && !month) {
                showToast('Harap pilih bulan', 'error');
                return;
            }
            
            // Close modal
            $('#chartFilterModal').modal('hide');
            
            // Load chart data
            loadChartData(filterType, year, month);
        });

        // Load chart data from server
        function loadChartData(filterType, year, month = null, isDefault = false) {
            console.log('Loading chart data:', {filterType, year, month, isDefault});
            
            // Show loading (jika function showLoading ada)
            if(typeof showLoading === 'function') {
                showLoading();
            }
            
            const params = {
                filter_type: filterType,
                year: year
            };
            
            if(month) {
                params.month = month;
            }
            
            $.ajax({
                url: '{{ route("dashboard.chart-data") }}',
                method: 'GET',
                data: params,
                success: function(response) {
                    console.log('Chart data response:', response);
                    
                    if(typeof hideLoading === 'function') {
                        hideLoading();
                    }
                    
                    if(response.labels && response.data) {
                        renderChart(response);
                        updateChartInfo(response.filter_info);
                        
                        // Selalu tampilkan chart, tambahkan info jika tidak ada data
                        if(response.data.every(val => val === 0)) {
                            const currentInfo = $('#chartInfo').text();
                            $('#chartInfo').text(currentInfo + ' (Tidak ada data transaksi untuk periode ini)');
                        }
                    } else {
                        console.error('Invalid chart data format:', response);
                        showToast('Format data chart tidak valid', 'error');
                        if(isDefault) {
                            $('#chartPlaceholder').show();
                        }
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error loading chart data:', status, error, xhr.responseText);
                    
                    if(typeof hideLoading === 'function') {
                        hideLoading();
                    }
                    
                    if(isDefault) {
                        // Jika default load gagal, tampilkan placeholder
                        $('#chartPlaceholder').show();
                        $('#chartInfo').text('Menampilkan data transaksi');
                    } else {
                        showToast('Gagal memuat data chart: ' + error, 'error');
                    }
                }
            });
        }
        // Render chart using Chart.js
        function renderChart(data) {
            console.log('Rendering chart with data:', data);
            
            // Selalu hide placeholder dan show canvas
            $('#chartPlaceholder').hide();
            $('#transactionChart').show();
            
            const canvas = document.getElementById('transactionChart');
            if (!canvas) {
                console.error('Canvas element not found');
                return;
            }
            
            const ctx = canvas.getContext('2d');
            
            // Destroy existing chart if exists
            if(transactionChart) {
                transactionChart.destroy();
            }
            
            // Jika semua data 0, ubah warna menjadi abu-abu
            const hasData = data.data.some(val => val > 0);
            const backgroundColor = hasData ? 'rgba(68, 103, 220, 0.7)' : 'rgba(200, 200, 200, 0.5)';
            const borderColor = hasData ? 'rgba(68, 103, 220, 1)' : 'rgba(150, 150, 150, 0.8)';
            
            transactionChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'Harga Total (Rp)',
                        data: data.data,
                        backgroundColor: backgroundColor,
                        borderColor: borderColor,
                        borderWidth: 1,
                        borderRadius: 4,
                        borderSkipped: false,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    if(context.parsed.y === 0) {
                                        return 'Tidak ada transaksi';
                                    }
                                    return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            // Set minimum tinggi untuk chart kosong
                            suggestedMax: hasData ? undefined : 100000,
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    },
                    elements: {
                        bar: {
                            borderRadius: 4
                        }
                    }
                }
            });
            
            console.log('Chart rendered successfully');
        }
        // Update chart info text
        function updateChartInfo(filterInfo) {
            let infoText = '';
            
            if(filterInfo.type === 'yearly') {
                infoText = `Menampilkan data harga total per bulan pada tahun ${filterInfo.year}`;
            } else if(filterInfo.type === 'monthly') {
                const monthNames = {
                    1: 'Januari', 2: 'Februari', 3: 'Maret', 4: 'April',
                    5: 'Mei', 6: 'Juni', 7: 'Juli', 8: 'Agustus',
                    9: 'September', 10: 'Oktober', 11: 'November', 12: 'Desember'
                };
                infoText = `Menampilkan data harga total per hari pada ${monthNames[filterInfo.month]} ${filterInfo.year}`;
            }
            
            $('#chartInfo').text(infoText);
        }

        // Initialize chart section
        function initializeChart() {
             $('#transactionChart').hide();
        }

        // Test endpoint first
        $.ajax({
            url: '{{ route("dashboard.stats") }}',
            method: 'GET',
            timeout: 5000,
            success: function(response) {
                console.log('Test endpoint working:', response);
                loadDashboardStats();
            },
            error: function() {
                console.warn('API endpoints not available, using fallback data');
                showErrorState();
            }
        });

        // Initialize chart functions
        loadAvailableYears();
        initializeChart();
    // Refresh stats every 5 minutes (hanya jika endpoint tersedia)
    
    });

</script>
@endsection