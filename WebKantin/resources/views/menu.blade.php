<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Menu - E-Kantin Admin</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* --- GLOBAL THEME --- */
        body {
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            color: #fff;
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* --- SIDEBAR --- */
        .sidebar {
            width: 260px; height: 100vh;
            background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(20px);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
            position: fixed; top: 0; left: 0; padding: 30px 20px; z-index: 100;
        }
        .logo {
            font-size: 24px; font-weight: 700; color: #d8b4fe; margin-bottom: 50px;
            display: flex; align-items: center; gap: 10px; text-shadow: 0 0 20px rgba(168, 85, 247, 0.6);
        }
        .nav-link {
            color: #a78bfa; padding: 14px 18px; border-radius: 12px; margin-bottom: 8px;
            transition: all 0.3s; display: flex; align-items: center; gap: 12px; font-weight: 500;
        }
        .nav-link:hover { background: rgba(139, 92, 246, 0.2); color: #fff; transform: translateX(5px); }
        .nav-link.active {
            background: linear-gradient(45deg, #7c3aed, #4f46e5); color: white;
            box-shadow: 0 0 25px rgba(124, 58, 237, 0.5); border: 1px solid rgba(255,255,255,0.2);
        }
        .main-content { margin-left: 260px; padding: 40px; }

        /* --- KARTU MENU PREMIUM --- */
        .menu-card {
            background: rgba(40, 41, 65, 0.6);
            border-radius: 24px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: 0 10px 30px -5px rgba(0,0,0,0.3);
            transition: all 0.4s ease;
            height: 100%;
            display: flex; flex-direction: column;
            position: relative;
        }

        .menu-card:hover {
            transform: translateY(-12px) scale(1.02);
            box-shadow: 0 20px 40px -10px rgba(124, 58, 237, 0.3);
            border-color: #a78bfa;
        }

        /* Area Gambar */
        .menu-img-wrapper {
            position: relative;
            height: 200px;
            overflow: hidden;
        }

        /* Overlay Gradasi agar teks kategori terbaca */
        .img-overlay {
            position: absolute; top:0; left:0; width:100%; height:100%;
            background: linear-gradient(to bottom, rgba(0,0,0,0.4), transparent);
            z-index: 1;
        }

        .menu-img {
            width: 100%; height: 100%; object-fit: cover;
            transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .menu-card:hover .menu-img { transform: scale(1.15); }

        .category-badge {
            position: absolute; top: 15px; left: 15px; z-index: 2;
            background: rgba(255, 255, 255, 0.9); color: #302b63;
            padding: 6px 14px; border-radius: 30px;
            font-size: 0.75rem; font-weight: 700;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* Body Kartu */
        .card-body {
            padding: 24px; flex-grow: 1; display: flex; flex-direction: column;
        }

        .menu-title {
            font-weight: 700; font-size: 1.25rem; margin-bottom: 8px;
            background: linear-gradient(to right, #fff, #a78bfa);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }

        /* Deskripsi dipotong rapi (max 3 baris) */
        .menu-desc {
            color: #94a3b8; font-size: 0.9rem; line-height: 1.5;
            display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical;
            overflow: hidden; margin-bottom: 20px; flex-grow: 1;
        }

        /* Footer Kartu */
        .card-footer-custom {
            display: flex; justify-content: space-between; align-items: center;
            padding-top: 15px; border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .price-tag {
            font-size: 1.2rem; font-weight: 800;
            background: linear-gradient(45deg, #60a5fa, #2563eb);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 0 8px rgba(16, 185, 129, 0.3));
        }

        .btn-action-group .btn {
            width: 38px; height: 38px; border-radius: 12px;
            display: inline-flex; align-items: center; justify-content: center;
            border: none; transition: 0.2s; margin-left: 5px;
        }
        .btn-edit { background: rgba(250, 204, 21, 0.15); color: #facc15; }
        .btn-edit:hover { background: #facc15; color: #000; box-shadow: 0 0 15px rgba(250, 204, 21, 0.5); }
        .btn-delete { background: rgba(244, 63, 94, 0.15); color: #f43f5e; }
        .btn-delete:hover { background: #f43f5e; color: #fff; box-shadow: 0 0 15px rgba(244, 63, 94, 0.5); }

        /* Tombol Tambah Glowing */
        .btn-glow-add {
            background: linear-gradient(45deg, #a855f7, #ec4899);
            border: none; padding: 12px 28px; border-radius: 50px;
            color: white; font-weight: 600; letter-spacing: 0.5px;
            box-shadow: 0 0 20px rgba(168, 85, 247, 0.4); transition: 0.3s;
        }
        .btn-glow-add:hover {
            transform: translateY(-3px); box-shadow: 0 10px 30px rgba(236, 72, 153, 0.6); color: white;
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="logo"><i class="fas fa-rocket fa-lg"></i> E-Kantin</div>
        <nav class="nav flex-column">
            <a href="/dashboard" class="nav-link"><i class="fas fa-bell me-2"></i> Pesanan Masuk</a>
            <a href="/menus" class="nav-link active"><i class="fas fa-utensils me-2"></i> Daftar Menu</a>
            <a href="/riwayat" class="nav-link"><i class="fas fa-history me-2"></i> Riwayat</a>
        </nav>
        <a href="#" class="nav-link text-danger position-absolute bottom-0 mb-4">
            <i class="fas fa-sign-out-alt me-2"></i> Logout
        </a>
    </div>

    <div class="main-content">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-5 gap-3">
            <div>
                <h2 class="fw-bold mb-2" style="background: linear-gradient(to right, #d8b4fe, #fff); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                    <i class="fas fa-book-open me-2"></i> Katalog Menu
                </h2>
                <p class="text-white-50 mb-0" style="font-size: 1.05rem;">Kelola sajian terbaik untuk pelanggan E-Kantin.</p>
            </div>
            <button class="btn-glow-add" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="fas fa-plus-circle me-2 fa-lg"></i> Tambah Menu Baru
            </button>
        </div>

        @if(session('success'))
        <div class="alert alert-success border-0 bg-success text-white mb-4 shadow" role="alert">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
        </div>
        @endif

        <div class="row g-4">
            @foreach($menus as $menu)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="menu-card">
                    <div class="menu-img-wrapper">
                        <div class="img-overlay"></div>
                        <span class="category-badge">
                            <i class="fas fa-tag me-1 text-primary"></i> {{ $menu->kategori }}
                        </span>

                        {{-- LOGIKA GAMBAR ANTI-GAGAL --}}
                        @if(empty($menu->gambar))
                            <img src="https://img.freepik.com/free-vector/gradient-food-delivery-illustration_23-2149957445.jpg?w=826" 
                                 class="menu-img" alt="Placeholder">
                        @else
                            {{-- Cek apakah link online atau file lokal --}}
                            <img src="{{ Str::startsWith($menu->gambar, 'http') ? $menu->gambar : asset('storage/' . $menu->gambar) }}" 
                                 class="menu-img" 
                                 alt="{{ $menu->nama }}"
                                 onerror="this.onerror=null; this.src='https://img.freepik.com/free-vector/404-error-with-cute-donut_23-2148063240.jpg?w=826';">
                        @endif
                    </div>

                    <div class="card-body">
                        <h5 class="menu-title">{{ $menu->nama }}</h5>
                        <p class="menu-desc">
                            {{ $menu->deskripsi ?: 'Tidak ada deskripsi untuk menu ini.' }}
                        </p>
                        
                        <div class="card-footer-custom">
                            <div class="price-tag">
                                Rp {{ number_format($menu->harga, 0, ',', '.') }}
                            </div>
                            <div class="btn-action-group">
                                <button class="btn btn-edit" title="Edit Menu">
                                    <i class="fas fa-pen-nib"></i>
                                </button>
                                
                                <form action="/menus/{{ $menu->id }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus menu ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-delete" title="Hapus Menu">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach

            {{-- State Kosong --}}
            @if($menus->isEmpty())
            <div class="col-12">
                <div class="text-center p-5" style="background: rgba(255,255,255,0.03); border-radius: 30px; border: 2px dashed rgba(255,255,255,0.1);">
                    <img src="https://cdn-icons-png.flaticon.com/512/7486/7486754.png" width="120" class="mb-4" style="opacity: 0.7; filter: drop-shadow(0 0 20px rgba(168, 85, 247, 0.4));">
                    <h3 class="fw-bold text-white mb-3">Ups! Menu Masih Kosong</h3>
                    <p class="text-white-50 mb-4" style="max-width: 400px; margin: 0 auto;">
                        Sepertinya belum ada menu yang ditambahkan. Yuk, mulai tambahkan menu lezat sekarang!
                    </p>
                    <button class="btn-glow-add" data-bs-toggle="modal" data-bs-target="#modalTambah">
                        <i class="fas fa-magic me-2"></i> Tambah Menu Pertama
                    </button>
                </div>
            </div>
            @endif
        </div>
    </div>

    <div class="modal fade" id="modalTambah" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: #1e293b; color: white; border: 1px solid rgba(255,255,255,0.1); border-radius: 15px;">
                <div class="modal-header border-bottom border-secondary">
                    <h5 class="modal-title fw-bold text-white"><i class="fas fa-plus-circle me-2"></i> Tambah Menu Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="/menus" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label text-white-50">Nama Menu</label>
                            <input type="text" name="nama" class="form-control bg-dark text-white border-secondary" required placeholder="Contoh: Nasi Goreng Gila">
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label text-white-50">Harga (Rp)</label>
                                <input type="number" name="harga" class="form-control bg-dark text-white border-secondary" required placeholder="15000">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label text-white-50">Kategori</label>
                                <select name="kategori" class="form-select bg-dark text-white border-secondary">
                                    <option>Makanan</option>
                                    <option>Minuman</option>
                                    <option>Camilan</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-white-50">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control bg-dark text-white border-secondary" rows="3" placeholder="Jelaskan menu ini secara singkat..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-white-50">Upload Foto Menu</label>
                            <input type="file" name="gambar" class="form-control bg-dark text-white border-secondary" required>
                            <small class="text-muted d-block mt-1">*Format: JPG, PNG, JPEG. Maks 2MB.</small>
                        </div>
                    </div>
                    <div class="modal-footer border-top border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4" style="background: linear-gradient(45deg, #7c3aed, #4f46e5); border:none;">Simpan Menu</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>