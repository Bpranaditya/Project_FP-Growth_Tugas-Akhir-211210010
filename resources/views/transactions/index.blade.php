@extends('layouts.app')

@section('title', 'Pengolahan Data Transaksi')

@section('styles')
<style>
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .overlay.show {
            display: flex;
        }
        
        .spinner-container {
            text-align: center;
            color: white;
        }
        
        .error-text {
            color: #dc3545;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        
        /* Untuk toast notifikasi */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1050;
        }
        
        .custom-toast {
            min-width: 250px;
            background-color: #fff;
            box-shadow: 0 0.25rem 0.75rem rgba(0, 0, 0, 0.1);
            border-radius: 0.25rem;
            border-left: 4px solid;
            margin-bottom: 10px;
        }
        
        .toast-success {
            border-left-color: #28a745;
        }
        
        .toast-error {
            border-left-color: #dc3545;
        }
</style>
@endsection
@section('content')
    <div class="container-fluid mt-3">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Pengolahan Data Transaksi</h1>
            <div>
                <a href="{{ url('categories') }}" class="btn btn-outline-secondary mr-2">Kelola Kategori</a>
                <a href="{{ url('items') }}" class="btn btn-outline-secondary">Kelola Item</a>
                <a href="{{ url('events') }}" class="btn btn-outline-secondary">Kelola Acara</a>
            </div>
        </div>
        <div class="mb-3">
            <button class="btn btn-primary" id="btn-tambah">Tambah Data</button>
            <button class="btn btn-success" id="btn-upload">Unggah Data</button>
            <button class="btn btn-info" id="btn-info-upload" data-toggle="modal" data-target="#infoModal">Info Upload</button>
        </div>
        <table class="table table-bordered" id="transactions-table" style="width:100%">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tanggal <span class="sort-icon"></span></th>
                    <th>Jenis Pesanan</th>
                    <th>Jenis Acara</th>
                    <th style="width:500px;">Detail pesanan</th>
                    <th>Jumlah Pesanan <span class="sort-icon"></span></th>
                    <th>Jumlah Item <span class="sort-icon"></span></th>
                    <th>Harga Satuan <span class="sort-icon"></span></th>
                    <th>Harga Total <span class="sort-icon"></span></th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transactions as $trans)
                <tr data-id="{{ $trans->id }}">
                    <td>{{$trans->id}}</td>
                    <td data-sort="{{\Carbon\Carbon::parse($trans->tanggal)->format('Y-m-d')}}">
                        {{\Carbon\Carbon::parse($trans->tanggal)->locale('id')->translatedFormat('d F Y')}}
                    </td>
                    <td>{{ $trans->category->jenis_pesanan }}</td>
                    <td>{{ $trans->event->jenis_acara ?? '-' }}</td>
                    <td>
                        @if($trans->transactionItems->count() > 0)
                            <div class="d-flex flex-wrap">
                                @foreach($trans->transactionItems as $transItem)
                                    <div class="mr-3 mb-1">
                                        {{ $transItem->item->nama_item }} (x{{ $transItem->jumlah_item }})
                                    </div>
                                @endforeach
                            </div>
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $trans->jumlah_pesanan }}</td>
                    <td>{{ $trans->transactionItems->sum('jumlah_item') }}</td>
                    <td data-sort="{{ $trans->harga_satuan }}">Rp {{ number_format($trans->harga_satuan, 0, ',', '.') }}</td>
                    <td data-sort="{{ $trans->harga_total }}">Rp <p></p> {{ number_format($trans->harga_total, 0, ',', '.') }}</td>
                    <td>
                        <button class="btn btn-warning btn-sm btn-edit">Ubah</button>
                        <button class="btn btn-danger btn-sm btn-delete">Hapus</button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    
    <!-- Modal untuk Input/Edit Data -->
    <div class="modal fade" id="dataModal" tabindex="-1" role="dialog" aria-labelledby="dataModalLabel">
      <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
          <form id="data-form">
            <div class="modal-header">
              <h5 class="modal-title" id="dataModalLabel">Tambah/Edit Data Transaksi</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <!-- Form input -->
              <input type="hidden" name="id" id="trans-id">
              <div class="form-group">
                  <label for="tanggal">Tanggal</label>
                  <input type="date" class="form-control" name="tanggal" id="tanggal" required>
                  <div class="error-text" id="error-tanggal"></div>
              </div>
              <div class="form-group">
                  <label for="categories_id">Jenis Pesanan</label>
                  <select class="form-control" name="categories_id" id="categories_id" required>
                      <option value="">-- Pilih Kategori --</option>
                      @foreach($categories as $category)
                          <option value="{{ $category->id }}">{{ $category->jenis_pesanan }}</option>
                      @endforeach
                  </select>
                  <div class="error-text" id="error-categories_id"></div>
              </div>
              <div class="form-group">
                  <label for="events_id">Jenis Acara</label> <!-- Penambahan field jenis acara -->
                  <select class="form-control" name="events_id" id="events_id" required>
                      <option value="">-- Pilih Jenis Acara --</option>
                      @foreach($events as $event)
                          <option value="{{ $event->id }}">{{ $event->jenis_acara }}</option>
                      @endforeach
                  </select>
                  <div class="error-text" id="error-events_id"></div>
              </div>
              <div class="form-group">
                <label for="jumlah_pesanan">Jumlah Pesanan</label>
                <input type="number" class="form-control" name="jumlah_pesanan" id="jumlah_pesanan" min="1" value="1" required>
                <div class="error-text" id="error-jumlah_pesanan"></div>
              </div> 
              <div class="form-group">
                  <label for="harga_satuan">Harga Satuan</label>
                  <input type="text" class="form-control currency-input" name="harga_satuan" id="harga_satuan" required>
                  <div class="error-text" id="error-harga_satuan"></div>
              </div>
              <div class="form-group">
                  <label for="harga_total">Harga Total</label>
                  <input type="text" class="form-control" name="harga_total" id="harga_total" required>
                  <div class="error-text" id="error-harga_total"></div>
              </div>
              
              <h5 class="mt-4">Item Pesanan</h5>
              <div id="items-container">
                  <!-- Item rows will be added here dynamically -->
              </div>
              <button type="button" class="btn btn-sm btn-primary btn-add-item">+ Tambah Item</button>
              <div class="error-text" id="error-items"></div>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-primary">Simpan Data</button>
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            </div>
          </form>
        </div>
      </div>
    </div>
    
    <!-- Modal untuk Upload Data -->
    <div class="modal fade" id="uploadModal" tabindex="-1" role="dialog" aria-labelledby="uploadModalLabel">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <form id="upload-form" enctype="multipart/form-data">
            <div class="modal-header">
              <h5 class="modal-title" id="uploadModalLabel">Upload Data Transaksi</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <div class="form-group">
                  <label for="data_file">Pilih File Excel</label>
                  <input type="file" class="form-control-file" name="data_file" id="data_file" required accept=".csv,.xls,.xlsx,.txt">
                  <small class="form-text text-muted">Format yang didukung: XLS, XLSX, TXT</small>
                  <div class="error-text" id="error-data_file"></div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-success">Unggah</button>
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            </div>
          </form>
        </div>
      </div>
    </div>
    
    <!-- Modal Info Upload -->
    <div class="modal fade" id="infoModal" tabindex="-1" role="dialog" aria-labelledby="infoModalLabel">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="infoModalLabel">Format File Excel/CSV</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <p>Untuk berhasil mengupload data, pastikan file Excel Anda memiliki kolom-kolom berikut:</p>
            <ul>
              <li><strong>Tanggal</strong> - Format: DD/MM/YYYY, YYYY-MM-DD, atau MM/DD/YYYY</li>
              <li><strong>Jenis Pesanan</strong> - Nama/jenis item yang dipesan</li>
              <li><strong>Jenis Acara</strong> - Nama acara terkait transaksi (contoh: Pernikahan, Meeting, Ulang Tahun)</li>
              <li><strong>Detail Pesanan</strong> - Informasi terkait nama menu yang dipesan</li>
              <li><strong>Jumlah</strong> - Angka bulat</li>
              <li><strong>Harga Satuan</strong> - Harga per unit</li>
              <li><strong>Harga Total</strong> - Total harga pesanan</li>
            </ul>
            <p>Nama kolom bisa menggunakan huruf kapital atau huruf kecil.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
          </div>
        </div>
      </div>
    </div>
    <template id="item-row-template">
        <div class="item-row mb-3">
            <div class="form-row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Item</label>
                        <select class="form-control item-select" name="items[IDX][item_id]" required>
                            <option value="">-- Pilih Item --</option>
                            @foreach($items as $item)
                                <option value="{{$item->id}}">{{$item->nama_item}}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Jumlah</label>
                        <input type="number" class="form-control jumlah-item" name="items[IDX][jumlah]" min="1" value="1" required>
                    </div>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-sm btn-danger btn-remove-item mb-3">Hapus</button>
                </div>
            </div>
        </div>
    </template>
    
    <!-- Loading Overlay -->
    <div class="overlay" id="loading-overlay">
        <div class="spinner-container">
            <div class="spinner-border text-light" role="status">
                <span class="sr-only">Loading...</span>
            </div>
            <p class="mt-2">Sedang memproses data...</p>
        </div>
    </div>
    
    <!-- Toast Container -->
    <div class="toast-container"></div>
