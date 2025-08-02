@extends('layouts.app')
@section('title', 'FP-Growth Analysis')
@section('styles')
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #f8f9fa;
    color: #333;
    line-height: 1.6;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 30px;
    overflow: hidden;
}

.card-header {
    background: linear-gradient(135deg, #4467DC 0%, #3a5bc7 100%);
    color: white;
    padding: 18px 25px;
    font-weight: 600;
    font-size: 18px;
    border-bottom: 3px solid #2c4bc9;
    display: flex;
    align-items: center;
    gap: 10px;
}

.card-header::before {
    content: '';
    width: 4px;
    height: 20px;
    background: rgba(255, 255, 255, 0.3);
    border-radius: 2px;
}
.card-body {
    padding: 20px;
}

.form-group[style*="text-align:center"] {
    margin-top: 35px;
    padding-top: 25px;
    border-top: 2px solid #e1e8ed;
}

.form-row {
    display: flex;
    gap: 25px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

.form-col {
    flex: 1;
    min-width: 250px;
}
        
label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #2c3e50;
    font-size: 14px;
    letter-spacing: 0.5px;
}
input[type="date"], input[type="number"], input[type="text"], 
select {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e1e8ed;
    border-radius: 8px;
    font-size: 14px;
    transition: all 0.3s ease;
    background-color: #fafbfc;
}
input[type="date"]:focus, input[type="number"]:focus,input[type="text"]:focus, 
select:focus {
    outline: none;
    border-color: #4467DC;
    background-color: white;
    box-shadow: 0 0 0 3px rgba(68, 103, 220, 0.1);
}
.checkbox-container {
    border: 2px solid #e1e8ed;
    border-radius: 8px;
    max-height: 180px;
    overflow-y: auto;
    padding: 15px;
    background: #fafbfc;
    transition: border-color 0.3s ease;
}
.checkbox-container:hover {
    border-color: #4467DC;
}
.checkbox-item {
    display: flex;
    align-items: center;
    padding: 8px 0;
    transition: background-color 0.2s ease;
    border-radius: 4px;
    margin: 2px 0;
}
.checkbox-item:hover {
    background-color: rgba(68, 103, 220, 0.05);
    padding-left: 8px;
}
.checkbox-item input[type="checkbox"] {
    width: auto;
    margin-right: 12px;
    accent-color: #4467DC;
    transform: scale(1.1);
}

.checkbox-item label {
    margin-bottom: 0;
    cursor: pointer;
    font-weight: 500;
    color: #2c3e50;
}
        
.select-all {
    background: linear-gradient(135deg, #4467DC 0%, #3a5bc7 100%);
    color: white;
    padding: 12px 15px;
    margin: -15px -15px 15px -15px;
    border-radius: 6px 6px 0 0;
    font-weight: 600;
    font-size: 14px;
}
.select-all .checkbox-item {
    color: white;
    font-weight: 600;
}
.select-all input[type="checkbox"] {
    accent-color: white;
    transform: scale(1.1);
}
.btn {
    padding: 14px 30px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    position: relative;
    overflow: hidden;
}
.btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
}
.btn:hover::before {
    left: 100%;
}
.btn-primary {
    background: linear-gradient(135deg, #4467DC 0%, #3a5bc7 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(68, 103, 220, 0.3);
}
.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(68, 103, 220, 0.4);
}
.btn-success {
    background: #27ae60;
    color: white;
}
.btn-success:hover {
    background: #229954;
}
.table-container {
    overflow-x: auto;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}     
th, td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

th {
    background: #f8f9fa;
    font-weight: 600;
    color: #555;
}

tr:hover {
    background: #f8f9fa;
}

.alert {
    padding: 15px;
    border-radius: 4px;
    margin-bottom: 20px;
}

.alert-info {
    background: #d1ecf1;
    border-left: 4px solid #3498db;
    color: #0c5460;
}

.alert-success {
    background: #d4edda;
    border-left: 4px solid #27ae60;
    color: #155724;
}

.alert-warning {
    background: #fff3cd;
    border-left: 4px solid #f39c12;
    color: #856404;
}



.rule-text {
    font-size: 16px;
    padding: 10px;
    background: #f8f9fa;
    border-left: 4px solid #3498db;
    margin: 10px 0;
    border-radius: 4px;
}

.loading {
    text-align: center;
    padding: 40px;
    color: #666;
}

.hidden {
    display: none;
}
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}
.stat-card {
    background: #4467DC;
    color: white;
    padding: 20px;
    border-radius: 8px;
    text-align: center;
}
.stat-value {
    font-size: 24px;
    font-weight: bold;
    margin-bottom: 5px;
}  
.stat-label {
    font-size: 14px;
    opacity: 0.9;
}
.btn-danger {
    background-color: #dc3545;
    color: white;
    border: 1px solid #dc3545;
}
.btn-danger:hover {
    background-color: #c82333;
    border-color: #bd2130;
}
.scrollable-table-container {
    max-height: 400px;
    overflow-y: auto;
    overflow-x: hidden;
    border: 1px solid #ddd;
    border-radius: 4px;
}
.scrollable-table-container table {
    margin-bottom: 0;
}
.scrollable-table-container table thead th {
    position: sticky;
    top: 0;
    background-color: #f8f9fa;
    z-index: 10;
    border-bottom: 2px solid #dee2e6;
}
.scrollable-rules-container {
    max-height: 450px; 
    overflow-y: auto;
    padding-right: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    background-color: #f9f9f9;
}
.rule-text {
    padding: 15px;
    margin-bottom: 10px;
    background-color: white;
    border: 1px solid #e0e0e0;
    border-radius: 5px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.scrollable-table-container::-webkit-scrollbar,
.scrollable-rules-container::-webkit-scrollbar {
    width: 8px;
}

.scrollable-table-container::-webkit-scrollbar-track,
.scrollable-rules-container::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

.scrollable-table-container::-webkit-scrollbar-thumb,
.scrollable-rules-container::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 4px;
}

