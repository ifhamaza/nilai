$(document).ready(function() {
    // Initialize DataTable
    var table = $('#studentsTable').DataTable({
        ajax: {
            url: 'api/get-students.php',
            data: function(d) {
                d.class_id = $('#filterClass').val();
                d.gender = $('#filterGender').val();
                d.is_active = $('#filterStatus').val();
            },
            dataSrc: 'data'
        },
        columns: [
            { data: null, render: function(data, type, row, meta) {
                return meta.row + meta.settings._iDisplayStart + 1;
            }},
            { data: 'nis' },
            { data: 'name' },
            { data: 'email' },
            { data: 'phone' },
            { data: 'class_name' },
            { data: 'gender', render: function(data) {
                return data === 'L' ? 'Laki-laki' : 'Perempuan';
            }},
            { data: 'birth_date', render: function(data) {
                return data ? new Date(data).toLocaleDateString('id-ID') : '-';
            }},
            { data: 'is_active', render: function(data) {
                return data == 1 ? 
                    '<span class="badge bg-success">Aktif</span>' : 
                    '<span class="badge bg-danger">Tidak Aktif</span>';
            }},
            { data: null, render: function(data) {
                return `
                    <button class="btn btn-sm btn-warning" onclick="editStudent('${data.nis}')" title="Edit">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteStudent('${data.nis}')" title="Hapus">
                        <i class="fas fa-trash"></i>
                    </button>
                `;
            }}
        ],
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
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json'
        }
    });

    // Fetch classes for the filter and form
    $.ajax({
        url: 'api/get-classes.php',
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                response.data.forEach(function(classItem) {
                    $('#filterClass').append(`<option value="${classItem.id}">${classItem.class_name}</option>`);
                    $('#class_id').append(`<option value="${classItem.id}">${classItem.class_name}</option>`);
                });
            }
        }
    });

    // Filter change handlers
    $('#filterClass, #filterGender, #filterStatus').change(function() {
        table.ajax.reload();
    });

    // Reset filter
    $('#resetFilter').click(function() {
        $('#filterClass').val('');
        $('#filterGender').val('');
        $('#filterStatus').val('');
        table.ajax.reload();
    });

    // Form submission
    $('#studentForm').submit(function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        $.ajax({
            url: 'api/save-student.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $('#addStudentModal').modal('hide');
                    table.ajax.reload();
                    $('#studentForm')[0].reset();
                } else {
                    alert(response.message || 'Terjadi kesalahan');
                }
            }
        });
    });
});

// Function to edit student
function editStudent(nis) {
    // Fetch student data and populate form
    $.ajax({
        url: `api/get-student.php?nis=${nis}`,
        method: 'GET',
        success: function(response) {
            if (response.success) {
                const student = response.data;
                $('#nis').val(student.nis);
                $('#name').val(student.name);
                $('#email').val(student.email);
                $('#phone').val(student.phone);
                $('#class_id').val(student.class_id);
                $('#gender').val(student.gender);
                $('#birth_date').val(student.birth_date);
                $('#address').val(student.address);
                
                $('#addStudentModalLabel').text('Edit Data Siswa');
                $('#addStudentModal').modal('show');
            }
        }
    });
}

// Function to delete student
function deleteStudent(nis) {
    $('#deleteStudentName').text(nis);
    $('#deleteStudentNIS').text(nis);
    $('#deleteModal').modal('show');

    $('#confirmDelete').off('click').on('click', function() {
        $.ajax({
            url: `api/delete-student.php?nis=${nis}`,
            method: 'DELETE',
            success: function(response) {
                $('#deleteModal').modal('hide');
                $('#studentsTable').DataTable().ajax.reload();
            }
        });
    });
}
