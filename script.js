// Fungsi untuk menghasilkan deskripsi otomatis berdasarkan nilai
function generateDeskripsi(nilai) {
    if (nilai >= 90) {
        return "Sangat Baik - Siswa menunjukkan penguasaan yang sangat baik terhadap seluruh kompetensi dasar yang dipelajari.";
    } else if (nilai >= 80) {
        return "Baik - Siswa menunjukkan penguasaan yang baik terhadap kompetensi dasar yang dipelajari.";
    } else if (nilai >= 70) {
        return "Cukup - Siswa menunjukkan penguasaan yang cukup terhadap kompetensi dasar yang dipelajari.";
    } else if (nilai >= 60) {
        return "Kurang - Siswa menunjukkan penguasaan yang kurang terhadap kompetensi dasar yang dipelajari.";
    } else {
        return "Sangat Kurang - Siswa perlu bimbingan intensif untuk memahami kompetensi dasar yang dipelajari.";
    }
}

// Event listener untuk input nilai
document.getElementById('nilai').addEventListener('input', function(e) {
    const nilai = parseInt(e.target.value) || 0;
    const deskripsi = generateDeskripsi(nilai);
    document.getElementById('deskripsi').value = deskripsi;
});

// Fungsi untuk menangani submit form
document.getElementById('nilaiForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    // Tampilkan data yang tersimpan
    const previewData = document.getElementById('previewData');
    previewData.innerHTML = `
        <h3>Data Nilai Berhasil Disimpan</h3>
        <p><strong>Nama Siswa:</strong> ${data.namaSiswa}</p>
        <p><strong>Kelas:</strong> ${data.kelas}</p>
        <p><strong>Mata Pelajaran:</strong> ${data.mataPelajaran}</p>
        <p><strong>Nilai:</strong> ${data.nilai}</p>
        <p><strong>Deskripsi:</strong> ${data.deskripsi}</p>
        <p><strong>Tahun Pelajaran:</strong> ${data.tahunPelajaran}</p>
        <p><strong>Semester:</strong> ${data.semester}</p>
        <p><strong>Wali Kelas:</strong> ${data.waliKelas}</p>
        <p><strong>Kepala Sekolah:</strong> ${data.kepalaSekolah}</p>
    `;
    
    document.getElementById('dataTersimpan').style.display = 'block';
    
    // Simpan data ke localStorage untuk keperluan cetak
    localStorage.setItem('dataNilai', JSON.stringify(data));
});

// Fungsi untuk mencetak data
function cetakData() {
    const data = JSON.parse(localStorage.getItem('dataNilai'));
    
    if (!data) {
        alert('Silakan simpan data terlebih dahulu!');
        return;
    }
    
    // Isi data ke area cetak
    document.getElementById('printNamaSiswa').textContent = data.namaSiswa;
    document.getElementById('printKelas').textContent = data.kelas;
    document.getElementById('printMataPelajaran').textContent = data.mataPelajaran;
    document.getElementById('printNilai').textContent = data.nilai;
    document.getElementById('printDeskripsi').textContent = data.deskripsi;
    document.getElementById('printTahunPelajaran').textContent = data.tahunPelajaran;
    document.getElementById('printSemester').textContent = data.semester;
    document.getElementById('printWaliKelas').textContent = data.waliKelas;
    document.getElementById('printKepalaSekolah').textContent = data.kepalaSekolah;
    document.getElementById('printTanggal').textContent = new Date().toLocaleDateString('id-ID');
    
    // Tampilkan area cetak dan cetak
    const printArea = document.getElementById('printArea');
    printArea.style.display = 'block';
    
    window.print();
    
    // Sembunyikan kembali setelah cetak
    setTimeout(() => {
        printArea.style.display = 'none';
    }, 100);
}

// Fungsi untuk reset form
function resetForm() {
    document.getElementById('nilaiForm').reset();
    document.getElementById('deskripsi').value = '';
    document.getElementById('dataTersimpan').style.display = 'none';
    localStorage.removeItem('dataNilai');
}

// Inisialisasi saat halaman dimuat
document.addEventListener('DOMContentLoaded', function() {
    // Load data dari localStorage jika ada
    const savedData = localStorage.getItem('dataNilai');
    if (savedData) {
        const data = JSON.parse(savedData);
        
        // Isi form dengan data yang tersimpan
        document.getElementById('namaSiswa').value = data.namaSiswa || '';
        document.getElementById('kelas').value = data.kelas || '';
        document.getElementById('mataPelajaran').value = data.mataPelajaran || '';
        document.getElementById('nilai').value = data.nilai || '';
        document.getElementById('deskripsi').value = data.deskripsi || '';
        document.getElementById('tahunPelajaran').value = data.tahunPelajaran || '';
        document.getElementById('kepalaSekolah').value = data.kepalaSekolah || '';
        document.getElementById('waliKelas').value = data.waliKelas || '';
        
        // Set radio button semester
        const semesterRadios = document.getElementsByName('semester');
        for (let radio of semesterRadios) {
            if (radio.value === data.semester) {
                radio.checked = true;
                break;
            }
        }
        
        // Tampilkan data tersimpan
        const previewData = document.getElementById('previewData');
        previewData.innerHTML = `
            <h3>Data Nilai Tersimpan</h3>
            <p><strong>Nama Siswa:</strong> ${data.namaSiswa}</p>
            <p><strong>Kelas:</strong> ${data.kelas}</p>
            <p><strong>Mata Pelajaran:</strong> ${data.mataPelajaran}</p>
            <p><strong>Nilai:</strong> ${data.nilai}</p>
            <p><strong>Deskripsi:</strong> ${data.deskripsi}</p>
            <p><strong>Tahun Pelajaran:</strong> ${data.tahunPelajaran}</p>
            <p><strong>Semester:</strong> ${data.semester}</p>
            <p><strong>Wali Kelas:</strong> ${data.waliKelas}</p>
            <p><strong>Kepala Sekolah:</strong> ${data.kepalaSekolah}</p>
        `;
        document.getElementById('dataTersimpan').style.display = 'block';
    }
});