.scrollable-table-container::-webkit-scrollbar-thumb:hover,
.scrollable-rules-container::-webkit-scrollbar-thumb:hover {
    background: #555;
}

.scroll-indicator {
    text-align: center;
    padding: 8px;
    background-color: #e9ecef;
    font-size: 12px;
    color: #6c757d;
    border-top: 1px solid #dee2e6;
}
.accordion-header {
    cursor: pointer;
    display: flex;
    justify-content: flex-start;
    align-items: center;
    transition: all 0.3s ease;
    user-select: none;
    gap: 10px; 
}

.accordion-header .accordion-icon {
    margin-left: auto; 
}
.accordion-header:hover {
    background-color: #1a252f;
}
.accordion-icon {
    font-size: 18px;
    transition: transform 0.3s ease;
}
.accordion-header.collapsed .accordion-icon {
    transform: rotate(-90deg);
}
.accordion-content {
    max-height: 2000px;
    overflow: hidden;
    transition: max-height 0.3s ease;
}
.accordion-content.collapsed {
    max-height: 0;
    padding: 0 20px;
}
.accordion-content.expanded {
    max-height: 2000px;
    padding: 20px;
}
.treemap-container {
    display: flex;
    justify-content: center;
    max-width: 1000px;
    margin: 20px auto;
    min-height: 550px; 
    border: 1px solid #ddd;
    border-radius: 8px;
    background-color: #f9f9f9;
    overflow: hidden; /* Untuk responsif */
}

#treemapChart {
    width: 100%;
    height: 550px;
    min-width: 600px; 
}
.treemap-tooltip {
    position: absolute;
    background: rgba(0, 0, 0, 0.8);
    color: white;
    padding: 10px;
    border-radius: 5px;
    font-size: 12px;
    pointer-events: none;
    z-index: 1000;
    box-shadow: 0 2px 4px rgba(0,0,0,0.3);
}
.search-container {
    margin-bottom: 20px;
    position: relative;
}

.search-box {
    width: 100%;
    padding: 12px 45px 12px 15px;
    border: 2px solid #e1e8ed;
    border-radius: 8px;
    font-size: 14px;
    transition: all 0.3s ease;
    background-color: #fafbfc;
}

.search-box:focus {
    outline: none;
    border-color: #4467DC;
    background-color: white;
    box-shadow: 0 0 0 3px rgba(68, 103, 220, 0.1);
}

.search-icon {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #666;
    font-size: 16px;
    pointer-events: none;
}

.clear-search {
    position: absolute;
    right: 40px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #666;
    cursor: pointer;
    font-size: 16px;
    padding: 2px;
    display: none;
}

.clear-search:hover {
    color: #dc3545;
}

.search-results-info {
    background: #e3f2fd;
    color: #1976d2;
    padding: 8px 12px;
    border-radius: 4px;
    font-size: 13px;
    margin-bottom: 15px;
    display: none;
}

.rule-text.hidden {
    display: none !important;
}

