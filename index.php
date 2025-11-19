<?php
date_default_timezone_set('Asia/Jakarta');
session_start();
include 'db.php';

// redirect jika sudah login
if (isset($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }

$login_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type']==='login') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $role     = isset($_POST['role']) ? trim($_POST['role']) : 'user';
    $descRaw  = isset($_POST['face_descriptor']) ? trim($_POST['face_descriptor']) : '';

    if ($username==='' || $password==='' || $role==='') {
        $login_error = 'Semua kolom harus diisi.';
    } else {
        // ambil user
        $stmt = $conn->prepare("SELECT id, password, role, nama, face_descriptor FROM users WHERE username=? LIMIT 1");
        $user = null;
        if ($stmt) {
            $stmt->bind_param('s', $username);
            $stmt->execute();

            if (method_exists($stmt, 'get_result')) {
                $res = $stmt->get_result();
                $user = $res ? $res->fetch_assoc() : null;
            } else {
                $stmt->store_result();
                $stmt->bind_result($id_b, $pass_b, $role_b, $nama_b, $face_b);
                if ($stmt->num_rows > 0 && $stmt->fetch()) {
                    $user = array('id'=>$id_b,'password'=>$pass_b,'role'=>$role_b,'nama'=>$nama_b,'face_descriptor'=>$face_b);
                }
            }
            $stmt->close();
        }

        if (!$user || $user['password'] !== $password) {
            $login_error = 'Username atau password salah.';
        } elseif ($user['role'] !== $role) {
            $login_error = 'Role yang dipilih tidak sesuai.';
        } else {
            if ($role === 'admin') {
                // Admin tidak perlu kamera
                $_SESSION['user_id'] = intval($user['id']);
                $_SESSION['role']    = $user['role'];
                $_SESSION['nama']    = $user['nama'];
                header('Location: dashboard.php'); exit;
            } else {
                // User wajib cek wajah
                if ($descRaw==='') {
                    $login_error = 'Izinkan kamera dan pastikan wajah terdeteksi.';
                } else {
                    $stored = json_decode($user['face_descriptor'], true);
                    $login  = json_decode($descRaw, true);
                    $validStored = is_array($stored) && count($stored)===128;
                    $validLogin  = is_array($login)  && count($login)===128;
                    if (!$validStored || !$validLogin) {
                        $login_error = 'Data wajah tidak valid (bukan 128 nilai). Ulangi pendaftaran/login wajah.';
                    } else {
                        $sum = 0.0;
                        for ($i=0; $i<128; $i++) {
                            $a = floatval($stored[$i]);
                            $b = floatval($login[$i]);
                            $d = $a - $b;
                            $sum += $d * $d;
                        }
                        $distance = sqrt($sum);
                        $THRESHOLD = 0.5;
                        if ($distance <= $THRESHOLD) {
                            $_SESSION['user_id'] = intval($user['id']);
                            $_SESSION['role']    = $user['role'];
                            $_SESSION['nama']    = $user['nama'];
                            header('Location: dashboard.php'); exit;
                        } else {
                            $login_error = 'Login gagal: Wajah berbeda dengan saat pendaftaran.';
                        }
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Login / Register</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="icon.png">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css">
<script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
<style>
body{min-height:100vh;background:#0b2a4a;background:radial-gradient(900px 480px at 10% 10%,#1a73e8 0%,#0b2a4a 50%,#071a2b 100%);color:#e9eef6}
.auth-card{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.2);border-radius:16px;padding:24px 22px;margin-top:40px}
.form-control{border-radius:12px}
.nav-pills>li>a{border-radius:999px}
.btn-soft{border-radius:999px}
.video-wrap{border-radius:12px;overflow:hidden;border:1px dashed rgba(255,255,255,.35)}
.small-note{color:#c9d7e7}
.hidden{display:none}
</style>
</head>
<body>
<div class="container">
  <div class="row">
    <div class="col-sm-8 col-sm-offset-2 col-md-6 col-md-offset-3">
      <div class="auth-card">
        <div class="clearfix">
          <h3 class="pull-left" style="margin-top:0;">Absensi Aman</h3>
          <ul class="nav nav-pills pull-right">
            <li class="active"><a href="#tab-login" data-toggle="tab">Login</a></li>
            <li><a href="#tab-register" data-toggle="tab">Register</a></li>
          </ul>
        </div>

        <?php if ($login_error): ?>
          <div class="alert alert-danger" style="margin-top:15px;"><?php echo htmlspecialchars($login_error); ?></div>
        <?php endif; ?>

        <div class="tab-content" style="margin-top:15px;">
          <!-- LOGIN -->
          <div class="tab-pane active" id="tab-login">
            <form method="post" id="loginForm" class="form" onsubmit="return onLoginSubmit();">
              <input type="hidden" name="form_type" value="login">
              <input type="hidden" name="face_descriptor" id="login_face_descriptor">
              <div class="form-group"><label>Username</label><input class="form-control" name="username" required></div>
              <div class="form-group"><label>Password</label><input class="form-control" type="password" name="password" required></div>
              <div class="form-group">
                <label>Role</label>
                <select class="form-control" name="role" id="login_role" required>
                  <option value="user" selected>User</option>
                  <option value="admin">Admin</option>
                </select>
              </div>

              <div id="login_cam_block">
                <div class="video-wrap" style="margin-bottom:8px;"><video id="login_video" autoplay muted playsinline width="100%" height="260"></video></div>
                <div class="small-note">Pastikan wajah terlihat jelas dan klik Scan Wajah untuk memindai dan mengambil foto. Gunakan <b>http://localhost</b> (XAMPP) atau <b>HTTPS</b> di hosting.</div>
                <p class="small-note" style="margin-top:8px;"><span id="login_status">Klik Scan Wajah untuk memindai...</span></p>
                <div class="btn-group" style="margin-bottom:8px;">
                  <button type="button" id="login_scan" class="btn btn-info btn-soft">Scan Wajah</button>
                </div>
                <div><canvas id="login_photo" style="display:none; border-radius:12px; max-width:100%;"></canvas></div>
              </div>

              <div class="text-right" style="margin-top:8px;"><button class="btn btn-default btn-soft">Masuk</button></div>
            </form>
          </div>

          <!-- REGISTER (user) -->
          <div class="tab-pane" id="tab-register">
            <form action="daftar.php" method="post" id="registerForm" class="form" onsubmit="return ensureRegDescriptor();">
              <input type="hidden" name="face_descriptor" id="reg_face_descriptor">
              <div class="row">
                <div class="col-sm-6"><div class="form-group"><label>Nama</label><input class="form-control" name="nama" required></div></div>
                <div class="col-sm-6"><div class="form-group"><label>Username</label><input class="form-control" name="username" required></div></div>
              </div>
              <div class="row">
                <div class="col-sm-6"><div class="form-group"><label>Password</label><input class="form-control" type="text" name="password" required></div></div>
              </div>

              <p class="small-note">Pendaftaran wajah (klik Scan Wajah untuk mengambil 5 sampel otomatis dan foto → dirata-rata)</p>
              <div class="video-wrap"><video id="reg_video" autoplay muted playsinline width="100%" height="260"></video></div>
              <p class="small-note" style="margin-top:8px;"><span id="reg_count">0</span>/5 foto • <b id="reg_status">menunggu kamera…</b></p>
              <div class="btn-group">
                <button type="button" id="reg_start" class="btn btn-info btn-soft">Mulai Kamera</button>
                <button type="button" id="reg_stop" class="btn btn-warning btn-soft">Hentikan</button>
                <button type="button" id="reg_scan" class="btn btn-info btn-soft">Scan Wajah</button>
              </div>
              <div><canvas id="reg_photo" style="display:none; border-radius:12px; max-width:100%;"></canvas></div>
              <div class="text-right" style="margin-top:12px;">
                <button class="btn btn-success btn-soft">Daftar</button>
              </div>
            </form>
            <p class="small-note" style="margin-top:10px;">Catatan: Register di sini untuk <b>user</b>. Admin dibuat via database atau melalui fitur admin lain.</p>
          </div>
        </div>

        <div class="text-center" style="margin-top:10px;">
          <a href="dashboard.php" class="btn btn-link" style="color:#c9d7e7;">Ke Dashboard</a>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@1.12.4/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js"></script>
<script>
// Load models with local-to-CDN fallback, using tinyFaceDetector
async function loadFaceModels() {
    const local = './models';
    const cdn = 'https://justadudewhohacks.github.io/face-api.js/models/';
    async function tryLoad(base) {
        await Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(base),
            faceapi.nets.faceLandmark68Net.loadFromUri(base),
            faceapi.nets.faceRecognitionNet.loadFromUri(base)
        ]);
    }
    try {
        await tryLoad(local);
        console.log('Face-API models loaded from local:', local);
    } catch (err1) {
        console.warn('Local models failed, trying CDN...', err1);
        try {
            await tryLoad(cdn);
            console.log('Face-API models loaded from CDN:', cdn);
        } catch (err2) {
            console.error('Error loading models from both sources:', err1, err2);
            alert('Gagal memuat model. Coba muat ulang halaman: ' + (err2 && err2.message ? err2.message : err1.message));
        }
    }
}

function startCam(videoId) {
    return navigator.mediaDevices.getUserMedia({video: true, audio: false}).then(function(stream) {
        var v = document.getElementById(videoId);
        v.srcObject = stream;
        return stream;
    }).catch(function(err) {
        alert("Gagal membuka kamera: " + err.message + "\n- Gunakan http://localhost (XAMPP)\n- Gunakan HTTPS di hosting");
        throw err;
    });
}

// Eye Aspect Ratio (EAR) calculation for blink detection (kept as is, though not used)
function calculateEAR(eyePoints) {
    const A = Math.sqrt(Math.pow(eyePoints[1].x - eyePoints[5].x, 2) + Math.pow(eyePoints[1].y - eyePoints[5].y, 2));
    const B = Math.sqrt(Math.pow(eyePoints[2].x - eyePoints[4].x, 2) + Math.pow(eyePoints[2].y - eyePoints[4].y, 2));
    const C = Math.sqrt(Math.pow(eyePoints[0].x - eyePoints[3].x, 2) + Math.pow(eyePoints[0].y - eyePoints[3].y, 2));
    return (A + B) / (2.0 * C);
}

// ===== REGISTER: Scan Wajah + Photo + 5 descriptors =====
(function(){
    var regStream = null, regTimer = null, regCount = 0, descs = [];
    var scanStarted = false;
    function meanDescriptor(list) {
        var i, j, out = [];
        for(i = 0; i < 128; i++) out.push(0);
        for(i = 0; i < list.length; i++) for(j = 0; j < 128; j++) out[j] += list[i][j];
        for(j = 0; j < 128; j++) out[j] /= list.length;
        return out;
    }
    function capturePhoto(videoId, canvasId) {
        const video = document.getElementById(videoId);
        const canvas = document.getElementById(canvasId);
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
        canvas.style.display = 'block';
    }
    document.getElementById('reg_start').onclick = function() {
        loadFaceModels().then(function() { return startCam('reg_video'); }).then(function(stream) {
            regStream = stream;
            regCount = 0;
            descs = [];
            scanStarted = false;
            document.getElementById('reg_status').innerHTML = 'Klik Scan Wajah untuk memindai...';
            document.getElementById('reg_photo').style.display = 'none';
        }).catch(function(err) {
            document.getElementById('reg_status').innerHTML = 'Gagal memulai kamera: ' + err.message;
        });
    };
    document.getElementById('reg_scan').onclick = function() {
        if (!regStream) {
            document.getElementById('reg_status').innerHTML = 'Mulai kamera terlebih dahulu.';
            return;
        }
        scanStarted = true;
        document.getElementById('reg_status').innerHTML = 'Mengambil sampel wajah...';
        regTimer = setInterval(async function() {
            var v = document.getElementById('reg_video');
            try {
                const det = await faceapi.detectSingleFace(v, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 }))
                    .withFaceLandmarks().withFaceDescriptor();
                if (det && det.descriptor && det.descriptor.length === 128) {
                    var arr = Array.from(det.descriptor);
                    descs.push(arr);
                    regCount++;
                    document.getElementById('reg_count').innerHTML = regCount;
                    document.getElementById('reg_status').innerHTML = 'Wajah terdeteksi (' + regCount + '/5)';
                    if (regCount === 1) {
                        capturePhoto('reg_video', 'reg_photo');
                    }
                    if (regCount >= 5) {
                        clearInterval(regTimer);
                        var mean = meanDescriptor(descs);
                        document.getElementById('reg_face_descriptor').value = JSON.stringify(mean);
                        document.getElementById('reg_status').innerHTML = 'siap daftar';
                    }
                } else {
                    document.getElementById('reg_status').innerHTML = 'Wajah belum jelas...';
                }
            } catch (err) {
                document.getElementById('reg_status').innerHTML = 'Error deteksi: ' + err.message;
            }
        }, 900);
    };
    document.getElementById('reg_stop').onclick = function() {
        clearInterval(regTimer);
        if (regStream) { regStream.getTracks().forEach(function(t) { t.stop(); }); }
        document.getElementById('reg_status').innerHTML = 'dihentikan';
        document.getElementById('reg_photo').style.display = 'none';
        regCount = 0;
        descs = [];
        scanStarted = false;
        document.getElementById('reg_count').innerHTML = '0';
    };
})();

function ensureRegDescriptor() {
    var v = document.getElementById('reg_face_descriptor').value;
    if (!v) { alert('Ambil wajah dahulu (klik Mulai Kamera, lalu Scan Wajah).'); return false; }
    try {
        var a = JSON.parse(v);
        if (!a || a.length !== 128) { alert('Data wajah tidak valid. Ulangi.'); return false; }
    } catch (e) { alert('Data wajah rusak. Ulangi.'); return false; }
    return true;
}

// ===== LOGIN: Scan Wajah + Photo =====
var loginStream = null, modelsLoaded = false, camReady = false, scanDone = false;
function prepareUserCamera() {
    loadFaceModels().then(function() { 
        modelsLoaded = true; 
        return startCam('login_video'); 
    }).then(function(s) { 
        loginStream = s; 
        camReady = true; 
        document.getElementById('login_status').innerHTML = 'Klik Scan Wajah untuk memindai...';
    }).catch(function() { 
        camReady = false; 
        document.getElementById('login_status').innerHTML = 'Gagal membuka kamera';
    });
}

function onLoginSubmit() {
    var role = document.getElementById('login_role').value;
    if (role === 'admin') {
        // Admin: tidak perlu kamera
        return true;
    }
    // User: camera and scan required
    if (!modelsLoaded || !camReady) {
        alert('Model/kamera belum siap. Tunggu sebentar lalu coba lagi.');
        return false;
    }
    if (!scanDone) {
        alert('Klik Scan Wajah terlebih dahulu untuk memindai wajah dan mengambil foto.');
        return false;
    }
    var descriptor = document.getElementById('login_face_descriptor').value;
    if (!descriptor) {
        alert('Data wajah belum diambil. Coba scan wajah lagi.');
        return false;
    }
    try {
        var arr = JSON.parse(descriptor);
        if (!arr || arr.length !== 128) {
            alert('Data wajah tidak valid. Coba scan wajah lagi.');
            return false;
        }
    } catch (e) {
        alert('Data wajah rusak. Coba scan wajah lagi.');
        return false;
    }
    return true;
}

// toggle UI kamera berdasar role
(function() {
    var sel = document.getElementById('login_role');
    function toggleCam() {
        if (sel.value === 'admin') {
            document.getElementById('login_cam_block').className = 'hidden';
            if (loginStream) { loginStream.getTracks().forEach(function(t) { t.stop(); }); }
            document.getElementById('login_photo').style.display = 'none';
        } else {
            document.getElementById('login_cam_block').className = '';
            if (!camReady) prepareUserCamera();
        }
    }
    sel.onchange = toggleCam;
    toggleCam(); // initial
})();

// Login scan button
document.getElementById('login_scan').onclick = async function() {
    if (!camReady || !modelsLoaded) {
        document.getElementById('login_status').innerHTML = 'Model/kamera belum siap.';
        return;
    }
    const video = document.getElementById('login_video');
    try {
        const det = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 }))
            .withFaceLandmarks().withFaceDescriptor();
        if (det && det.descriptor && det.descriptor.length === 128) {
            const arr = Array.from(det.descriptor);
            document.getElementById('login_face_descriptor').value = JSON.stringify(arr);
            capturePhoto('login_video', 'login_photo');
            scanDone = true;
            document.getElementById('login_status').innerHTML = 'Wajah berhasil dipindai, silakan masukkan username dan password';
        } else {
            document.getElementById('login_status').innerHTML = 'Wajah tidak terdeteksi, pastikan wajah terlihat jelas';
        }
    } catch (err) {
        document.getElementById('login_status').innerHTML = 'Error deteksi: ' + err.message;
    }
};

function capturePhoto(videoId, canvasId) {
    const video = document.getElementById(videoId);
    const canvas = document.getElementById(canvasId);
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
    canvas.style.display = 'block';
}
</script>
</body>
</html>