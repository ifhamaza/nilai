// subjects.js - JavaScript untuk mengelola data mata pelajaran

$(document).ready(function() {
    // Inisialisasi DataTable
    let subjectsTable = $('#subjectsTable').DataTable({
        dom: 'Bfrtip',
        buttons: [
            {
                extend: 'excel',
                text: '<i class="fas fa-file-excel"></i> Excel',
                className: 'btn btn-success btn-sm'
            },
            {
                extend: 'pdf',
                text: '<i class="fas fa-file-pdf"></i> PDF',
                className: 'btn btn-danger btn-sm'
            },
            {
                extend: 'print',
                text: '<i class="fas fa-print"></i> Print',
                className: 'btn btn-info btn-sm'
            }
        ],
        responsive: true,
        processing: true,
        serverSide: false,
        ajax: {
            url: 'api/get-subjects.php',
            type: 'GET',
            dataSrc: ''
        },
        columns: [
            { 
                data: null,
                render: function(data, type, row, meta) {
                    return meta.row + 1;
                }
            },
            { data: 'subject_code' },
            { data: 'subject_name' },
            { 
                data: 'subject_type',
                render: function(data) {
                    return data === 'umum' ? 'Umum' : 'Kejuruan';
                }
            },
            { 
                data: 'description',
                render: function(data) {
                    return data ? data.substring(0, 50) + '...' : '-';
                }
            },
            { 
                data: 'is_active',
                render: function(data) {
                    return data == 1 ? 
                        '<span class="badge bg-success">Aktif</span>' : 
                        '<span class="badge bg-secondary">Tidak Aktif</span>';
                }
            },
            {
                data: null,
                orderable: false,
                render: function(data) {
                    return `
                        <div class="btn-group" role="group">
                            <button class="btn btn-sm btn-info view-subject" data-id="${data.id}">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-warning edit-subject" data-id="${data.id}">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger delete-subject" data-id="${data.id}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    `;
                }
            }
        ],
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json'
        }
    });

    // Load subjects data
    loadSubjects();

    // Event listeners
    $('#subjectForm').on('submit', handleFormSubmit);
    $(document).on('click', '.view-subject', viewSubject);
    $(document).on('click', '.edit-subject', editSubject);
    $(document).on('click', '.delete-subject', deleteSubject);
    $('#confirmDelete').on('click', confirmDelete);
    $('#resetFilter').on('click', resetFilters);

    // Filter functionality
    $('#filterType, #filterStatus').on('change', function() {
        subjectsTable.ajax.reload();
    });

    // Functions
    function loadSubjects() {
        showLoading(true);
        
        $.ajax({
            url: 'api/get-subjects.php',
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                subjectsTable.clear().rows.add(response).draw();
                showLoading(false);
            },
            error: function(xhr, status, error) {
                console.error('Error loading subjects:', error);
                showLoading(false);
                showAlert('Gagal memuat data mata pelajaran', 'error');
            }
        });
    }

    function handleFormSubmit(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const url = formData.get('id') ? 'api/update-subject.php' : 'api/save-subject.php';
        
        showLoading(true);
        
        $.ajax({
            url: url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                showLoading(false);
                if(response.success) {
                    $('#addSubjectModal').modal('hide');
                    loadSubjects();
                    showAlert(response.message, 'success');
                    $('#subjectForm')[0].reset();
                } else {
                    showAlert(response.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showLoading(false);
                showAlert('Terjadi kesalahan saat menyimpan data', 'error');
            }
        });
    }

    function viewSubject() {
        const subjectId = $(this).data('id');
        
        $.ajax({
            url: `api/get-subject.php?id=${subjectId}`,
            type: 'GET',
            dataType: 'json',
            success: function(subject) {
                $('#detailSubjectCode').text(subject.subject_code);
                $('#detailSubjectName').text(subject.subject_name);
                $('#detailSubjectType').text(subject.subject_type === 'umum' ? 'Umum' : 'Kejuruan');
                $('#detailSubjectDescription').text(subject.description || '-');
                $('#detailSubjectStatus').html(subject.is_active == 1 ? 
                    '<span class="badge bg-success">Aktif</span>' : 
                    '<span class="badge bg-secondary">Tidak Aktif</span>');
                
                $('#subjectDetailsModal').modal('show');
            },
            error: function() {
                showAlert('Gagal memuat detail mata pelajaran', 'error');
            }
        });
    }

    function editSubject() {
        const subjectId = $(this).data('id');
        
        $.ajax({
            url: `api/get-subject.php?id=${subjectId}`,
            type: 'GET',
            dataType: 'json',
            success: function(subject) {
                $('#subjectForm').find('input[name="id"]').remove();
                $('#subjectForm').append(`<input type="hidden" name="id" value="${subject.id}">`);
                
                $('#subject_code').val(subject.subject_code);
                $('#subject_name').val(subject.subject_name);
                $('#subject_type').val(subject.subject_type);
                $('#description').val(subject.description);
                $('#is_active').val(subject.is_active);
                
                $('#addSubjectModalLabel').text('Edit Mata Pelajaran');
                $('#addSubjectModal').modal('show');
            },
            error: function() {
                showAlert('Gagal memuat data mata pelajaran', 'error');
            }
        });
    }

    function deleteSubject() {
        const subjectId = $(this).data('id');
        const row = $(this).closest('tr');
        const subjectCode = row.find('td:eq(1)').text();
        const subjectName = row.find('td:eq(2)').text();
        
        $('#deleteSubjectCode').text(subjectCode);
        $('#deleteSubjectName').text(subjectName);
        
        $('#deleteModal').data('subject-id', subjectId).modal('show');
    }

    function confirmDelete() {
        const subjectId = $('#deleteModal').data('subject-id');
        
        showLoading(true);
        
        $.ajax({
            url: 'api/delete-subject.php',
            type: 'POST',
            data: { id: subjectId },
            success: function(response) {
                showLoading(false);
                $('#deleteModal').modal('hide');
                
                if(response.success) {
                    loadSubjects();
                    showAlert(response.message, 'success');
                } else {
                    showAlert(response.message, 'error');
                }
            },
            error: function() {
                showLoading(false);
                showAlert('Gagal menghapus mata pelajaran', 'error');
            }
        });
    }

    function resetFilters() {
        $('#filterType').val('');
        $('#filterStatus').val('');
        subjectsTable.ajax.reload();
    }

    function showLoading(show) {
        $('#loading-overlay').toggle(show);
    }

    function showAlert(message, type) {
        const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        const alertHtml = `
            <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        
        $('.main-content').prepend(alertHtml);
        
        setTimeout(() => {
            $('.alert').fadeOut('slow', function() {
                $(this).remove();
            });
        }, 3000);
    }

    // Modal reset on close
    $('#addSubjectModal').on('hidden.bs.modal', function() {
        $('#subjectForm')[0].reset();
        $('#subjectForm').find('input[name="id"]').remove();
        $('#addSubjectModalLabel').text('Tambah Mata Pelajaran Baru');
    });
});