.no-results {
    text-align: center;
    padding: 40px 20px;
    color: #666;
    font-style: italic;
    background: #f8f9fa;
    border-radius: 8px;
    margin: 20px 0;
    display: none;
}
</style>
@endsection
@section('content')
    <div class="container">
        <h1 style="text-align: center; margin-bottom: 30px; color: #2c3e50;">FP-Growth Analysis</h1>
        <!-- Bagian 1: Inisialisasi -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-chart-bar"></i>
                Inisialisasi Parameter
            </div>
            <div class="card-body">
                <form id="initForm">
                    <div class="form-row">
                        <div class="form-col">
                            <label for="date_from">Tanggal Awal:</label>
                            <input type="date" id="date_from" name="date_from" required>
                        </div>
                        <div class="form-col">
                            <label for="date_to">Tanggal Akhir:</label>
                            <input type="date" id="date_to" name="date_to" required>
                        </div>
                    </div>
                    
                   <div class="form-row">
                        <div class="form-col">
                            <label for="min_support">Tingkat Kemunculan Minimal kombinasi item yang dihasilkan (1%-100%):</label>
                            <input type="number" id="min_support" name="min_support" value="30" min="1" max="100" step="1" required>
                            <small class="form-text text-muted">Masukkan nilai dalam persen (contoh: 30 untuk 30%)</small>
                        </div>
                        <div class="form-col">
                            <label for="min_confidence">Tingkat Kepastian Minimal kombinasi item yang dihasilkan (1%-100%):</label>
                            <input type="number" id="min_confidence" name="min_confidence" value="70" min="1" max="100" step="1" required>
                            <small class="form-text text-muted">Masukkan nilai dalam persen (contoh: 70 untuk 70%)</small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-col">
                            <label>Kategori:</label>
                            <div class="checkbox-container" id="categoryContainer">
                                <div class="select-all">
                                    <label class="checkbox-item">
                                        <input type="checkbox" id="select_all_categories" name="select_all_categories">
                                        <span>Pilih Semua Kategori</span>
                                    </label>
                                </div>
                                <div id="categoryList">
                                    <!-- Categories akan dimuat di sini -->
                                </div>
                            </div>
                        </div>
                        <div class="form-col">
                            <label>Acara:</label>
                            <div class="checkbox-container" id="eventContainer">
                                <div class="select-all">
                                    <label class="checkbox-item">
                                        <input type="checkbox" id="select_all_events" name="select_all_events">
                                        <span>Pilih Semua Acara</span>
                                    </label>
                                </div>
                                <div id="eventList">
                                    <!-- Events akan dimuat di sini -->
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-row">
                         <div class="form-col"id="operatorContainer" style="display: none;">
                            <label for="operator">Operator Kategori & Acara:</label>
                            <select id="operator" name="operator">
                                <option value="and">DAN (AND) - Keduanya harus dipenuhi</option>
                                <option value="or">ATAU (OR) - Salah satu dipenuhi</option>
                            </select>
                        </div>
                        <div class="form-col">
                            <label for="item_name">Item Rekomendasi Spesifik (Opsional):</label>
                            <input type="text" id="item_name" name="item_name" placeholder="Nama item (kosongkan jika tidak diperlukan)">
                        </div>
                    </div>
                    
                    <div class="form-group" style="text-align: center; margin-top: 30px;">
                        <button type="button" class="btn btn-primary" onclick="previewData()">📋 Tampilkan Data</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Preview Data -->
        <div class="card hidden" id="previewCard">
            <div class="card-header">
                📋 Preview Data Transaksi
            </div>
            <div class="card-body">
                <div id="previewStats" class="stats-grid"></div>
                <div class="table-container">
                    <div class="scrollable-table-container">
                        <table id="previewTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tanggal</th>
                                    <th>Kategori</th>
                                    <th>Acara</th>
                                    <th>Items</th>
                                    <th>Jumlah Items</th>
                                    <th>Total Harga</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>                        
                    </div>
                    <div id="previewScrollIndicator" class="scroll-indicator hidden">
                    ⬇️ Scroll ke bawah untuk melihat data lainnya
                    </div>
                </div>
                <div style="text-align: center; margin-top: 20px;">
                    <button type="button" class="btn btn-success" onclick="startAnalysis()">🚀 Mulai Analisis FP-Growth</button>    
                </div>
            </div>
        </div> 
        <!-- Bagian 2: Diagram Treemap Item Frequency -->
        <div class="card hidden" id="pieCard">
            <div class="card-header accordion-header" onclick="toggleAccordion('pieContent')">
                <div class="accordion-header-left">
                    <i class="fas fa-chart-bar"></i>
                    Distribusi Frekuensi Item (Treemap)
                </div>
                <span class="accordion-icon">▼</span>
            </div>
            <div class="card-body accordion-content expanded" id="pieContent">
                <div class="treemap-container">
                    <div id="treemapChart"></div>
                </div>
                <div class="scrollable-table-container">
                    <table id="frequencyTable">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Frekuensi</th>
                                <th>Persentase</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div id="frequencyScrollIndicator" class="scroll-indicator hidden">
                    ⬇️ Scroll ke bawah untuk melihat item lainnya
                </div>
            </div>
        </div>
        <!-- Bagian 3: Association Rules Table -->
        <div class="card hidden" id="rulesCard">
            <div class="card-header accordion-header" onclick="toggleAccordion('rulesContent')">
                <i class="fas fa-list"></i>
                    Aturan Asosiasi (Association Rules)
                <span id="rulesCount" class="badge" style="background-color:#007bff;color:white;padding:4px 8px;border-radius:12px;margin-right:10px;"></span>
                <span class="accordion-icon">▼</span>
            </div>
            <div class="card-body accordion-content expanded" id="rulesContent">
                <div class="scrollable-table-container">
                    <table id="rulesTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Antecedent (Jika)</th>
                                <th>Consequent (Maka)</th>
                                <th>Support</th>
                                <th>Confidence</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div id="rulesScrollIndicator" class="scroll-indicator hidden">
                    ⬇️ Scroll ke bawah untuk melihat aturan lainnya
                </div>
            </div>
        </div>
        <!-- Bagian 4: representasi rules -->
        <div class="card hidden" id="rulesTextCard">
            <div class="card-header accordion-header" onclick="toggleAccordion('rulesTextContent')">
                <i class="fas fa-lightbulb"></i>
                Representasi Aturan
                <span id="rulesTextCount" class="badge" style="background-color:#28a745;color:white;padding:4px 8px;border-radius:12px;margin-right:10px;"></span>
                <span class="accordion-icon">▼</span>
            </div>
            <div class="card-body accordion-content expanded" id="rulesTextContent">
                <!-- Search Container -->
                <div class="search-container">
                    <input type="text" id="rulesSearch" class="search-box" placeholder="Cari item dalam aturan... (contoh: Nasi Gudeg, Teh Manis)">
                    <i class="fas fa-search search-icon"></i>
                    <button type="button" class="clear-search" id="clearSearch" onclick="clearRulesSearch()">✖</button>
                </div>
                <!-- Search Results Info -->
                <div id="searchResultsInfo" class="search-results-info"></div>
                <!-- No Results Message -->
                <div id="noResults" class="no-results">
                    <i class="fas fa-search" style="font-size: 24px; margin-bottom: 10px; display: block;"></i>
                    Tidak ada aturan yang cocok dengan pencarian Anda.
                </div>
                <div id="rulesTextContainer" class="scrollable-rules-container">
                    <!-- Rules dalam bentuk kalimat -->
                </div>
                <div id="rulesTextScrollIndicator" class="scroll-indicator hidden">
                    ⬇️ Scroll ke bawah untuk melihat representasi aturan lainnya
                </div>
            </div>
            <div style="text-align:center;margin-top:20px;margin-bottom:20px;">
                <button type="button" class="btn btn-danger" onclick="exportToPDF()" style="margin-left:15px;">📄 Simpan ke PDF</button>
            </div>
        </div>
        <!-- Loading indicator -->
        <div class="loading hidden" id="loadingIndicator">
            <p>Sedang memproses data...</p>
        </div>
    </div>
 @endsection
