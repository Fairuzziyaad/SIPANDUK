<?php
/**
 * SIPANDUK - Landing Page
 * Halaman utama aplikasi SIPANDUK
 */
session_start();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIPANDUK - Sistem Informasi Pelayanan Administrasi Kependudukan</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        
        .fade-in-up {
            animation: fadeInUp 0.8s ease-out;
        }
        
        .float-animation {
            animation: float 3s ease-in-out infinite;
        }
        
        .hero-gradient {
            background: linear-gradient(135deg, #153B68 0%, #1F8942 100%);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 to-green-50">
    
    <!-- Navbar -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="container mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="p-2">
                        <img src="assets/disdukcapil_dki.png" alt="Logo Disdukcapil DKI" class="w-12 h-12">
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-[#153B68]">SIPANDUK</h1>
                        <p class="text-xs text-gray-600">Pelayanan Digital Kependudukan</p>
                    </div>
                </div>
                
                <div class="hidden md:flex space-x-6 items-center">
                    <a href="#beranda" class="text-gray-700 hover:text-[#1F8942] font-medium transition duration-300">Beranda</a>
                    <a href="#layanan" class="text-gray-700 hover:text-[#1F8942] font-medium transition duration-300">Layanan</a>
                    <a href="#tentang" class="text-gray-700 hover:text-[#1F8942] font-medium transition duration-300">Tentang</a>
                    <a href="#kontak" class="text-gray-700 hover:text-[#1F8942] font-medium transition duration-300">Kontak</a>
                    <a href="login.php" class="bg-[#1F8942] hover:bg-green-700 text-white font-bold py-2 px-6 rounded-lg transition duration-300">
                        Login
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="beranda" class="hero-gradient text-white py-20 md:py-32">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-12 items-center">
                <div class="fade-in-up">
                    <h2 class="text-4xl md:text-6xl font-bold mb-6 leading-tight">
                        Layanan Administrasi Kependudukan
                        <span class="text-[#FAAC1B]">Lebih Mudah</span>
                    </h2>
                    <p class="text-lg md:text-xl text-green-100 mb-8">
                        Ajukan dokumen kependudukan Anda secara online dengan cepat, mudah, dan aman. 
                        Tanpa antri, tanpa ribet!
                    </p>
                    <div class="flex flex-col sm:flex-row gap-4">
                        <a href="login.php" class="bg-[#FAAC1B] hover:bg-yellow-500 text-white font-bold py-4 px-8 rounded-xl transition duration-300 transform hover:scale-105 shadow-lg text-center">
                            <span class="flex items-center justify-center space-x-2">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                </svg>
                                <span>Ajukan Sekarang</span>
                            </span>
                        </a>
                        <a href="#layanan" class="bg-white text-[#153B68] hover:bg-gray-100 font-bold py-4 px-8 rounded-xl transition duration-300 shadow-lg text-center">
                            Lihat Layanan
                        </a>
                    </div>
                </div>
                
                <div class="hidden md:block float-animation">
                    <!-- <div class="bg-white bg-opacity-10 backdrop-blur-lg rounded-3xl p-8 shadow-2xl"> -->
                        <img src="assets/disdukcapil_dki.png" alt="Hero Image" class="w-full h-auto">
                    </div>
                <!-- </div> -->
            </div>
        </div>
    </section>

    <!-- Layanan Section -->
    <section id="layanan" class="py-20">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-[#153B68] mb-4">Layanan Kami</h2>
                <p class="text-gray-600 text-lg">Berbagai jenis dokumen kependudukan yang dapat Anda ajukan</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                
                <!-- Akta Kelahiran -->
                <div class="bg-white rounded-2xl shadow-xl p-8 hover:shadow-2xl transition duration-300 transform hover:-translate-y-2">
                    <div class="bg-[#153B68] rounded-full w-16 h-16 flex items-center justify-center mb-6 mx-auto">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-[#153B68] text-center mb-3">Akta Kelahiran</h3>
                    <p class="text-gray-600 text-center text-sm">Dokumen resmi pencatatan kelahiran yang dikeluarkan oleh instansi berwenang</p>
                </div>

                <!-- Akta Kematian -->
                <div class="bg-white rounded-2xl shadow-xl p-8 hover:shadow-2xl transition duration-300 transform hover:-translate-y-2">
                    <div class="bg-[#153B68] rounded-full w-16 h-16 flex items-center justify-center mb-6 mx-auto">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-[#153B68] text-center mb-3">Akta Kematian</h3>
                    <p class="text-gray-600 text-center text-sm">Dokumen resmi pencatatan kematian untuk keperluan administrasi</p>
                </div>

                <!-- Akta Perkawinan -->
                <div class="bg-white rounded-2xl shadow-xl p-8 hover:shadow-2xl transition duration-300 transform hover:-translate-y-2">
                    <div class="bg-[#153B68] rounded-full w-16 h-16 flex items-center justify-center mb-6 mx-auto">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-[#153B68] text-center mb-3">Akta Perkawinan</h3>
                    <p class="text-gray-600 text-center text-sm">Dokumen resmi pencatatan pernikahan yang sah secara hukum</p>
                </div>

                <!-- Akta Perceraian -->
                <div class="bg-white rounded-2xl shadow-xl p-8 hover:shadow-2xl transition duration-300 transform hover:-translate-y-2">
                    <div class="bg-[#153B68] rounded-full w-16 h-16 flex items-center justify-center mb-6 mx-auto">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-[#153B68] text-center mb-3">Akta Perceraian</h3>
                    <p class="text-gray-600 text-center text-sm">Dokumen resmi pencatatan perceraian sesuai putusan pengadilan</p>
                </div>

            </div>
        </div>
    </section>

    <!-- Alasan Pengajuan Section -->
    <section class="bg-white py-20">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-[#153B68] mb-4">Alasan Pengajuan</h2>
                <p class="text-gray-600 text-lg">Kami melayani berbagai kebutuhan dokumen Anda</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 max-w-6xl mx-auto">
                
                <div class="bg-gradient-to-br from-red-50 to-red-100 rounded-xl p-6 border-2 border-red-200">
                    <div class="bg-red-500 rounded-full w-12 h-12 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                    <h3 class="font-bold text-red-700 mb-2">Dokumen Hilang</h3>
                    <p class="text-sm text-red-600">Penggantian dokumen yang hilang atau tidak ditemukan</p>
                </div>

                <div class="bg-gradient-to-br from-orange-50 to-orange-100 rounded-xl p-6 border-2 border-orange-200">
                    <div class="bg-orange-500 rounded-full w-12 h-12 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h3 class="font-bold text-orange-700 mb-2">Dokumen Rusak</h3>
                    <p class="text-sm text-orange-600">Penggantian dokumen yang rusak atau tidak dapat dibaca</p>
                </div>

                <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl p-6 border-2 border-blue-200">
                    <div class="bg-blue-500 rounded-full w-12 h-12 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                    </div>
                    <h3 class="font-bold text-blue-700 mb-2">Perbarui Data</h3>
                    <p class="text-sm text-blue-600">Pembaruan informasi atau data pada dokumen</p>
                </div>

                <div class="bg-gradient-to-br from-purple-50 to-purple-100 rounded-xl p-6 border-2 border-purple-200">
                    <div class="bg-purple-500 rounded-full w-12 h-12 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                    </div>
                    <h3 class="font-bold text-purple-700 mb-2">Ganti Nama</h3>
                    <p class="text-sm text-purple-600">Perubahan nama pada dokumen kependudukan</p>
                </div>

            </div>
        </div>
    </section>

    <!-- Keunggulan Section -->
    <section id="tentang" class="py-20">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-[#153B68] mb-4">Mengapa Memilih SIPANDUK?</h2>
                <p class="text-gray-600 text-lg">Kemudahan dan kecepatan dalam satu platform</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-5xl mx-auto">
                
                <div class="text-center">
                    <div class="bg-[#1F8942] rounded-full w-20 h-20 flex items-center justify-center mb-6 mx-auto">
                        <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-[#153B68] mb-3">Cepat & Mudah</h3>
                    <p class="text-gray-600">Proses pengajuan hanya dalam beberapa menit tanpa harus datang ke kantor</p>
                </div>

                <div class="text-center">
                    <div class="bg-[#1F8942] rounded-full w-20 h-20 flex items-center justify-center mb-6 mx-auto">
                        <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-[#153B68] mb-3">Aman & Terpercaya</h3>
                    <p class="text-gray-600">Data Anda dijamin keamanannya dengan sistem enkripsi terbaik</p>
                </div>

                <div class="text-center">
                    <div class="bg-[#1F8942] rounded-full w-20 h-20 flex items-center justify-center mb-6 mx-auto">
                        <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-[#153B68] mb-3">24/7 Tersedia</h3>
                    <p class="text-gray-600">Ajukan kapan saja, dimana saja tanpa terbatas waktu operasional</p>
                </div>

            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="bg-gradient-to-r from-[#153B68] to-[#1F8942] py-20">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-4xl font-bold text-white mb-6">Siap Mengajukan Dokumen?</h2>
            <p class="text-xl text-green-100 mb-8 max-w-2xl mx-auto">
                Mulai proses pengajuan dokumen kependudukan Anda sekarang juga dengan mudah dan cepat
            </p>
            <a href="login.php" class="inline-block bg-[#FAAC1B] hover:bg-yellow-500 text-white font-bold py-4 px-12 rounded-xl transition duration-300 transform hover:scale-105 shadow-2xl">
                <span class="flex items-center space-x-2">
                    <span>Mulai Pengajuan</span>
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                    </svg>
                </span>
            </a>
        </div>
    </section>

    <!-- Kontak Section -->
    <section id="kontak" class="py-20 bg-white">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-[#153B68] mb-4">Hubungi Kami</h2>
                <p class="text-gray-600 text-lg">Kami siap membantu Anda</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-5xl mx-auto">
                
                <div class="bg-gradient-to-br from-blue-50 to-green-50 rounded-2xl p-8 text-center">
                    <div class="bg-[#1F8942] rounded-full w-16 h-16 flex items-center justify-center mb-4 mx-auto">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                        </svg>
                    </div>
                    <h3 class="font-bold text-[#153B68] mb-2">Telepon</h3>
                    <p class="text-gray-600">(021) 1234-5678</p>
                </div>

                <div class="bg-gradient-to-br from-blue-50 to-green-50 rounded-2xl p-8 text-center">
                    <div class="bg-[#1F8942] rounded-full w-16 h-16 flex items-center justify-center mb-4 mx-auto">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <h3 class="font-bold text-[#153B68] mb-2">Email</h3>
                    <p class="text-gray-600">info@sipanduk.go.id</p>
                </div>

                <div class="bg-gradient-to-br from-blue-50 to-green-50 rounded-2xl p-8 text-center">
                    <div class="bg-[#1F8942] rounded-full w-16 h-16 flex items-center justify-center mb-4 mx-auto">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h3 class="font-bold text-[#153B68] mb-2">Jam Kerja</h3>
                    <p class="text-gray-600">Senin-Jumat<br>08:00 - 16:00 WIB</p>
                </div>

            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-[#153B68] text-white py-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-8">
                
                <div>
                    <h3 class="font-bold text-xl mb-4">SIPANDUK</h3>
                    <p class="text-blue-200 text-sm">
                        Sistem Informasi Pelayanan Administrasi Kependudukan untuk memudahkan masyarakat dalam mengurus dokumen kependudukan.
                    </p>
                </div>

                <div>
                    <h3 class="font-bold text-xl mb-4">Layanan</h3>
                    <ul class="space-y-2 text-blue-200 text-sm">
                        <li>• Akta Kelahiran</li>
                        <li>• Akta Kematian</li>
                        <li>• Akta Perkawinan</li>
                        <li>• Akta Perceraian</li>
                    </ul>
                </div>

                <div>
                    <h3 class="font-bold text-xl mb-4">Informasi</h3>
                    <ul class="space-y-2 text-blue-200 text-sm">
                        <li>• Syarat & Ketentuan</li>
                        <li>• Kebijakan Privasi</li>
                        <li>• Panduan Penggunaan</li>
                        <li>• FAQ</li>
                    </ul>
                </div>

            </div>

            <div class="border-t border-blue-700 pt-8 text-center">
                <p class="text-blue-200 text-sm">&copy; 2024 SIPANDUK - Sistem Informasi Pelayanan Administrasi Kependudukan</p>
                <p class="text-blue-300 text-xs mt-2"></p>
            </div>
        </div>
    </footer>

    <!-- Smooth Scroll Script -->
    <script>
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>

</body>
</html>
