<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Aplikasi Sudah Terinstall</title>
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#f0fdf4;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
.box{background:#fff;border-radius:16px;box-shadow:0 4px 24px rgba(0,0,0,.08);padding:48px 40px;max-width:500px;width:100%;text-align:center}
.icon{font-size:3.5rem;margin-bottom:20px}
h2{font-size:1.4rem;color:#15803d;font-weight:700;margin-bottom:10px}
p{color:#6b7280;font-size:.95rem;line-height:1.6;margin-bottom:28px}
.btn{display:inline-block;padding:13px 32px;background:#16a34a;color:#fff;border-radius:10px;font-weight:600;font-size:.95rem;text-decoration:none;transition:background .2s}
.btn:hover{background:#15803d}
</style>
</head>
<body>
<div class="box">
    <div class="icon">✅</div>
    <h2>Aplikasi Sudah Terinstall</h2>
    <p>Sistem Administrasi Digital sudah pernah diinstall sebelumnya. Installer tidak bisa dijalankan ulang untuk mencegah penimpaan data.</p>
    <a href="{{ url('/login') }}" class="btn">→ Buka Halaman Login</a>
</div>
</body>
</html>