@section('scripts')
    <script>
        let currentData = null; 
        
        // Setup CSRF token untuk AJAX
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        // Load initial data
        document.addEventListener('DOMContentLoaded', function() {
            loadCategories();
            loadEvents();
            setupEventListeners();
        });       
        function setupEventListeners() {
            // Select all categories checkbox
            document.getElementById('select_all_categories').addEventListener('change', function() {
                const categoryCheckboxes = document.querySelectorAll('#categoryList input[type="checkbox"]');
                categoryCheckboxes.forEach(cb => cb.checked = this.checked);
            });          
            // Select all events checkbox
            document.getElementById('select_all_events').addEventListener('change', function() {
                const eventCheckboxes = document.querySelectorAll('#eventList input[type="checkbox"]');
                eventCheckboxes.forEach(cb => cb.checked = this.checked);
            });
        }       
        async function loadCategories() {
            try {
                const response = await fetch('/fpgrowth/categories');
                const categories = await response.json();               
                const categoryList = document.getElementById('categoryList');
                categoryList.innerHTML = '';               
                categories.forEach(category => {
                    const div = document.createElement('div');
                    div.className = 'checkbox-item';
                    div.innerHTML = `
                        <input type="checkbox" name="category_ids[]" value="${category.id}" id="cat_${category.id}">
                        <label for="cat_${category.id}">${category.jenis_pesanan}</label>
                    `;
                    categoryList.appendChild(div);
                });
            } catch (error) {
                console.error('Error loading categories:', error);
            }
        }       
        async function loadEvents() {
            try {
                const response = await fetch('/fpgrowth/events');
                const events = await response.json();              
                const eventList = document.getElementById('eventList');
                eventList.innerHTML = '';                
                events.forEach(event => {
                    const div = document.createElement('div');
                    div.className = 'checkbox-item';
                    div.innerHTML = `
                        <input type="checkbox" name="event_ids[]" value="${event.id}" id="event_${event.id}">
                        <label for="event_${event.id}">${event.jenis_acara}</label>
                    `;
                    eventList.appendChild(div);
                });
            } catch (error) {
                console.error('Error loading events:', error);
            }
        }       
        async function previewData() {
            const formData = new FormData(document.getElementById('initForm'));      
            // Get selected categories and events
            const categoryIds = Array.from(document.querySelectorAll('input[name="category_ids[]"]:checked')).map(cb => cb.value);
            const eventIds = Array.from(document.querySelectorAll('input[name="event_ids[]"]:checked')).map(cb => cb.value);       
            // PERBAIKAN: Buat object untuk dikirim sebagai JSON
            const requestData = {
                date_from: document.getElementById('date_from').value,
                date_to: document.getElementById('date_to').value,
                min_support: document.getElementById('min_support').value,
                min_confidence: document.getElementById('min_confidence').value,
                operator: document.getElementById('operator').value,
                item_name: document.getElementById('item_name').value,
                category_ids: categoryIds,
                event_ids: eventIds,
                select_all_categories: document.getElementById('select_all_categories').checked,
                select_all_events: document.getElementById('select_all_events').checked
            };      
            try {
                showLoading(true);
                // PERBAIKAN: Kirim sebagai POST dengan JSON
                const response = await fetch('/fpgrowth/preview-data', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify(requestData)
                });          
                const result = await response.json();           
                if (result.status === 'success') {
                    displayPreviewData(result);
                    document.getElementById('previewCard').classList.remove('hidden');
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat memuat data preview');
            } finally {
                showLoading(false);
            }
        }
        function displayPreviewData(result) {
            // Display stats
            const statsContainer = document.getElementById('previewStats');
            statsContainer.innerHTML = `
                <div class="stat-card">
                    <div class="stat-value">${result.total_transactions}</div>
                    <div class="stat-label">Total Transaksi</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">${result.filters_applied.filter_description}</div>
                    <div class="stat-label">Filter Diterapkan</div>
                </div>
            `;
            
            // Display table
            const tbody = document.querySelector('#previewTable tbody');
            tbody.innerHTML = '';
            
            result.data.forEach(row => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${row.id}</td>
                    <td>${row.tanggal}</td>
                    <td>${row.kategori}</td>
                    <td>${row.event}</td>
                    <td>${row.items_string}</td>
                    <td>${row.jumlah_items}</td>
                    <td>Rp ${row.harga_total ? Math.floor(row.harga_total).toLocaleString() : '0'}</td>
                `;
                tbody.appendChild(tr);
            });
            
            currentData = result;
            const previewScrollIndicator = document.getElementById('previewScrollIndicator');
            if (result.data.length > 15) {
                previewScrollIndicator.classList.remove('hidden');
            } else {
                previewScrollIndicator.classList.add('hidden');
            }
        }
        
        async function startAnalysis() {
            if (!currentData) {
                alert('Silakan tampilkan data terlebih dahulu');
                return;
            }
            
            // Ambil data dari form
            const categoryIds = Array.from(document.querySelectorAll('input[name="category_ids[]"]:checked')).map(cb => cb.value);
            const eventIds = Array.from(document.querySelectorAll('input[name="event_ids[]"]:checked')).map(cb => cb.value);
            const itemName = document.getElementById('item_name').value.trim();
            
            // Buat requestData yang lengkap
            const requestData = {
                date_from: document.getElementById('date_from').value,
                date_to: document.getElementById('date_to').value,
                min_support: document.getElementById('min_support').value,
                min_confidence: document.getElementById('min_confidence').value,
                operator: document.getElementById('operator').value,
                category_ids: categoryIds,
                event_ids: eventIds,
                select_all_categories: document.getElementById('select_all_categories').checked,
                select_all_events: document.getElementById('select_all_events').checked
            };
            
            // Tentukan endpoint dan tambahkan parameter item jika diperlukan
            let endpoint = '/fpgrowth/analyze-by-category';
            if (itemName) {
                endpoint = '/fpgrowth/analyze-by-item';
                requestData.item_name = itemName;
                requestData.analysis_type = 'item_focused'; // atau 'general' sesuai kebutuhan
            }
            
            try {
                showLoading(true);
                const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify(requestData)
                });
                
                const result = await response.json();
                
                if (result.status === 'success') {
                displayAnalysisResults(result);
                } else {
                alert('Error: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat melakukan analisis');
            } finally {
                showLoading(false);
            }
            }
        
        function displayAnalysisResults(result) {
            console.log(`Parameters used: Support: ${result.parameters.min_support * 100}%, Confidence: ${result.parameters.min_confidence * 100}%`);
            displayTreemapChart(result.data.item_frequency);
            displayRulesTable(result.data.association_rules);
            displayRulesText(result.data.association_rules);   
            // Show all result cards
            document.getElementById('pieCard').classList.remove('hidden');
            document.getElementById('rulesCard').classList.remove('hidden');
            document.getElementById('rulesTextCard').classList.remove('hidden');
        }       
        function displayTreemapChart(itemFrequency) {
            const items = Object.keys(itemFrequency);
            const frequencies = Object.values(itemFrequency);
            const total = frequencies.reduce((a, b) => a + b, 0);

            // Siapkan data untuk treemap
            const data = items.map((item, index) => ({
                name: item,
                value: frequencies[index],
                percentage: ((frequencies[index] / total) * 100).toFixed(1)
            }));

            // Clear previous chart
            const container = document.getElementById('treemapChart');
            container.innerHTML = '';

            // Set dimensions - ukuran kotak yang responsif
            const containerWidth = container.offsetWidth || 800;
            const width = Math.max(600, containerWidth);
            const height = Math.max(400, width * 0.6); // Rasio 5:3 untuk responsif
            const margin = {top: 10, right: 10, bottom: 80, left: 10};

            // Create SVG
            const svg = d3.select("#treemapChart")
                .append("svg")
                .attr("width", width)
                .attr("height", height);

            // Create hierarchy
            const root = d3.hierarchy({children: data})
                .sum(d => d.value)
                .sort((a, b) => b.value - a.value);

            // Create treemap dengan padding responsif
            const treemap = d3.treemap()
                .size([width - margin.left - margin.right, height - margin.top - margin.bottom - 70])
                .padding(function(d) {
                    // Padding yang responsif berdasarkan ukuran kotak
                    const area = d.x1 - d.x0;
                    return Math.max(2, Math.min(8, area / 50)); // Padding antara 2-8px
                })
                .paddingInner(4) // Padding antar kotak
                .paddingOuter(6); // Padding luar

            treemap(root);

            // Color scale dengan gradient biru
            const maxValue = d3.max(frequencies);
            const minValue = d3.min(frequencies);
            const colorScale = d3.scaleSequential()
                .domain([minValue, maxValue])
                .interpolator(d3.interpolateBlues)
                .range([0.3, 0.9]);

            // Create tooltip
            const tooltip = d3.select("body").append("div")
                .attr("class", "treemap-tooltip")
                .style("position", "absolute")
                .style("background", "rgba(0,0,0,0.8)")
                .style("color", "white")
                .style("padding", "8px 12px")
                .style("border-radius", "4px")
                .style("font-size", "12px")
                .style("pointer-events", "none")
                .style("opacity", 0)
                .style("z-index", 1000);

            // Create rectangles dengan margin/padding
            const leaf = svg.selectAll("g")
                .data(root.leaves())
                .enter().append("g")
                .attr("transform", d => `translate(${d.x0 + margin.left},${d.y0 + margin.top})`);

            leaf.append("rect")
                .attr("width", d => Math.max(0, d.x1 - d.x0))
                .attr("height", d => Math.max(0, d.y1 - d.y0))
                .attr("fill", d => d3.interpolateBlues(colorScale(d.data.value)))
                .attr("stroke", "#fff")
                .attr("stroke-width", 2)
                .attr("rx", 4) // Rounded corners
                .attr("ry", 4)
                .on("mouseover", function(event, d) {
                    tooltip.transition()
                        .duration(200)
                        .style("opacity", 0.9);
                    tooltip.html(`
                        <strong>${d.data.name}</strong><br/>
                        Frekuensi: ${d.data.value}<br/>
                        Persentase: ${d.data.percentage}%
                    `)
                        .style("left", (event.pageX + 10) + "px")
                        .style("top", (event.pageY - 28) + "px");
                })
                .on("mouseout", function(d) {
                    tooltip.transition()
                        .duration(500)
                        .style("opacity", 0);
                })
                .style("cursor", "pointer");

            // Add text labels dengan margin dan padding yang responsif
            leaf.append("text")
                .attr("x", function(d) { 
                    const rectWidth = d.x1 - d.x0;
                    const padding = Math.max(6, rectWidth * 0.05); // Padding responsif 5% dari lebar
                    return padding;
                })
                .attr("y", function(d) { 
                    const rectHeight = d.y1 - d.y0;
                    const padding = Math.max(6, rectHeight * 0.1); // Padding responsif 10% dari tinggi
                    return padding + 12; // +12 untuk baseline text
                })
                .text(d => d.data.name)
                .attr("font-size", "12px") // Font size tetap
                .attr("fill", "white")
                .attr("font-weight", "bold")
                .style("text-shadow", "1px 1px 2px rgba(0,0,0,0.7)")
                .each(function(d) {
                    const textElement = d3.select(this);
                    const rectWidth = d.x1 - d.x0;
                    const padding = Math.max(6, rectWidth * 0.05) * 2; // Total padding horizontal
                    const availableWidth = rectWidth - padding;
                    let text = d.data.name;
                    
                    // Potong text jika terlalu panjang dengan elipsis
                    textElement.text(text);
                    while (this.getComputedTextLength() > availableWidth && text.length > 0) {
                        text = text.slice(0, -1);
                        textElement.text(text + '...');
                    }
                });

            // Text untuk frekuensi dan persentase
            leaf.append("text")
                .attr("x", function(d) { 
                    const rectWidth = d.x1 - d.x0;
                    const padding = Math.max(6, rectWidth * 0.05);
                    return padding;
                })
                .attr("y", function(d) { 
                    const rectHeight = d.y1 - d.y0;
                    const padding = Math.max(6, rectHeight * 0.1);
                    return padding + 28; // +28 untuk baris kedua
                })
                .text(d => `${d.data.value} (${d.data.percentage}%)`)
                .attr("font-size", "10px") // Font size tetap, lebih kecil
                .attr("fill", "white")
                .style("text-shadow", "1px 1px 2px rgba(0,0,0,0.7)")
                .each(function(d) {
                    const textElement = d3.select(this);
                    const rectWidth = d.x1 - d.x0;
                    const rectHeight = d.y1 - d.y0;
                    const padding = Math.max(6, rectWidth * 0.05) * 2;
                    const availableWidth = rectWidth - padding;
                    let text = `${d.data.value} (${d.data.percentage}%)`;
                    
                    // Jika kotak terlalu kecil secara vertikal, sembunyikan text kedua
                    if (rectHeight < 40) {
                        textElement.style("display", "none");
                        return;
                    }                  
                    // Potong text jika terlalu panjang
                    textElement.text(text);
                    while (this.getComputedTextLength() > availableWidth && text.length > 0) {
                        // Coba tampilkan hanya angka jika terlalu panjang
                        if (text.includes('(')) {
                            text = d.data.value.toString();
                            textElement.text(text);
                            if (this.getComputedTextLength() <= availableWidth) {
                                break;
                            }
                        }
                        text = text.slice(0, -1);
                        textElement.text(text + '...');
                    }
                });
            // Create legend di bawah
            const legend = svg.append("g")
                .attr("class", "legend")
                .attr("transform", `translate(${margin.left + 20}, ${height - margin.bottom + 20})`);
            // Legend title
            legend.append("text")
                .attr("x", 0)
                .attr("y", 0)
                .attr("font-size", "14px")
                .attr("font-weight", "bold")
                .attr("fill", "#333")
                .text("Skala Frekuensi:");
            // Legend horizontal gradient
            const legendWidth = Math.min(300, width - 80); // Responsif terhadap lebar container
            const legendHeight = 20;
            // Create gradient definition
            const defs = svg.select("defs").empty() ? svg.append("defs") : svg.select("defs");
            const linearGradient = defs.append("linearGradient")
                .attr("id", "legend-gradient-horizontal")
                .attr("x1", "0%")
                .attr("y1", "0%")
                .attr("x2", "100%")
                .attr("y2", "0%");
            // Add gradient stops
            const steps = 10;
            for (let i = 0; i <= steps; i++) {
                const value = minValue + (maxValue - minValue) * (i / steps);
                const color = d3.interpolateBlues(colorScale(value));
                linearGradient.append("stop")
                    .attr("offset", `${(i / steps) * 100}%`)
                    .attr("stop-color", color);
            }
            // Legend rectangle (horizontal)
            legend.append("rect")
                .attr("x", 0)
                .attr("y", 15)
                .attr("width", legendWidth)
                .attr("height", legendHeight)
                .style("fill", "url(#legend-gradient-horizontal)")
                .attr("stroke", "#ccc")
                .attr("stroke-width", 1);
            // Legend scale (horizontal)
            const legendScale = d3.scaleLinear()
                .domain([minValue, maxValue])
                .range([0, legendWidth]);
            const legendAxis = d3.axisBottom(legendScale)
                .ticks(5)
                .tickFormat(d3.format("d"));
            legend.append("g")
                .attr("transform", `translate(0, ${15 + legendHeight})`)
                .call(legendAxis)
                .selectAll("text")
                .attr("font-size", "11px")
                .attr("fill", "#666");
            // Update frequency table
            const tbody = document.querySelector('#frequencyTable tbody');
            tbody.innerHTML = '';
            items.forEach((item, index) => {
                const frequency = frequencies[index];
                const support = frequency / total;
                const percentage = (support * 100).toFixed(1);
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${item}</td>
                    <td>${frequency}</td>
                    <td>${percentage}%</td>
                `;
                tbody.appendChild(tr);
            });
            const scrollIndicator = document.getElementById('frequencyScrollIndicator');
            if (items.length > 15) {
                scrollIndicator.classList.remove('hidden');
            } else {
                scrollIndicator.classList.add('hidden');
            }
        }
        function displayRulesTable(rules) {
            const tbody = document.querySelector('#rulesTable tbody');
            tbody.innerHTML = '';
            
            // Update counter
            document.getElementById('rulesCount').textContent = rules.length + ' aturan';
            
            rules.forEach((rule, index) => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td style="font-weight: bold;">${index + 1}</td>
                    <td>${rule.antecedent.join(', ')}</td>
                    <td>${rule.consequent.join(', ')}</td>
                    <td>${rule.support.toFixed(4)}</td>
                    <td>${rule.confidence.toFixed(1)}</td>
                `;
                tbody.appendChild(tr);
            });          
            // Show scroll indicator if more than 15 rules
            const scrollIndicator = document.getElementById('rulesScrollIndicator');
            if (rules.length > 15) {
                scrollIndicator.classList.remove('hidden');
            } else {
                scrollIndicator.classList.add('hidden');
            }
        } 
        let allRules = [];
        function searchRules() {
            const searchTerm = document.getElementById('rulesSearch').value.toLowerCase().trim();
            const clearButton = document.getElementById('clearSearch');
            const searchInfo = document.getElementById('searchResultsInfo');
            const noResults = document.getElementById('noResults');
            const container = document.getElementById('rulesTextContainer');
            // Show/hide clear button
            if (searchTerm.length > 0) {
                clearButton.style.display = 'block';
            } else {
                clearButton.style.display = 'none';
            }          
            if (searchTerm.length === 0) {
                // Show all rules
                const allRuleElements = container.querySelectorAll('.rule-text');
                allRuleElements.forEach(rule => rule.classList.remove('hidden'));
                searchInfo.style.display = 'none';
                noResults.style.display = 'none';
                updateScrollIndicator();
                return;
            }           
            let visibleCount = 0;
            const allRuleElements = container.querySelectorAll('.rule-text');           
            allRuleElements.forEach((ruleElement, index) => {
                const rule = allRules[index];
                if (!rule) return;               
                // Search dalam antecedent dan consequent
                const antecedentText = rule.antecedent.join(' ').toLowerCase();
                const consequentText = rule.consequent.join(' ').toLowerCase();               
                const isMatch = antecedentText.includes(searchTerm) || 
                            consequentText.includes(searchTerm);         
                if (isMatch) {
                    ruleElement.classList.remove('hidden');
                    visibleCount++;
                } else {
                    ruleElement.classList.add('hidden');
                }
            });   
            // Update search info
            if (visibleCount > 0) {
                searchInfo.innerHTML = `📊 Ditemukan ${visibleCount} aturan yang cocok dengan "${searchTerm}"`;
                searchInfo.style.display = 'block';
                noResults.style.display = 'none';
            } else {
                searchInfo.style.display = 'none';
                noResults.style.display = 'block';
            } 
            updateScrollIndicator();
        }
        function clearRulesSearch() {
            document.getElementById('rulesSearch').value = '';
            document.getElementById('clearSearch').style.display = 'none';
            document.getElementById('searchResultsInfo').style.display = 'none';
            document.getElementById('noResults').style.display = 'none';
            
            // Show all rules
            const container = document.getElementById('rulesTextContainer');
            const allRuleElements = container.querySelectorAll('.rule-text');
            allRuleElements.forEach(rule => rule.classList.remove('hidden'));
            
            updateScrollIndicator();
        } 
        function updateScrollIndicator() {
            const container = document.getElementById('rulesTextContainer');
            const visibleRules = container.querySelectorAll('.rule-text:not(.hidden)');
            const scrollIndicator = document.getElementById('rulesTextScrollIndicator');
            
            if (visibleRules.length > 15) {
                scrollIndicator.classList.remove('hidden');
            } else {
                scrollIndicator.classList.add('hidden');
            }
        }
        function displayRulesText(rules) {
            const container = document.getElementById('rulesTextContainer');
            container.innerHTML = '';
            allRules = rules;         
            // Update counter
            document.getElementById('rulesTextCount').textContent = rules.length + ' representasi';
            if (rules.length === 0) {
                container.innerHTML = '<p class="alert alert-info">Tidak ada aturan asosiasi yang ditemukan dengan parameter yang diberikan.</p>';
                return;
            }
            rules.forEach((rule, index) => {
                const ruleDiv = document.createElement('div');
                ruleDiv.className = 'rule-text';
                ruleDiv.innerHTML = `
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                        <strong style="color:#2c3e50;">Aturan ${index+1}</strong>
                        <span style="background-color:#e3f2fd;padding:2px 8px;border-radius:12px;font-size:12px;color:#1976d2;">
                            Confidence: ${(rule.confidence * 100).toFixed(1)}%
                        </span>
                    </div>
                    <div style="line-height: 1.6;">
                        <strong style="color: #d32f2f;">Jika</strong> pelanggan membeli 
                        <em style="background-color: #fff3e0; padding: 2px 6px; border-radius: 4px; color: #f57c00;">${rule.antecedent.join(' dan ')}</em>,
                        <br>
                        <strong style="color: #388e3c;">maka</strong> pelanggan juga akan membeli 
                        <em style="background-color: #e8f5e8; padding: 2px 6px; border-radius: 4px; color: #2e7d32;">${rule.consequent.join(' dan ')}</em>
                    </div>
                     <div style="margin-top:10px;font-size:12px;color:#666;">
                        📊 Support: ${(rule.support * 100).toFixed(2)}% | 
                        📈 Confidence: ${(rule.confidence * 100).toFixed(1)}%
                    </div>
                `;
                container.appendChild(ruleDiv);
            });
            updateScrollIndicator();
            clearRulesSearch(); 
        }
        document.addEventListener('DOMContentLoaded', function() {
            const tableContainers = document.querySelectorAll('.scrollable-table-container');
            const rulesContainer = document.querySelector('.scrollable-rules-container');
            const previewTableContainer = document.querySelector('#previewCard .scrollable-table-container');
            const searchBox = document.getElementById('rulesSearch');
            if (previewTableContainer) {
                previewTableContainer.addEventListener('scroll', function() {
                    const indicator = document.getElementById('previewScrollIndicator');
                    if (this.scrollTop > 50) {
                        indicator.classList.add('hidden');
                    } else if (!indicator.classList.contains('hidden')) {
                        indicator.classList.remove('hidden');
                    }
                });
            }
            if (tableContainers.length > 0) {
                tableContainers.forEach((container, index) => {
                    container.addEventListener('scroll', function() {
                        let indicatorId;
                        if (container.querySelector('#rulesTable')) {
                            indicatorId = 'rulesScrollIndicator';
                        } else if (container.querySelector('#frequencyTable')) {
                            indicatorId = 'frequencyScrollIndicator';
                        }
                        
                        if (indicatorId) {
                            const indicator = document.getElementById(indicatorId);
                            if (this.scrollTop > 50) {
                                indicator.classList.add('hidden');
                            } else if (!indicator.classList.contains('hidden')) {
                                indicator.classList.remove('hidden');
                            }
                        }
                    });
                });
            }         
            if (rulesContainer) {
                rulesContainer.addEventListener('scroll', function() {
                    const indicator = document.getElementById('rulesTextScrollIndicator');
                    if (this.scrollTop > 50) {
                        indicator.classList.add('hidden');
                    } else if (!indicator.classList.contains('hidden')) {
                        indicator.classList.remove('hidden');
                    }
                });
            }
            if (searchBox) {
                searchBox.addEventListener('input', function() {
                    // Debounce search untuk performance
                    clearTimeout(this.searchTimeout);
                    this.searchTimeout = setTimeout(searchRules, 300);
                });
                searchBox.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        clearTimeout(this.searchTimeout);
                        searchRules();
                    }
                });
            }
        }); 
        function generateColors(count) {
            const colors = [
                '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF',
                '#FF9F40', '#FF6384', '#C9CBCF', '#4BC0C0', '#FF6384'
            ];       
            const result = [];
            for (let i = 0; i < count; i++) {
                result.push(colors[i % colors.length]);
            }
            return result;
        }
        function showLoading(show) {
            const indicator = document.getElementById('loadingIndicator');
            if (show) {
                indicator.classList.remove('hidden');
            } else {
                indicator.classList.add('hidden');
            }
        }
        async function exportToPDF() {
        if (!currentData) {
            alert('Silakan tampilkan data terlebih dahulu sebelum export');
            return;
        }   
        // Ambil data dari form (sama seperti startAnalysis)
        const categoryIds = Array.from(document.querySelectorAll('input[name="category_ids[]"]:checked')).map(cb => cb.value);
        const eventIds = Array.from(document.querySelectorAll('input[name="event_ids[]"]:checked')).map(cb => cb.value);
        const itemName = document.getElementById('item_name').value.trim();      
        // Buat requestData yang lengkap
        const requestData = {
            date_from: document.getElementById('date_from').value,
            date_to: document.getElementById('date_to').value,
            min_support: document.getElementById('min_support').value,
            min_confidence: document.getElementById('min_confidence').value,
            operator: document.getElementById('operator').value,
            category_ids: categoryIds,
            event_ids: eventIds,
            select_all_categories: document.getElementById('select_all_categories').checked,
            select_all_events: document.getElementById('select_all_events').checked
        };  
        // Tambahkan parameter item jika diperlukan
        if (itemName) {
            requestData.item_name = itemName;
            requestData.analysis_type = 'item_focused';
        }   
         try {
            showLoading(true);        
            // Gunakan fetch dengan blob response
            const response = await fetch('/fpgrowth/exportpdf', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify(requestData)
            });
            if (response.ok) {
                // Get the blob
                const blob = await response.blob(); 
                // Create download link
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `FP-Growth_Analysis_${new Date().toISOString().split('T')[0]}.pdf`;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                window.URL.revokeObjectURL(url);
                alert('PDF berhasil didownload!');
            } else {
                const errorData = await response.json();
                alert('Error: ' + (errorData.message || 'Gagal export PDF'));
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat export PDF');
        } finally {
            showLoading(false);
        }
    }
    function toggleAccordion(contentId) {
        const content = document.getElementById(contentId);
        const header = content.previousElementSibling;
        const icon = header.querySelector('.accordion-icon');
        
        if (content.classList.contains('expanded')) {
            // Collapse
            content.classList.remove('expanded');
            content.classList.add('collapsed');
            header.classList.add('collapsed');
            icon.textContent = '▶';
        } else {
            // Expand
            content.classList.remove('collapsed');
            content.classList.add('expanded');
            header.classList.remove('collapsed');
            icon.textContent = '▼';
        }
    }



    </script>
@endsection