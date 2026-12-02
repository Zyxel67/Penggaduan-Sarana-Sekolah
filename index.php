<?php
include 'config.php';
include 'auth.php';
require_login();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Pengaduan Sarana Sekolah Gibran</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
    <style>
        :root{--c-p:#4f46e5;--c-ph:#4338ca;--c-s:#0891b2;--c-w:#fff;--c-g50:#f9fafb;--c-g100:#f3f4f6;--c-g200:#e5e7eb;--c-g300:#d1d5db;--c-g400:#9ca3af;--c-g500:#6b7280;--c-g600:#4b5563;--c-g700:#374151;--c-g800:#1f2937;--c-g900:#111827;--c-bg1:var(--c-g50);--c-bg2:var(--c-w);--c-t1:var(--c-g900);--c-t2:var(--c-g600);--c-tm:var(--c-g400);--c-bd:var(--c-g200);--ff:'Inter','Segoe UI',system-ui,-apple-system,sans-serif;--txs:.75rem;--tsm:.875rem;--tbs:1rem;--tlg:1.125rem;--txl:1.25rem;--t2xl:1.5rem;--t3xl:1.875rem;--t4xl:2.25rem;--fn:400;--fm:500;--fs:600;--fb:700;--lt:1.25;--ln:1.5;--lr:1.625;--sp1:.25rem;--sp2:.5rem;--sp3:.75rem;--sp4:1rem;--sp5:1.25rem;--sp6:1.5rem;--sp8:2rem;--sp10:2.5rem;--sp12:3rem;--sp16:4rem;--rsm:.375rem;--rmd:.5rem;--rlg:.75rem;--rxl:1rem;--r2xl:1.5rem;--rfl:9999px;--shs:0 1px 2px 0 rgb(0 0 0/.05);--shm:0 4px 6px -1px rgb(0 0 0/.1),0 2px 4px -2px rgb(0 0 0/.1);--shl:0 10px 15px -3px rgb(0 0 0/.1),0 4px 6px -4px rgb(0 0 0/.1);--shxl:0 20px 25px -5px rgb(0 0 0/.1),0 8px 10px -6px rgb(0 0 0/.1);--trf:150ms ease;--trn:200ms ease;--cmx:1280px;--cpd:var(--sp6);}
        *, *::before, *::after{box-sizing:border-box;margin:0;padding:0}html{font-size:16px;-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale}body{font-family:var(--ff);font-size:var(--tbs);line-height:var(--ln);color:var(--c-t1);background-color:var(--c-bg1);min-height:100vh}a{color:var(--c-p);text-decoration:none;transition:color var(--trf)}a:hover{color:var(--c-ph)}.cont{width:100%;max-width:var(--cmx);margin:0 auto;padding:0 var(--cpd)}.pg{min-height:100vh;display:flex;flex-direction:column}.phdr{background:var(--c-bg2);border-bottom:1px solid var(--c-bd);padding:var(--sp4) var(--cpd);position:sticky;top:0;z-index:200;box-shadow:var(--shs)}.phc{max-width:var(--cmx);margin:0 auto;display:flex;align-items:center;justify-content:space-between;gap:var(--sp4);flex-wrap:wrap}.ptl{font-size:var(--txl);font-weight:var(--fs);color:var(--c-t1)}.ptl small{font-size:var(--tsm);font-weight:var(--fn);color:var(--c-tm)}.pmn{flex:1;padding:var(--sp6) var(--cpd)}.pmi{max-width:var(--cmx);margin:0 auto;width:100%}.btn{display:inline-flex;align-items:center;justify-content:center;gap:var(--sp2);padding:var(--sp2) var(--sp4);font-size:var(--tsm);font-weight:var(--fm);border-radius:var(--rmd);transition:all var(--trf);white-space:nowrap;text-decoration:none;border:1px solid transparent}.btn:disabled{opacity:.5;cursor:not-allowed}.btn-sm{padding:var(--sp1) var(--sp3);font-size:var(--txs)}.btn-lg{padding:var(--sp3) var(--sp6);font-size:var(--tbs)}.btn-pri{background:var(--c-p);color:var(--c-w);border-color:var(--c-p)}.btn-pri:hover:not(:disabled){background:var(--c-ph);border-color:var(--c-ph);color:var(--c-w)}.btn-sec{background:var(--c-bg2);color:var(--c-t1);border-color:var(--c-bd)}.btn-sec:hover:not(:disabled){background:var(--c-g100);border-color:var(--c-g300)}.btn-out{background:transparent;color:var(--c-p);border-color:var(--c-p)}.btn-out:hover:not(:disabled){background:var(--c-pl);color:var(--c-p)}.btn-gh{background:transparent;color:var(--c-t2);border-color:transparent}.btn-gh:hover:not(:disabled){background:var(--c-g100);color:var(--c-t1)}.card{background:var(--c-bg2);border:1px solid var(--c-bd);border-radius:var(--rlg);box-shadow:var(--shs);overflow:hidden;transition:box-shadow var(--trn),transform var(--trn)}.card:hover{box-shadow:var(--shm)}.card-hdr{padding:var(--sp5) var(--sp6);border-bottom:1px solid var(--c-bd);display:flex;align-items:center;justify-content:space-between;gap:var(--sp4);flex-wrap:wrap;background:var(--c-g50)}.card-ttl{font-size:var(--tlg);font-weight:var(--fs);color:var(--c-t1)}.card-bd{padding:var(--sp6)}.st-grd{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:var(--sp4);margin-bottom:var(--sp6)}.st-crd{background:var(--c-bg2);border:1px solid var(--c-bd);border-radius:var(--rlg);padding:var(--sp6);display:flex;align-items:flex-start;justify-content:space-between;gap:var(--sp4);transition:all var(--trn)}.st-crd:hover{box-shadow:var(--shm);transform:translateY(-2px)}.st-ic{width:48px;height:48px;border-radius:var(--rlg);display:flex;align-items:center;justify-content:center;font-size:var(--txl);flex-shrink:0}.st-ic.pri{background:var(--c-pl);color:var(--c-p)}.st-ic.wrn{background:var(--c-wl);color:var(--c-w)}.st-ic.inf{background:var(--c-il);color:var(--c-i)}.st-ic.suc{background:var(--c-sl);color:var(--c-suc)}.st-ct{flex:1;min-width:0}.st-val{font-size:var(--t3xl);font-weight:var(--fb);color:var(--c-t1);line-height:var(--lt)}.st-lbl{font-size:var(--tsm);color:var(--c-tm);margin-top:var(--sp1)}.hero{text-align:center;padding:var(--sp16) var(--sp4);background:linear-gradient(135deg,var(--c-p) 0%,var(--c-s) 100%);border-radius:var(--r2xl);margin-bottom:var(--sp12);color:var(--c-w);position:relative;overflow:hidden}.hero::before{content:'';position:absolute;inset:0;background-image:radial-gradient(circle at 20% 80%,rgba(255,255,255,.15) 0%,transparent 50%),radial-gradient(circle at 80% 20%,rgba(255,255,255,.1) 0%,transparent 50%);pointer-events:none}.hero h2{font-size:var(--t4xl);font-weight:var(--fb);margin-bottom:var(--sp4);line-height:var(--lt)}.hero p{font-size:var(--tlg);opacity:.9;max-width:700px;margin:0 auto var(--sp8);line-height:var(--lr)}.feats{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:var(--sp6);margin:var(--sp12) 0}.ft-crd{background:var(--c-bg2);border:1px solid var(--c-bd);border-radius:var(--rxl);padding:var(--sp6);transition:all var(--trn)}.ft-crd:hover{box-shadow:var(--shl);transform:translateY(-4px);border-color:var(--c-pl)}.ft-ic{width:56px;height:56px;border-radius:var(--rlg);background:var(--c-pl);color:var(--c-p);display:flex;align-items:center;justify-content:center;font-size:var(--t2xl);margin-bottom:var(--sp4)}.ft-crd h3{font-size:var(--tlg);font-weight:var(--fs);color:var(--c-t1);margin-bottom:var(--sp2)}.ft-crd p{color:var(--c-t2);line-height:var(--lr)}.ftr{text-align:center;margin-top:var(--sp16);padding:var(--sp8) var(--sp4);color:var(--c-tm);border-top:1px solid var(--c-bd)}.ubar{display:flex;align-items:center;justify-content:flex-end;gap:var(--sp4);margin-bottom:var(--sp6);padding:var(--sp3) var(--sp4);background:var(--c-bg2);border:1px solid var(--c-bd);border-radius:var(--rlg);font-size:var(--tsm)}.ubar .unm{font-weight:var(--fs);color:var(--c-t1)}.ubar .url{color:var(--c-tm);text-transform:capitalize}.dfl{display:flex}.jbt{justify-content:space-between}.itc{align-items:center}.gp2{gap:var(--sp2)}.gp3{gap:var(--sp3)}.gp4{gap:var(--sp4)}.tct{text-align:center}.tp{color:var(--c-p)}.tm{color:var(--c-tm)}.wfl{width:100%}.btng{display:inline-flex;gap:var(--sp2)}
    </style>
</head>
<body>
    <div class="pg">
        <header class="phdr">
            <div class="phc">
                <div class="ptl">
                    <span>🏫</span> Sistem Pengaduan Sarana Sekolah
                    <small>SMP/SMA Gibran</small>
                </div>
            </div>
        </header>
        <main class="pmn">
            <div class="pmi">
                <div class="ubar dfl jbt itc">
                    <div class="dfl gp3">
                        <span class="unm"><?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></span>
                        <span class="url badge btn-pri"><?php echo htmlspecialchars($_SESSION['hak'] ?? ''); ?></span>
                    </div>
                    <a href="logout.php" class="btn btn-gh btn-sm">🚪 Keluar</a>
                </div>
                <section class="hero animate-fade-in">
                    <h2>Lapor Masalah Sarana Sekolah Anda</h2>
                    <p>Sistem ini dirancang untuk memudahkan siswa dalam melaporkan kerusakan atau masalah pada sarana dan prasarana sekolah, serta memantau status pengaduan yang telah diajukan.</p>
                    <div class="btng">
                        <a href="laporan.php" class="btn btn-pri btn-lg">📝 Ajukan Pengaduan</a>
                        <a href="lihat_laporan.php" class="btn btn-sec btn-lg">📊 Lihat Status Pengaduan</a>
                        <a href="admin/dashboard.php" class="btn btn-out btn-lg" style="background:transparent;color:var(--c-w);border-color:var(--c-w)">⚙️ Panel Admin</a>
                        <?php if (!empty($_SESSION['is_petugas'])): ?>
                        <a href="petugas_reports.php" class="btn btn-out btn-lg" style="background:transparent;color:var(--c-w);border-color:var(--c-w)">📋 Panel Petugas</a>
                        <?php endif; ?>
                    </div>
                </section>
                <section class="feats animate-slide-up stagger-1">
                    <div class="ft-crd"><div class="ft-ic">📋</div><h3>Mudah Diakses</h3><p>Setiap pengguna harus login terlebih dahulu sebelum mengakses sistem pengaduan online yang aman dan terpercaya.</p></div>
                    <div class="ft-crd"><div class="ft-ic">📸</div><h3>Dokumentasi Foto</h3><p>Lampirkan foto bukti kerusakan atau masalah sarana sekolah untuk mempercepat proses penanganan dan verifikasi.</p></div>
                    <div class="ft-crd"><div class="ft-ic">📊</div><h3>Pantau Status</h3><p>Pantau status pengaduan Anda dari Menunggu, Proses, hingga Selesai secara real-time dengan notifikasi otomatis.</p></div>
                    <div class="ft-crd"><div class="ft-ic">💬</div><h3>Feedback Admin</h3><p>Terima balasan dan feedback dari admin atau petugas sekolah terkait pengaduan yang Anda ajukan.</p></div>
                </section>
                <section class="st-grd animate-slide-up stagger-2">
                    <div class="st-crd"><div class="st-ic pri">📝</div><div class="st-ct"><div class="st-val">Baru</div><div class="st-lbl">Ajukan Pengaduan Baru</div></div></div>
                    <div class="st-crd"><div class="st-ic inf">📊</div><div class="st-ct"><div class="st-val">Lacak</div><div class="st-lbl">Pantau Status Pengaduan</div></div></div>
                    <div class="st-crd"><div class="st-ic suc">⚙️</div><div class="st-ct"><div class="st-val">Admin</div><div class="st-lbl">Kelola Data & Pengguna</div></div></div>
                </section>
                <footer class="ftr"><p>&copy; 2026 Sistem Pengaduan Sarana Sekolah Gibran. Hak Cipta Dilindungi.</p></footer>
            </div>
        </main>
    </div>
</body>
</html>
</write_to_file>