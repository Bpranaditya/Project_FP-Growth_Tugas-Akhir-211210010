@extends('layouts.app')
@section('title', 'Pengolahan Data Kategori')
@section('content')
<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Kelola Kategori Transaksi</h1>
        <div>
            <a href="{{ url('transactions') }}" class="btn btn-outline-secondary">Kembali ke Transaksi</a>
        </div>
    </div>
    <div class="mb-3">
        <button class="btn btn-primary" id="btn-tambah-kategori">Tambah Kategori</button>
    </div>
    <table class="table table-bordered" id="categories-table" style="width:100%">
        <thead>
            <tr>
                <th>ID</th>
                <th>Jenis Pesanan</th>
                <th>Jumlah Transaksi</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <!-- Data will be loaded via AJAX -->
        </tbody>
    </table>
</div>

<!-- Modal untuk Tambah/Edit Kategori -->
<div class="modal fade" id="categoryModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="category-form">
                <div class="modal-header">
                    <h5 class="modal-title" id="categoryModalLabel">Tambah/Edit Kategori</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="category-id">
                    <div class="form-group">
                        <label for="jenis_pesanan">Jenis Pesanan</label>
                        <input type="text" class="form-control" name="jenis_pesanan" id="jenis_pesanan" required>
                        <div class="error-text text-danger" id="error-jenis_pesanan"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div class="overlay" id="loading-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999;">
    <div class="spinner-container d-flex justify-content-center align-items-center h-100">
        <div class="text-center text-white">
            <div class="spinner-border text-light" role="status">
                <span class="sr-only">Loading...</span>
            </div>
            <p class="mt-2">Sedang memproses data...</p>
        </div>
    </div>
</div>

<!-- Toast Container -->


<style>
.overlay.show {
    display: block !important;
}
</style>

@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Setup CSRF token untuk semua request AJAX
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
    
    // Load data kategori
    var table = $('#categories-table').DataTable({
        processing: true,
        serverSide: false,
        ajax: {
            url: "{{ route('categories.list') }}",
            type: "GET",
            error: function(xhr, error, code) {
                console.error('Error loading data:', xhr.responseText);
                showToast('Gagal memuat data kategori', 'error');
            }
        },
        columns: [
            {data: 'id'},
            {data: 'jenis_pesanan'},
            {data: 'transaction_count', defaultContent: 0},
            {
                data: null,
                render: function(data, type, row) {
                    return `
                        <button class="btn btn-warning btn-sm btn-edit-category" data-id="${row.id}">Edit</button>
                        <button class="btn btn-danger btn-sm btn-delete-category" data-id="${row.id}">Delete</button>
                    `;
                },
                orderable: false
            }
        ],
        language: {
            processing: "Memuat data...",
            lengthMenu: "Tampilkan _MENU_ data per halaman",
            zeroRecords: "Tidak ada data yang ditemukan",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(difilter dari _MAX_ total data)",
            search: "Cari:",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });
    
    // Fungsi untuk menampilkan toast notifikasi
    // Reset form errors
    function resetFormErrors() {
        $('.error-text').text('');
    }
    
    // Display form errors
    function displayErrors(errors) {
        resetFormErrors();
        $.each(errors, function(field, messages) {
            $('#error-' + field).text(messages[0]);
        });
    }
    
    // Buka modal tambah kategori
    $('#btn-tambah-kategori').on('click', function() {
        resetFormErrors();
        $('#category-form')[0].reset();
        $('#category-id').val('');
        $('#categoryModalLabel').text('Tambah Kategori');
        $('#categoryModal').modal('show');
    });
    
    // Edit kategori
    $(document).on('click', '.btn-edit-category', function() {
        resetFormErrors();
        let id = $(this).data('id');
        
        // Fetch data dari tabel langsung
        let data = table.rows().data().toArray().find(item => item.id == id);
        
        if (data) {
            $('#category-id').val(data.id);
            $('#jenis_pesanan').val(data.jenis_pesanan);
            $('#categoryModalLabel').text('Edit Kategori');
            $('#categoryModal').modal('show');
        }
    });
    
    // Submit form kategori
    $('#category-form').on('submit', function(e) {
        e.preventDefault();
        resetFormErrors();
        
        let id = $('#category-id').val();
        let url = id === '' ? "{{ route('categories.store') }}" : "{{ route('categories.update', ['id' => '__ID__']) }}".replace('__ID__', id);
        let method = id === '' ? "POST" : "PUT";
        
        $.ajax({
            url: url,
            type: method,
            data: $(this).serialize(),
            beforeSend: function() {
                $('#categoryModal').modal('hide');
                $('#loading-overlay').addClass('show');
            },
            success: function(response) {
                $('#loading-overlay').removeClass('show');
                showToast(response.message, 'success');
                table.ajax.reload(null, false); // reload tanpa reset paging
            },
            error: function(xhr) {
                $('#loading-overlay').removeClass('show');
                $('#categoryModal').modal('show');
                
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    displayErrors(xhr.responseJSON.errors);
                } else if (xhr.responseJSON && xhr.responseJSON.error) {
                    showToast(xhr.responseJSON.error, 'error');
                } else {
                    showToast('Terjadi kesalahan: ' + xhr.statusText, 'error');
                }
            }
        });
    });
    
    // Hapus kategori
       $(document).on('click', '.btn-delete-category', function() {
        if (confirm('Apakah Anda yakin ingin menghapus kategori ini?')) {
            let id = $(this).data('id');
            
            $.ajax({
                url: "{{ route('categories.delete', ['id' => '__ID__']) }}".replace('__ID__', id),
                type: "POST",
                data: {
                    '_token': $('meta[name="csrf-token"]').attr('content')
                },
                beforeSend: function() {
                    $('#loading-overlay').addClass('show');
                },
                success: function(response) {
                    $('#loading-overlay').removeClass('show');
                    showToast(response.message, 'success');
                    table.ajax.reload(null, false);
                },
                error: function(xhr) {
                    $('#loading-overlay').removeClass('show');
                    
                    if (xhr.responseJSON && xhr.responseJSON.error) {
                        showToast(xhr.responseJSON.error, 'error');
                    } else {
                        showToast('Gagal menghapus kategori: ' + xhr.statusText, 'error');
                    }
                }
            });
        }
    });
    // Tambahkan event handler untuk tombol close modal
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
