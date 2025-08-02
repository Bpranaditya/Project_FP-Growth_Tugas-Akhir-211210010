<!-- resources/views/items/index.blade.php -->
@extends('layouts.app')
@section('title', 'Pengolahan Data Item')
@section('content')
<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Kelola Item</h1>
        <div>
            <a href="{{ url('transactions') }}" class="btn btn-outline-secondary">Kembali ke Transaksi</a>
        </div>
    </div>
    
    <div class="mb-3">
        <button class="btn btn-primary" id="btn-tambah-item">Tambah Item</button>
    </div>
    
    <table class="table table-bordered" id="items-table" style="width:100%">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama Item</th>
                <th>Jumlah Transaksi</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <!-- Data will be loaded via AJAX -->
        </tbody>
    </table>
</div>

<!-- Modal untuk Tambah/Edit Item -->
<div class="modal fade" id="itemModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="item-form">
                <div class="modal-header">
                    <h5 class="modal-title" id="itemModalLabel">Tambah/Edit Item</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="item-id">
                    <div class="form-group">
                        <label for="nama_item">Nama Item</label>
                        <input type="text" class="form-control" name="nama_item" id="nama_item" required>
                        <div class="error-text text-danger" id="error-nama_item"></div>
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
    <div class="d-flex justify-content-center align-items-center h-100">
        <div class="text-center text-white">
            <div class="spinner-border text-light" role="status">
                <span class="sr-only">Loading...</span>
            </div>
            <p class="mt-2">Sedang memproses data...</p>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container position-fixed" style="top: 20px; right: 20px; z-index: 1055;"></div>

@endsection

@section('styles')
<style>
.overlay.show {
    display: block !important;
}

.custom-toast {
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 0.25rem;
    margin-bottom: 10px;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.toast-success {
    border-left: 4px solid #28a745;
}

.toast-error {
    border-left: 4px solid #dc3545;
}

.toast-header {
    padding: 0.5rem 0.75rem;
    margin-bottom: 0;
    background-color: rgba(0, 0, 0, 0.03);
    border-bottom: 1px solid rgba(0, 0, 0, 0.05);
}

.toast-body {
    padding: 0.75rem;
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
    
    // Load data item dengan error handling yang lebih baik
    var table = $('#items-table').DataTable({
        processing: true,
        serverSide: false,
        ajax: {
            url: "{{ route('items.list') }}",
            type: "GET",
            dataSrc: "data",
            error: function(xhr, error, code) {
                console.error('DataTables Ajax Error:', error);
                console.error('Response:', xhr.responseText);
                alert('Error loading data: ' + error);
            }
        },
        columns: [
            {data: 'id'},
            {data: 'nama_item'},
            {data: 'transaction_count'},
            {
                data: null,
                render: function(data, type, row) {
                    return `
                        <button class="btn btn-warning btn-sm btn-edit-item" data-id="${row.id}">Edit</button>
                        <button class="btn btn-danger btn-sm btn-delete-item" data-id="${row.id}">Delete</button>
                    `;
                }
            }
        ],
        language: {
            processing: "Memuat data...",
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data per halaman",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            loadingRecords: "Memuat...",
            zeroRecords: "Tidak ada data yang ditemukan",
            emptyTable: "Tidak ada data di tabel",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Selanjutnya",
                previous: "Sebelumnya"
            }
        }
    });
    
    // Fungsi untuk menampilkan toast notifikasi
    function showToast(message, type) {
        const toastId = 'toast-' + Date.now();
        const toastClass = type === 'success' ? 'toast-success' : 'toast-error';
        
        const toast = `
            <div class="custom-toast ${toastClass}" id="${toastId}">
                <div class="toast-header">
                    <strong class="mr-auto">${type === 'success' ? 'Sukses' : 'Error'}</strong>
                    <button type="button" class="ml-2 mb-1 close" onclick="$('#${toastId}').remove()">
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
            $(`#${toastId}`).fadeOut(500, function() {
                $(this).remove();
            });
        }, 5000);
    }
    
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
    
    // Buka modal tambah item
    $('#btn-tambah-item').on('click', function() {
        resetFormErrors();
        $('#item-form')[0].reset();
        $('#item-id').val('');
        $('#itemModalLabel').text('Tambah Item');
        $('#itemModal').modal('show');
    });
    
    // Edit item
    $(document).on('click', '.btn-edit-item', function() {
        resetFormErrors();
        let id = $(this).data('id');
        
        // Fetch data dari tabel langsung
        let data = table.rows().data().toArray().find(item => item.id == id);
        
        if (data) {
            $('#item-id').val(data.id);
            $('#nama_item').val(data.nama_item);
            $('#itemModalLabel').text('Edit Item');
            $('#itemModal').modal('show');
        }
    });
    
    // Submit form item
    $('#item-form').on('submit', function(e) {
        e.preventDefault();
        resetFormErrors();
        let id = $('#item-id').val();
         let url = id === '' ? "{{ route('items.store') }}" : "{{ route('items.update', ':id') }}".replace(':id', id);
        let method = id === '' ? "POST" : "PUT";
        
        $.ajax({
            url: url,
            type: method,
            data: $(this).serialize(),
            beforeSend: function() {
                $('#itemModal').modal('hide');
                $('#loading-overlay').addClass('show');
            },
            success: function(response) {
                $('#loading-overlay').removeClass('show');
                showToast(response.message, 'success');
                table.ajax.reload();
            },
            error: function(xhr) {
                $('#loading-overlay').removeClass('show');
                $('#itemModal').modal('show');
                
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    displayErrors(xhr.responseJSON.errors);
                } else if (xhr.responseJSON && xhr.responseJSON.error) {
                    showToast(xhr.responseJSON.error, 'error');
                } else {
                    showToast('Terjadi kesalahan', 'error');
                }
            }
        });
    });
    
    // Hapus item
    $(document).on('click', '.btn-delete-item', function(){
        if(confirm('Apakah Anda yakin ingin menghapus item ini?')){
            let id = $(this).data('id');
            
            $.ajax({
                url: "{{ route('items.delete', ':id') }}".replace(':id', id), // Route baru
                type: "POST", // Ubah ke POST
                data: {
                    '_token': $('meta[name="csrf-token"]').attr('content')
                },
                beforeSend: function(){
                    $('#loading-overlay').addClass('show');
                },
                success: function(response){
                    $('#loading-overlay').removeClass('show');
                    showToast(response.message, 'success');
                    table.ajax.reload();
                },
                error: function(xhr){
                    $('#loading-overlay').removeClass('show');
                    console.log('Delete error:', xhr.responseText);
                    
                    if(xhr.responseJSON && xhr.responseJSON.error){
                        showToast(xhr.responseJSON.error, 'error');
                    } else {
                        showToast('Gagal menghapus item', 'error');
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
