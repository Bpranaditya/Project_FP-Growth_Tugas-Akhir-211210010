<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analisis FP-Growth</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <style>
        :root {
            --primary-color: #4f46e5;
            --secondary-color: #e5e7eb;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --dark-color: #1f2937;
            --light-color: #f9fafb;
        }

        body {
            background-color: var(--light-color);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .section-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 24px;
            overflow: hidden;
        }

        .section-header {
            background: linear-gradient(135deg, var(--primary-color), #6366f1);
            color: white;
            padding: 20px 24px;
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .section-content {
            padding: 24px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 8px;
            display: block;
        }

        .form-control, .form-select {
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 10px 12px;
            transition: all 0.2s;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), #6366f1);
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.2s;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success-color), #059669);
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
        }

        .table {
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #e5e7eb;
        }

        .table thead th {
            background-color: #f8fafc;
            border: none;
            font-weight: 600;
            color: var(--dark-color);
            padding: 15px 12px;
        }

        .table tbody td {
            padding: 12px;
            vertical-align: middle;
            border-color: #f1f5f9;
        }

        .badge {
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 6px;
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }

        .spinner-border {
            width: 2rem;
            height: 2rem;
        }

        .filter-group {
            background: #f8fafc;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .checkbox-group {
            display: flex;
            gap: 20px;
            align-items: center;
            margin-top: 10px;
        }

        .form-check {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-check-input {
            margin: 0;
        }

        .rule-text {
            font-size: 1.1rem;
            line-height: 1.6;
            padding: 15px;
            background: #f8fafc;
            border-left: 4px solid var(--primary-color);
            border-radius: 0 8px 8px 0;
            margin-bottom: 15px;
        }

        .confidence-high { color: var(--success-color); font-weight: 600; }
        .confidence-medium { color: var(--warning-color); font-weight: 600; }
        .confidence-low { color: var(--danger-color); font-weight: 600; }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 16px;
            opacity: 0.5;
        }

        @media (max-width: 768px) {
            .main-container {
                padding: 15px;
            }
            
            .section-content {
                padding: 16px;
            }
            
            .table-responsive {
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Header -->
        <div class="text-center mb-4">
            <h1 class="h2 text-dark mb-2">
                <i class="fas fa-chart-network me-2" style="color: var(--primary-color);"></i>
                Analisis FP-Growth
            </h1>
            <p class="text-muted">Analisis pola pembelian menggunakan algoritma Frequent Pattern Growth</p>
        </div>

        <!-- Section 1: Inisialisasi -->
        <div class="section-card">
            <h2 class="section-header">
                <i class="fas fa-cog me-2"></i>
                Inisialisasi Parameter
            </h2>
            <div class="section-content">
                <form id="initForm">
                    <div class="row">
                        <!-- Rentang Tanggal -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control" id="dateFrom" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Tanggal Selesai</label>
                                <input type="date" class="form-control" id="dateTo" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Parameter Algoritma -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Minimum Support</label>
                                <input type="number" class="form-control" id="minSupport" 
                                       min="0.01" max="1" step="0.01" value="0.1">
                                <small class="text-muted">Rentang: 0.01 - 1.0</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Minimum Confidence</label>
                                <input type="number" class="form-control" id="minConfidence" 
                                       min="0.01" max="1" step="0.01" value="0.2">
                                <small class="text-muted">Rentang: 0.01 - 1.0</small>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Options -->
                    <div class="filter-group">
                        <h5 class="mb-3">Filter Data (Opsional)</h5>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Kategori</label>
                                    <select class="form-select" id="categorySelect" multiple>
                                        <option value="">Memuat kategori...</option>
                                    </select>
                                    <div class="checkbox-group">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="selectAllCategories">
                                            <label class="form-check-label" for="selectAllCategories">
                                                Pilih Semua Kategori
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Event</label>
                                    <select class="form-select" id="eventSelect" multiple>
                                        <option value="">Memuat event...</option>
                                    </select>
                                    <div class="checkbox-group">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="selectAllEvents">
                                            <label class="form-check-label" for="selectAllEvents">
                                                Pilih Semua Event
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Item Spesifik (Opsional)</label>
                                    <select class="form-select" id="itemSelect">
                                        <option value="">Pilih item tertentu (opsional)</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Operator Filter</label>
                                    <select class="form-select" id="operatorSelect">
                                        <option value="and">DAN (AND)</option>
                                        <option value="or">ATAU (OR)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-center">
                        <button type="submit" class="btn btn-primary btn-lg me-3">
                            <i class="fas fa-table me-2"></i>
                            Tampilkan Data
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Preview Data -->
        <div class="section-card" id="previewSection" style="display: none;">
            <h2 class="section-header">
                <i class="fas fa-eye me-2"></i>
                Preview Data Transaksi
            </h2>
            <div class="section-content">
                <div id="previewContent">
                    <div class="loading">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-2">Memuat data...</p>
                    </div>
                </div>
                <div class="text-center mt-3" id="startAnalysisButton" style="display: none;">
                    <button type="button" class="btn btn-success btn-lg" onclick="startFPGrowthAnalysis()">
                        <i class="fas fa-play me-2"></i>
                        Mulai Analisis FP-Growth
                    </button>
                </div>
            </div>
        </div>

        <!-- Section 2: Diagram Pie -->
        <div class="section-card" id="chartSection" style="display: none;">
            <h2 class="section-header">
                <i class="fas fa-chart-pie me-2"></i>
                Distribusi Item
            </h2>
            <div class="section-content">
                <div class="row">
                    <div class="col-md-8">
                        <canvas id="itemChart" width="400" height="200"></canvas>
                    </div>
                    <div class="col-md-4">
                        <div id="itemStats"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 3: Aturan Asosiasi (Table) -->
        <div class="section-card" id="rulesSection" style="display: none;">
            <h2 class="section-header">
                <i class="fas fa-table me-2"></i>
                Aturan Asosiasi
            </h2>
            <div class="section-content">
                <div class="table-responsive" id="rulesTable">
                    <!-- Table will be populated here -->
                </div>
            </div>
        </div>

        <!-- Section 4: Representasi Aturan -->
        <div class="section-card" id="rulesTextSection" style="display: none;">
            <h2 class="section-header">
                <i class="fas fa-comments me-2"></i>
                Interpretasi Aturan
            </h2>
            <div class="section-content">
                <div id="rulesText">
                    <!-- Rules text will be populated here -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global variables
        let analysisData = null;
        let itemChart = null;

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            setupCSRF();
            loadDropdownData();
            setupEventListeners();
        });

        function setupCSRF() {
            // Setup CSRF token for all AJAX requests
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            window.Laravel = { csrfToken: token };
        }

        function setupEventListeners() {
            // Form submission
            document.getElementById('initForm').addEventListener('submit', function(e) {
                e.preventDefault();
                previewData();
            });

            // Select all checkboxes
            document.getElementById('selectAllCategories').addEventListener('change', function() {
                const categorySelect = document.getElementById('categorySelect');
                if (this.checked) {
                    categorySelect.disabled = true;
                    categorySelect.value = '';
                } else {
                    categorySelect.disabled = false;
                }
            });

            document.getElementById('selectAllEvents').addEventListener('change', function() {
                const eventSelect = document.getElementById('eventSelect');
                if (this.checked) {
                    eventSelect.disabled = true;
                    eventSelect.value = '';
                } else {
                    eventSelect.disabled = false;
                }
            });
        }

        async function loadDropdownData() {
            try {
                // Load categories
                const categoriesResponse = await fetch('/fpgrowth/categories');
                const categories = await categoriesResponse.json();
                populateSelect('categorySelect', categories, 'id', 'jenis_pesanan');

                // Load events
                const eventsResponse = await fetch('/fpgrowth/events');
                const events = await eventsResponse.json();
                populateSelect('eventSelect', events, 'id', 'jenis_acara');

                // Load items
                const itemsResponse = await fetch('/fpgrowth/items');
                const items = await itemsResponse.json();
                populateSelect('itemSelect', items, 'nama_item', 'nama_item', true);

            } catch (error) {
                console.error('Error loading dropdown data:', error);
                showAlert('Error memuat data dropdown', 'danger');
            }
        }

        function populateSelect(selectId, data, valueField, textField, includeEmpty = false) {
            const select = document.getElementById(selectId);
            select.innerHTML = '';
            
            if (includeEmpty) {
                select.appendChild(new Option('-- Pilih Item (Opsional) --', ''));
            }
            
            data.forEach(item => {
                const option = new Option(item[textField], item[valueField]);
                select.appendChild(option);
            });
        }

        async function previewData() {
            const previewSection = document.getElementById('previewSection');
            const previewContent = document.getElementById('previewContent');
            
            previewSection.style.display = 'block';
            previewContent.innerHTML = `
                <div class="loading">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2">Memuat preview data...</p>
                </div>
            `;

            try {
                const formData = getFormData();
                const queryString = new URLSearchParams(formData).toString();
                
                const response = await fetch(`/fpgrowth/preview-data?${queryString}`);
                const result = await response.json();

                if (result.status === 'success') {
                    displayPreviewData(result.data, result.total_transactions, result.filters_applied);
                    document.getElementById('startAnalysisButton').style.display = 'block';
                } else {
                    previewContent.innerHTML = `
                        <div class="empty-state">
                            <i class="fas fa-exclamation-triangle"></i>
                            <h5>Tidak Ada Data</h5>
                            <p>${result.message}</p>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Error previewing data:', error);
                previewContent.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h5>Error</h5>
                        <p>Terjadi kesalahan saat memuat data</p>
                    </div>
                `;
            }
        }

        function displayPreviewData(data, totalTransactions, filtersApplied) {
            const previewContent = document.getElementById('previewContent');
            
            let html = `
                <div class="mb-3">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="alert alert-info">
                                <strong>Total Transaksi:</strong> ${totalTransactions}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="alert alert-secondary">
                                <strong>Filter:</strong> ${filtersApplied.filter_description}
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tanggal</th>
                                <th>Kategori</th>
                                <th>Event</th>
                                <th>Items</th>
                                <th>Jumlah Items</th>
                                <th>Total Harga</th>
                            </tr>
                        </thead>
                        <tbody>
            `;

            data.slice(0, 10).forEach(transaction => {
                html += `
                    <tr>
                        <td>${transaction.id}</td>
                        <td>${transaction.tanggal}</td>
                        <td><span class="badge bg-primary">${transaction.kategori}</span></td>
                        <td><span class="badge bg-success">${transaction.event}</span></td>
                        <td>${transaction.items_string}</td>
                        <td><span class="badge bg-warning">${transaction.jumlah_items}</span></td>
                        <td>Rp ${new Intl.NumberFormat('id-ID').format(transaction.harga_total)}</td>
                    </tr>
                `;
            });

            html += `
                        </tbody>
                    </table>
                </div>
            `;

            if (data.length > 10) {
                html += `<p class="text-muted text-center">Menampilkan 10 dari ${data.length} transaksi</p>`;
            }

            previewContent.innerHTML = html;
        }

        async function startFPGrowthAnalysis() {
            // Hide sections and show loading
            ['chartSection', 'rulesSection', 'rulesTextSection'].forEach(id => {
                document.getElementById(id).style.display = 'none';
            });

            const analysisButton = document.getElementById('startAnalysisButton');
            analysisButton.innerHTML = `
                <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                Sedang menganalisis...
            `;
            analysisButton.disabled = true;

            try {
                const formData = getFormData();
                
                // Determine which analysis to use
                let endpoint = '/fpgrowth/analyze-by-category';
                if (formData.item_name) {
                    endpoint = '/fpgrowth/analyze-by-item';
                    formData.analysis_type = 'general';
                }

                const queryString = new URLSearchParams(formData).toString();
                const response = await fetch(`${endpoint}?${queryString}`);
                const result = await response.json();

                if (result.status === 'success') {
                    analysisData = result.data;
                    displayAnalysisResults(result);
                } else {
                    showAlert(result.message || 'Gagal melakukan analisis', 'warning');
                }
            } catch (error) {
                console.error('Error during analysis:', error);
                showAlert('Terjadi kesalahan saat melakukan analisis', 'danger');
            } finally {
                analysisButton.innerHTML = `
                    <i class="fas fa-play me-2"></i>
                    Mulai Analisis FP-Growth
                `;
                analysisButton.disabled = false;
            }
        }

        function displayAnalysisResults(result) {
            // Display pie chart
            displayItemChart(result.data.item_frequency);
            
            // Display rules table
            displayRulesTable(result.data.association_rules);
            
            // Display rules text
            displayRulesText(result.data.association_rules);

            // Show sections
            ['chartSection', 'rulesSection', 'rulesTextSection'].forEach(id => {
                document.getElementById(id).style.display = 'block';
            });
        }

        function displayItemChart(itemFrequency) {
            const ctx = document.getElementById('itemChart').getContext('2d');
            
            // Destroy existing chart
            if (itemChart) {
                itemChart.destroy();
            }

            // Prepare data
            const sortedItems = Object.entries(itemFrequency)
                .sort(([,a], [,b]) => b - a)
                .slice(0, 10); // Top 10 items

            const labels = sortedItems.map(([item]) => item);
            const data = sortedItems.map(([,frequency]) => frequency);
            const colors = [
                '#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6',
                '#06b6d4', '#84cc16', '#f97316', '#ec4899', '#6b7280'
            ];

            itemChart = new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: labels,
                    datasets: [{
                        data: data,
                        backgroundColor: colors,
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true
                            }
                        }
                    }
                }
            });

            // Display stats
            const statsContainer = document.getElementById('itemStats');
            let statsHtml = '<h5>Top Items</h5>';
            
            sortedItems.forEach(([item, frequency], index) => {
                const percentage = ((frequency / Object.values(itemFrequency).reduce((a, b) => a + b, 0)) * 100).toFixed(1);
                statsHtml += `
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span style="color: ${colors[index]}">
                            <i class="fas fa-circle me-2"></i>${item}
                        </span>
                        <span class="badge bg-light text-dark">${frequency} (${percentage}%)</span>
                    </div>
                `;
            });

            statsContainer.innerHTML = statsHtml;
        }

        function displayRulesTable(rules) {
            const rulesContainer = document.getElementById('rulesTable');
            
            if (!rules || rules.length === 0) {
                rulesContainer.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-info-circle"></i>
                        <h5>Tidak Ada Aturan</h5>
                        <p>Tidak ditemukan aturan asosiasi dengan parameter yang diberikan</p>
                    </div>
                `;
                return;
            }

            let html = `
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Antecedent (Jika)</th>
                            <th>Consequent (Maka)</th>
                            <th>Support</th>
                            <th>Confidence</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            rules.forEach((rule, index) => {
                const confidenceClass = rule.confidence >= 0.7 ? 'confidence-high' : 
                                      rule.confidence >= 0.5 ? 'confidence-medium' : 'confidence-low';
                html += `
                    <tr>
                        <td>${index + 1}</td>
                        <td><span class="badge bg-info">${rule.antecedent.join(', ')}</span></td>
                        <td><span class="badge bg-success">${rule.consequent.join(', ')}</span></td>
                        <td>${(rule.support * 100).toFixed(2)}%</td>
                        <td class="${confidenceClass}">${(rule.confidence * 100).toFixed(2)}%</td>
                    </tr>
                `;
            });
            html += `
                    </tbody>
                </table>
            `;

            rulesContainer.innerHTML = html;
        }

        function displayRulesText(rules) {
            const rulesTextContainer = document.getElementById('rulesText');
            
            if (!rules || rules.length === 0) {
                rulesTextContainer.innerHTML = `
                    <div class="empty-state">
                        <i class="fas fa-info-circle"></i>
                        <h5>Tidak Ada Aturan</h5>
                        <p>Tidak ditemukan aturan asosiasi untuk diinterpretasikan</p>
                    </div>
                `;
                return;
            }

            let html = '';
            
            rules.slice(0, 5).forEach((rule, index) => {
                const confidencePct = (rule.confidence * 100).toFixed(2);
                const supportPct = (rule.support * 100).toFixed(2);
                
                html += `
                    <div class="rule-text">
                        <strong>Aturan ${index + 1}:</strong><br>
                        <span class="text-primary">Jika</span> pelanggan membeli 
                        <strong class="text-info">${rule.antecedent.join(' dan ')}</strong>, 
                        <span class="text-success">maka</span> kemungkinan besar pelanggan juga akan membeli 
                        <strong class="text-success">${rule.consequent.join(' dan ')}</strong>
                        dengan tingkat kepercayaan <strong>${confidencePct}%</strong> 
                        dan dukungan <strong>${supportPct}%</strong>.
                    </div>
                `;
            });

            if (rules.length > 5) {
                html += `<p class="text-muted text-center">Menampilkan 5 aturan teratas dari ${rules.length} aturan yang ditemukan</p>`;
            }

            rulesTextContainer.innerHTML = html;
        }

        function getFormData() {
            const formData = {
                date_from: document.getElementById('dateFrom').value,
                date_to: document.getElementById('dateTo').value,
                min_support: document.getElementById('minSupport').value,
                min_confidence: document.getElementById('minConfidence').value,
                operator: document.getElementById('operatorSelect').value
            };

            // Handle categories
            if (document.getElementById('selectAllCategories').checked) {
                formData.select_all_categories = true;
            } else {
                const categorySelect = document.getElementById('categorySelect');
                const selectedCategories = Array.from(categorySelect.selectedOptions).map(option => option.value);
                if (selectedCategories.length > 0) {
                    formData.category_ids = selectedCategories;
                }
            }

            // Handle events
            if (document.getElementById('selectAllEvents').