@endsection
@section('scripts')
    <script>
    $(document).ready(function() {
        // Debug log untuk memeriksa jika script dimuat
        console.log("JavaScript loaded");
        
        // Setup CSRF token untuk semua request AJAX
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        
        // Inisialisasi DataTables dengan konfigurasi lebih baik
        var table = $('#transactions-table').DataTable({
            scrollX: true,
            scrollY: '500px',
            ordering: true,
            responsive: true,
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ entri per halaman",
                zeroRecords: "Tidak ada data yang ditemukan",
                info: "Menampilkan halaman _PAGE_ dari _PAGES_",
                infoEmpty: "Tidak ada data yang tersedia",
                infoFiltered: "(difilter dari _MAX_ total entri)",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Selanjutnya",
                    previous: "Sebelumnya"
                }
            },
           columnDefs:[
                {targets:[0,2,3,4],orderable:false}, // Kolom Jenis Pesanan, Jenis Acara, Detail pesanan
                {
                    targets:[6,7], // Kolom Harga Satuan dan Harga Total (index 6 dan 7)
                    render:function(data,type,row){
                        if(type==='sort'||type==='type'){
                            // Untuk sorting, gunakan nilai yang disimpan di data-sort attribute
                            var $cell = $(row).find('td').eq(6); // Ambil cell harga satuan
                            return $cell.data('sort') || data;
                        }
                        return data;
                    }
                }
            ]
        });
        
        // Counter untuk ID unik item dalam form
        let itemCounter = 0;
        
        // Fungsi untuk menambahkan row item baru
        function addItemRow(itemId = '', jumlah = 1) {
            let template = $('#item-row-template').html();
            template = template.replace(/IDX/g, itemCounter);
            
            let row = $(template);
            $('#items-container').append(row);
            
            // Set nilai jika disediakan
            if (itemId) {
                row.find('.item-select').val(itemId);
            }
            row.find('.jumlah-item').val(jumlah);
            
            // Event listener untuk tombol hapus
            row.find('.btn-remove-item').off('click').on('click', function(){
                $(this).closest('.item-row').remove();
                updateHargaTotal();
            });
            
            // Event listener untuk perubahan jumlah
            row.find('.jumlah-item').off('input').on('input', function(){
                updateHargaTotal();
            });
            
            // Event listener untuk perubahan item select
            row.find('.item-select').off('change').on('change', function(){
                updateHargaTotal();
            });
            
            itemCounter++;
        }
        
        // Event listener untuk tombol "Tambah Item"
        $('.btn-add-item').on('click', function() {
            addItemRow();
        });
        function formatRupiah(angka) {
            // Pastikan input adalah angka
            angka = parseFloat(angka);
            if (isNaN(angka)) return '0';
            return angka.toLocaleString('id-ID', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).replace(/\./g, '.'); 
        }
    
        // Fungsi untuk parse angka dari format Rupiah
        function parseRupiah(rupiahString) {
            if (!rupiahString) return 0;
            // Hapus semua karakter non-digit kecuali koma dan titik
            var normalized = rupiahString.replace(/[^\d.,]/g, '');
            // Ganti titik dengan kosong (pemisah ribuan) dan koma dengan titik (pemisah desimal)
            normalized = normalized.replace(/\./g, '').replace(/,/g, '.'); 
            return parseFloat(normalized) || 0;
        }
        
        // Input mask untuk input currency
        $(document).on('input', '.currency-input', function() {
            var value = $(this).val().replace(/[^\d]/g, '');
            if (value === '') {
                $(this).val('');
                return;
            }
            
            var formattedValue = formatRupiah(value);
            $(this).val(formattedValue);
            
            updateHargaTotal();
        });
        // Event listener untuk perubahan pada jumlah pesanan
        $('#jumlah_pesanan').on('input', function() {
            updateHargaTotal();
        });        
        // Fungsi untuk menghitung dan memperbarui harga total
        function updateHargaTotal() {
            let hargaSatuan = parseRupiah($('#harga_satuan').val()) || 0;
            let jumlahPesanan = parseInt($('#jumlah_pesanan').val()) || 0;
            
            let total = hargaSatuan * jumlahPesanan;
            $('#harga_total').val(formatRupiah(total));
        }
    
        // Fungsi untuk menampilkan toast notifikasi
        function showToast(message, type) {
            const toastId = 'toast-' + Date.now();
            const toastClass = type === 'success' ? 'toast-success' : 'toast-error';
            
            const toast = `
                <div class="custom-toast ${toastClass}" id="${toastId}">
                    <div class="toast-header">
                        <strong class="mr-auto">${type === 'success' ? 'Sukses' : 'Error'}</strong>
                        <button type="button" class="ml-2 mb-1 close" data-dismiss="toast" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="toast-body">
                        ${message}
                    </div>
                </div>
            `;
            
            $('.toast-container').append(toast);
            // Hilangkan toast setelah 5 detik
            setTimeout(function() {
                $(`#${toastId}`).fadeOut(100, function() {
                    $(this).remove();
                });
            }, 5000);   
            // Tambahkan event listener untuk tombol close
            $(`#${toastId} .close`).on('click', function() {
                $(`#${toastId}`).fadeOut(500, function() {
                    $(this).remove();
                });
            });
        }  
        // Reset form errors
        function resetFormErrors() {
            $('.error-text').text('');
        }
        
        // Display form errors
        function displayErrors(errors) {
            resetFormErrors();
            $.each(errors, function(field, messages) {
                // Handle nested errors (for items array)
                if (field.includes('.')) {
                    let parts = field.split('.');
                    $('#error-' + parts[0]).text('Ada error pada salah satu item');
                } else {
                    $('#error-' + field).text(messages[0]);
                }
            });
        }
    
        // Buka modal tambah data
        $('#btn-tambah').on('click', function(){
            resetFormErrors();
            $('#data-form')[0].reset();
            $('#trans-id').val('');
            $('#items-container').empty(); // Hapus semua item rows
            addItemRow(); // Tambahkan satu item row kosong
            $('#dataModalLabel').text('Tambah Data Transaksi');
            $('#dataModal').modal('show');
        });
    
        // Buka modal upload data
        $('#btn-upload').on('click', function(){
            resetFormErrors();
            $('#upload-form')[0].reset();
            $('#uploadModal').modal('show');
        });
    
        // Submit form tambah/edit data
        $('#data-form').on('submit', function(e){
            e.preventDefault();
            resetFormErrors();
            
            // Validasi: minimal 1 item
            if ($('.item-row').length === 0) {
                $('#error-items').text('Minimal tambahkan 1 item');
                return false;
            }
            if (!$('#events_id').val()) {
                $('#error-events_id').text('Jenis Acara wajib dipilih');
                return false;
            }
            
            // Parse nilai dari input currency
            let hargaSatuan = parseRupiah($('#harga_satuan').val());
            let hargaTotal = parseRupiah($('#harga_total').val());
            
            let id = $('#trans-id').val();
            let url = id === '' ? "{{ route('transactions.store') }}" : "{{ url('/transactions') }}/" + id;
            let method = id === '' ? "POST" : "POST"; // Always use POST for form submission
            
            // Serialize form data untuk item
            let items = [];
            $('.item-row').each(function(index) {
                let itemId = $(this).find('.item-select').val();
                let jumlah = $(this).find('.jumlah-item').val();
                
                if (itemId && jumlah) {
                    items.push({
                        item_id: itemId,
                        jumlah: jumlah
                    });
                }
            });
            
            // Create form data object
            let formData = new FormData();
            formData.append('tanggal', $('#tanggal').val());
            formData.append('categories_id', $('#categories_id').val());
            formData.append('events_id', $('#events_id').val());
            formData.append('jumlah_pesanan', $('#jumlah_pesanan').val());
            formData.append('harga_satuan', hargaSatuan);
            formData.append('harga_total', hargaTotal);
            
            // For PUT requests, add _method field
            if (id !== '') {
                formData.append('_method', 'PUT'); // Add method spoofing for Laravel
            }
            
            items.forEach(function(item, index) {
                formData.append(`items[${index}][item_id]`, item.item_id);
                formData.append(`items[${index}][jumlah]`, item.jumlah);
            });
            console.log("Starting AJAX request for form data", formData);

           $.ajax({
                url: url,
                type: "POST", // Always POST, Laravel will handle method spoofing
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                timeout: 60000, // 1 menit timeout
                beforeSend: function() {
                    $('#dataModal').modal('hide');
                    $('#loading-overlay').addClass('show');
                },
                success: function(response){
                    console.log("AJAX success:", response);
                    $('#loading-overlay').removeClass('show');
                    showToast(response.message, 'success');
                    location.reload();
                },
                error: function(xhr, status, error){
                    console.error("AJAX error:", xhr, status, error);
                    $('#loading-overlay').removeClass('show');
                    $('#dataModal').modal('show');
                    
                    if (status === 'timeout') {
                        showToast('Waktu proses terlalu lama. Silakan coba lagi.', 'error');
                    } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                        displayErrors(xhr.responseJSON.errors);
                    } else if (xhr.responseJSON && xhr.responseJSON.error) {
                        showToast(xhr.responseJSON.error, 'error');
                    } else {
                        showToast('Terjadi kesalahan tidak diketahui', 'error');
                    }
                }
            });
        });
        
        // Tombol edit pada baris tabel
       $(document).on('click', '.btn-edit', function(){
            resetFormErrors();
            let id = $(this).closest('tr').data('id');
            
            // Reset item counter sebelum edit
            itemCounter = 0;
            
            // Loading modal and overlay
            $('#loading-overlay').addClass('show');
            
            // Fetch transaction data from server
            $.ajax({
                url: "{{url('/transactions')}}" + "/" + id + "/edit",
                type: "GET",
                success: function(transaction){
                    $('#loading-overlay').removeClass('show');
                    
                    // Set form fields
                    $('#trans-id').val(transaction.id);
                    
                    // Format tanggal dari yyyy-mm-dd ke input date
                    let tanggal = transaction.tanggal.split(' ')[0]; // Remove time part if exists
                    $('#tanggal').val(tanggal);
                    
                    $('#categories_id').val(transaction.categories_id);
                    $('#events_id').val(transaction.events_id);
                    $('#jumlah_pesanan').val(transaction.jumlah_pesanan);
                    $('#harga_satuan').val(formatRupiah(transaction.harga_satuan));
                    $('#harga_total').val(formatRupiah(transaction.harga_total));
                    
                    // Clear items container terlebih dahulu
                    $('#items-container').empty();
                    
                    // Reset item counter
                    itemCounter = 0;
                    
                    // Populate items jika ada
                    if(transaction.transaction_items && transaction.transaction_items.length > 0){
                        transaction.transaction_items.forEach(function(transItem){
                            addItemRow(transItem.item_id, transItem.jumlah_item);
                        });
                    } else {
                        // Jika tidak ada items, tambahkan satu row kosong
                        addItemRow();
                    }
                    
                    $('#dataModalLabel').text('Edit Data Transaksi');
                    $('#dataModal').modal('show');
                },
                error: function(xhr, status, error){
                    $('#loading-overlay').removeClass('show');
                    console.error('Error loading transaction:', xhr.responseText);
                    showToast('Gagal memuat data transaksi', 'error');
                }
            });
        });
        // Tombol hapus pada baris tabel
        $(document).on('click', '.btn-delete', function(){
            if(confirm('Apakah Anda yakin ingin menghapus data ini?')){
                let tr = $(this).closest('tr');
                let id = tr.data('id');

                console.log("Starting AJAX request for delete");

                $.ajax({
                    url: "{{ url('/transactions') }}/" + id + "/delete", // Ubah URL
                    type: "POST", // Ubah dari DELETE ke POST
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content') // Tambahkan CSRF token
                    },
                    timeout: 30000, // 30 detik timeout
                    beforeSend: function(){
                        $('#loading-overlay').addClass('show');
                    },
                    success: function(response){
                        console.log("AJAX success:", response);
                        $('#loading-overlay').removeClass('show');
                        showToast(response.message, 'success');
                        table.row(tr).remove().draw();
                    },
                    error: function(xhr, status, error){
                        console.error("AJAX error:", xhr, status, error);
                        $('#loading-overlay').removeClass('show');
                        
                        if(status === 'timeout'){
                            showToast('Waktu proses terlalu lama. Silakan coba lagi.', 'error');
                        } else if(xhr.responseJSON && xhr.responseJSON.error){
                            showToast(xhr.responseJSON.error, 'error');
                        } else {
                            showToast('Gagal menghapus data.', 'error');
                        }
                    }
                });
            }
        });
    
        // Submit form upload data
        $('#upload-form').on('submit', function(e){
            e.preventDefault();
            resetFormErrors();
            let formData = new FormData(this);
            
            console.log("Starting AJAX request for file upload");
    
            $.ajax({
                url: "{{ route('transactions.import') }}",
                type: "POST",
                data: formData,
                processData: false,
                contentType: false,
                timeout: 120000, // 2 menit timeout
                beforeSend: function() {
                    $('#uploadModal').modal('hide');
                    $('#loading-overlay').addClass('show');
                },
                success: function(response){
                    console.log("AJAX success:", response);
                    $('#loading-overlay').removeClass('show');
                    showToast(response.message, 'success');
                    location.reload();
                },
                error: function(xhr, status, error){
                    console.error("AJAX error:", xhr, status, error);
                    $('#loading-overlay').removeClass('show');
                    $('#uploadModal').modal('show');
                    
                    if (status === 'timeout') {
                        showToast('Waktu proses terlalu lama. Coba lagi dengan file yang lebih kecil.', 'error');
                    } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                        displayErrors(xhr.responseJSON.errors);
                    } else if (xhr.responseJSON && xhr.responseJSON.error) {
                        showToast(xhr.responseJSON.error, 'error');
                    } else {
                         showToast('Terjadi kesalahan saat upload', 'error');
                    }
                }
            });
        });

       $(document).on('click', '[data-dismiss="modal"]', function(e) {
            e.preventDefault();
            var targetModal = $(this).closest('.modal');
            targetModal.modal('hide');
        });
        // Tambahkan event handler untuk close button (×)
        $(document).on('click', '.modal .close', function(e) {
            e.preventDefault();
            $(this).closest('.modal').modal('hide');
        }); 
    });
    </script>
@endsection