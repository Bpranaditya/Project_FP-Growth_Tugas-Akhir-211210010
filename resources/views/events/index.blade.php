@extends('layouts.app')
@section('title', 'Pengolahan Data Acara')
@section('content')
<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Kelola Acara</h1>
         <div>
            <a href="{{ url('transactions') }}" class="btn btn-outline-secondary">Kembali ke Transaksi</a>
        </div>
    </div>
    
    <div class="mb-3">
        <button class="btn btn-primary" id="btn-tambah-event">Tambah Acara</button>
    </div>
    
    <table class="table table-bordered" id="events-table" style="width:100%">
        <thead>
            <tr>
                <th>ID</th>
                <th>Jenis Acara</th>
                <th>Jumlah Transaksi</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <!-- Data will be loaded via AJAX -->
        </tbody>
    </table>
</div>

<!-- Modal untuk Tambah/Edit Event -->
<div class="modal fade" id="eventModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="event-form">
                <div class="modal-header">
                    <h5 class="modal-title" id="eventModalLabel">Tambah/Edit Event</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="event-id">
                    <div class="form-group">
                        <label for="jenis_acara">Jenis Acara</label>
                        <input type="text" class="form-control" name="jenis_acara" id="jenis_acara" required>
                        <div class="error-text text-danger" id="error-jenis_acara"></div>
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
<div class="toast-container" style="position: fixed; top: 20px; right: 20px; z-index: 10000;"></div>

<style>
.custom-toast {
    background: white;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    margin-bottom: 10px;
    border-left: 4px solid;
}
.toast-success {
    border-left-color: #28a745;
}
.toast-error {
    border-left-color: #dc3545;
}
.toast-header {
    background: #f8f9fa;
    padding: 8px 15px;
    border-bottom: 1px solid #dee2e6;
    display: flex;
    justify-content: between;
    align-items: center;
}

.toast-body {
    padding: 10px 15px;
}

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
    
    // Load data events
    var table = $('#events-table').DataTable({
        processing: true,
        serverSide: false,
        ajax: {
            url: "{{ route('events.list') }}",
            type: "GET",
            error: function(xhr, error, code) {
                console.error('Error loading data:', xhr.responseText);
                showToast('Gagal memuat data events', 'error');
            }
        },
        columns: [
            {data: 'id'},
            {data: 'jenis_acara'},
            {data: 'transaction_count', defaultContent: 0},
            {
                data: null,
                render: function(data, type, row) {
                    return `
                        <button class="btn btn-warning btn-sm btn-edit-event" data-id="${row.id}">Edit</button>
                        <button class="btn btn-danger btn-sm btn-delete-event" data-id="${row.id}">Delete</button>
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
    
    // Buka modal tambah event
    $('#btn-tambah-event').on('click', function() {
        resetFormErrors();
        $('#event-form')[0].reset();
        $('#event-id').val('');
        $('#eventModalLabel').text('Tambah Event');
        $('#eventModal').modal('show');
    });
    
    // Edit event
    $(document).on('click', '.btn-edit-event', function() {
        resetFormErrors();
        let id = $(this).data('id');
        
        // Fetch data dari tabel langsung
        let data = table.rows().data().toArray().find(item => item.id == id);
        
        if (data) {
            $('#event-id').val(data.id);
            $('#jenis_acara').val(data.jenis_acara);
            $('#eventModalLabel').text('Edit Event');
            $('#eventModal').modal('show');
        }
    });
    
    // Submit form event
    $('#event-form').on('submit', function(e) {
        e.preventDefault();
        resetFormErrors();
        
        let id = $('#event-id').val();
        let url = id === '' ? "{{ route('events.store') }}" : "{{ route('events.update', ['id' => '__ID__']) }}".replace('__ID__', id);
        let method = id === '' ? "POST" : "PUT";
        
        $.ajax({
            url: url,
            type: method,
            data: $(this).serialize(),
            beforeSend: function() {
                $('#eventModal').modal('hide');
                $('#loading-overlay').addClass('show');
            },
            success: function(response) {
                $('#loading-overlay').removeClass('show');
                showToast(response.message, 'success');
                table.ajax.reload(null, false); // reload tanpa reset paging
            },
            error: function(xhr) {
                $('#loading-overlay').removeClass('show');
                $('#eventModal').modal('show');
                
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
    
    // Hapus event
    $(document).on('click', '.btn-delete-event', function() {
        if (confirm('Apakah Anda yakin ingin menghapus jenis acara ini?')) {
            let id = $(this).data('id');
            
            $.ajax({
                url: "{{ route('events.delete', ['id' => '__ID__']) }}".replace('__ID__', id),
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
                        showToast('Gagal menghapus event: ' + xhr.statusText, 'error');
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