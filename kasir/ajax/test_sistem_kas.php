<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Sistem Kas - UMKM Wonosunyo</title>
    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        padding: 30px;
        background: linear-gradient(135deg, #0a6b4e 0%, #16a34a 100%);
        min-height: 100vh;
    }

    .container {
        max-width: 900px;
        margin: 0 auto;
        background: white;
        padding: 35px;
        border-radius: 16px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
    }

    h1 {
        color: #1e293b;
        border-bottom: 4px solid #0a6b4e;
        padding-bottom: 15px;
        margin-bottom: 30px;
        font-size: 28px;
    }

    h2 {
        color: #0a6b4e;
        font-size: 18px;
        margin: 25px 0 15px 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .test-section {
        margin: 25px 0;
        padding: 20px;
        background: #f8fafc;
        border-radius: 12px;
        border-left: 4px solid #0a6b4e;
    }

    .success {
        color: #059669;
        background: #ecfdf5;
        padding: 12px 15px;
        border-radius: 8px;
        margin: 10px 0;
        border-left: 4px solid #059669;
        font-weight: 600;
    }

    .error {
        color: #dc2626;
        background: #fef2f2;
        padding: 12px 15px;
        border-radius: 8px;
        margin: 10px 0;
        border-left: 4px solid #dc2626;
        font-weight: 600;
    }

    .warning {
        color: #ea580c;
        background: #fff7ed;
        padding: 12px 15px;
        border-radius: 8px;
        margin: 10px 0;
        border-left: 4px solid #ea580c;
        font-weight: 600;
    }

    .info {
        color: #2563eb;
        background: #eff6ff;
        padding: 12px 15px;
        border-radius: 8px;
        margin: 10px 0;
        border-left: 4px solid #2563eb;
    }

    code {
        background: #1e293b;
        color: #10b981;
        padding: 3px 8px;
        border-radius: 4px;
        font-family: 'Courier New', monospace;
        font-size: 13px;
    }

    .btn {
        background: #0a6b4e;
        color: white;
        border: none;
        padding: 14px 28px;
        border-radius: 10px;
        cursor: pointer;
        font-weight: 700;
        margin: 10px 5px;
        font-size: 14px;
        transition: all 0.3s;
    }

    .btn:hover {
        background: #16a34a;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(10, 107, 78, 0.3);
    }

    pre {
        background: #1e293b;
        color: #10b981;
        padding: 15px;
        border-radius: 8px;
        overflow-x: auto;
        font-size: 13px;
        line-height: 1.6;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin: 15px 0;
    }

    th,
    td {
        padding: 12px;
        text-align: left;
        border: 1px solid #e2e8f0;
    }

    th {
        background: #f1f5f9;
        font-weight: 700;
        color: #1e293b;
    }

    tr:hover {
        background: #f8fafc;
    }

    .badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 700;
    }

    .badge-success {
        background: #ecfdf5;
        color: #059669;
    }

    .badge-error {
        background: #fef2f2;
        color: #dc2626;
    }

    input,
    textarea {
        width: 100%;
        padding: 12px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        font-size: 14px;
        margin-bottom: 15px;
        font-family: inherit;
    }

    input:focus,
    textarea:focus {
        outline: none;
        border-color: #0a6b4e;
    }

    label {
        display: block;
        margin-bottom: 6px;
        font-weight: 700;
        color: #475569;
        font-size: 13px;
    }
    </style>
</head>

<body>
    <div class="container">
        <h1>🔧 Test Sistem Kas - UMKM Wonosunyo</h1>

        <?php
        session_start();
        
        // ==============================================
        // 1. CEK SESSION
        // ==============================================
        echo "<div class='test-section'>";
        echo "<h2>1️⃣ Cek Session User</h2>";
        
        if (isset($_SESSION['user_session'])) {
            echo "<div class='success'>✅ Session 'user_session' ditemukan</div>";
            echo "<pre>" . print_r($_SESSION['user_session'], true) . "</pre>";
            
            if (isset($_SESSION['user_session']['role'])) {
                if ($_SESSION['user_session']['role'] === 'kasir') {
                    echo "<div class='success'>✅ Role: <strong>KASIR</strong> (Valid untuk akses kas)</div>";
                } else {
                    echo "<div class='error'>❌ Role: <strong>" . $_SESSION['user_session']['role'] . "</strong> (Bukan kasir!)</div>";
                    echo "<div class='warning'>⚠️ Hanya kasir yang bisa mengakses fitur kas masuk/keluar</div>";
                }
            } else {
                echo "<div class='error'>❌ Field 'role' tidak ditemukan di session</div>";
            }
            
            if (isset($_SESSION['user_session']['id'])) {
                echo "<div class='info'>📝 User ID: <strong>" . $_SESSION['user_session']['id'] . "</strong></div>";
            } else {
                echo "<div class='error'>❌ Field 'id' tidak ditemukan di session</div>";
            }
        } else {
            echo "<div class='error'>❌ Session 'user_session' tidak ditemukan!</div>";
            echo "<div class='warning'>⚠️ Silakan login terlebih dahulu sebagai kasir</div>";
        }
        echo "</div>";
        
        // ==============================================
        // 2. CEK PATH DATABASE
        // ==============================================
        echo "<div class='test-section'>";
        echo "<h2>2️⃣ Cek Path Database</h2>";
        
        $possible_paths = [
            __DIR__ . '/../../config/database.php',
            __DIR__ . '/../config/database.php',
            __DIR__ . '/../../../config/database.php',
            $_SERVER['DOCUMENT_ROOT'] . '/config/database.php',
        ];
        
        $found_path = null;
        foreach ($possible_paths as $index => $path) {
            $num = $index + 1;
            echo "<strong>Path #{$num}:</strong> <code>$path</code><br>";
            if (file_exists($path)) {
                echo "<div class='success'>✅ FILE DITEMUKAN!</div>";
                $found_path = $path;
                break;
            } else {
                echo "<div class='error'>❌ File tidak ada</div>";
            }
        }
        
        if (!$found_path) {
            echo "<div class='warning'>⚠️ Tidak ada path yang valid. Periksa struktur folder Anda.</div>";
        }
        echo "</div>";
        
        // ==============================================
        // 3. TEST KONEKSI DATABASE
        // ==============================================
        if ($found_path) {
            echo "<div class='test-section'>";
            echo "<h2>3️⃣ Test Koneksi Database</h2>";
            
            include $found_path;
            
            if (isset($conn) && $conn) {
                if (mysqli_ping($conn)) {
                    echo "<div class='success'>✅ Koneksi database BERHASIL!</div>";
                    
                    $db_name = mysqli_get_host_info($conn);
                    echo "<div class='info'>🔌 Info: <code>$db_name</code></div>";
                    
                    // Cek database name
                    $db_query = mysqli_query($conn, "SELECT DATABASE() as db_name");
                    $db_result = mysqli_fetch_assoc($db_query);
                    echo "<div class='info'>🗄️ Database: <code>" . $db_result['db_name'] . "</code></div>";
                    
                } else {
                    echo "<div class='error'>❌ Koneksi database gagal: " . mysqli_error($conn) . "</div>";
                }
            } else {
                echo "<div class='error'>❌ Variable \$conn tidak ditemukan atau tidak valid</div>";
            }
            echo "</div>";
            
            // ==============================================
            // 4. CEK TABEL DATABASE
            // ==============================================
            if (isset($conn) && $conn && mysqli_ping($conn)) {
                echo "<div class='test-section'>";
                echo "<h2>4️⃣ Cek Tabel Database</h2>";
                
                // Cek tabel admin
                $check_admin = mysqli_query($conn, "SHOW TABLES LIKE 'admin'");
                if (mysqli_num_rows($check_admin) > 0) {
                    echo "<div class='success'>✅ Tabel 'admin' ditemukan</div>";
                    
                    // Cek struktur
                    $admin_structure = mysqli_query($conn, "DESCRIBE admin");
                    echo "<h3>Struktur Tabel 'admin':</h3>";
                    echo "<table><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
                    while ($col = mysqli_fetch_assoc($admin_structure)) {
                        echo "<tr>";
                        echo "<td><strong>" . $col['Field'] . "</strong></td>";
                        echo "<td><code>" . $col['Type'] . "</code></td>";
                        echo "<td>" . $col['Null'] . "</td>";
                        echo "<td>" . $col['Key'] . "</td>";
                        echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
                        echo "</tr>";
                    }
                    echo "</table>";
                } else {
                    echo "<div class='error'>❌ Tabel 'admin' tidak ditemukan!</div>";
                }
                
                // Cek tabel kasir_session
                $check_session_table = mysqli_query($conn, "SHOW TABLES LIKE 'kasir_session'");
                if (mysqli_num_rows($check_session_table) > 0) {
                    echo "<div class='success'>✅ Tabel 'kasir_session' ditemukan</div>";
                    
                    // Cek ada sesi aktif atau tidak
                    if (isset($_SESSION['user_session']['id'])) {
                        $user_id = $_SESSION['user_session']['id'];
                        $active_session = mysqli_query($conn, "
                            SELECT * FROM kasir_session 
                            WHERE user_id = '$user_id' 
                            AND status = 'buka' 
                            ORDER BY tanggal_buka DESC 
                            LIMIT 1
                        ");
                        
                        if (mysqli_num_rows($active_session) > 0) {
                            $session_data = mysqli_fetch_assoc($active_session);
                            echo "<div class='success'>✅ Sesi kasir AKTIF ditemukan</div>";
                            echo "<table>";
                            echo "<tr><th>Info</th><th>Value</th></tr>";
                            echo "<tr><td><strong>Saldo Awal</strong></td><td>Rp " . number_format($session_data['saldo_awal'], 0, ',', '.') . "</td></tr>";
                            echo "<tr><td><strong>Waktu Buka</strong></td><td>" . $session_data['tanggal_buka'] . "</td></tr>";
                            echo "<tr><td><strong>Status</strong></td><td><span class='badge badge-success'>" . strtoupper($session_data['status']) . "</span></td></tr>";
                            echo "</table>";
                        } else {
                            echo "<div class='warning'>⚠️ Tidak ada sesi kasir aktif untuk user ini</div>";
                            echo "<div class='info'>💡 Silakan buka sesi kasir terlebih dahulu</div>";
                        }
                    }
                } else {
                    echo "<div class='error'>❌ Tabel 'kasir_session' tidak ditemukan!</div>";
                }
                
                // Cek tabel kas
                $check_kas = mysqli_query($conn, "SHOW TABLES LIKE 'kas'");
                if (mysqli_num_rows($check_kas) > 0) {
                    echo "<div class='success'>✅ Tabel 'kas' ditemukan</div>";
                    
                    // Cek struktur tabel kas
                    $kas_structure = mysqli_query($conn, "DESCRIBE kas");
                    echo "<h3>Struktur Tabel 'kas':</h3>";
                    echo "<table><tr><th>Field</th><th>Type</th><th>Null</th><th>Default</th></tr>";
                    while ($col = mysqli_fetch_assoc($kas_structure)) {
                        echo "<tr>";
                        echo "<td><strong>" . $col['Field'] . "</strong></td>";
                        echo "<td><code>" . $col['Type'] . "</code></td>";
                        echo "<td>" . $col['Null'] . "</td>";
                        echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
                        echo "</tr>";
                    }
                    echo "</table>";
                    
                    // Cek data terakhir
                    $last_kas = mysqli_query($conn, "SELECT * FROM kas ORDER BY tanggal DESC LIMIT 3");
                    if (mysqli_num_rows($last_kas) > 0) {
                        echo "<h3>3 Data Kas Terakhir:</h3>";
                        echo "<table><tr><th>ID</th><th>Kasir ID</th><th>Jenis</th><th>Sumber</th><th>Jumlah</th><th>Tanggal</th></tr>";
                        while ($row = mysqli_fetch_assoc($last_kas)) {
                            $badge_class = $row['jenis'] == 'masuk' ? 'badge-success' : 'badge-error';
                            echo "<tr>";
                            echo "<td>" . $row['id'] . "</td>";
                            echo "<td>" . $row['kasir_id'] . "</td>";
                            echo "<td><span class='badge $badge_class'>" . strtoupper($row['jenis']) . "</span></td>";
                            echo "<td>" . $row['sumber'] . "</td>";
                            echo "<td>Rp " . number_format($row['jumlah'], 0, ',', '.') . "</td>";
                            echo "<td>" . $row['tanggal'] . "</td>";
                            echo "</tr>";
                        }
                        echo "</table>";
                    } else {
                        echo "<div class='info'>📝 Belum ada data kas</div>";
                    }
                } else {
                    echo "<div class='error'>❌ Tabel 'kas' tidak ditemukan!</div>";
                }
                
                echo "</div>";
            }
        }
        
        // ==============================================
        // 5. CEK FILE SAVE_KAS.PHP
        // ==============================================
        echo "<div class='test-section'>";
        echo "<h2>5️⃣ Cek File save_kas.php</h2>";
        
        $save_kas_path = __DIR__ . '/save_kas.php';
        echo "<strong>Path yang dicek:</strong> <code>$save_kas_path</code><br>";
        
        if (file_exists($save_kas_path)) {
            echo "<div class='success'>✅ File save_kas.php ditemukan di folder yang benar</div>";
            echo "<div class='info'>💡 Ukuran file: " . filesize($save_kas_path) . " bytes</div>";
        } else {
            echo "<div class='error'>❌ File save_kas.php tidak ditemukan</div>";
            echo "<div class='warning'>⚠️ Pastikan file ada di: <code>" . dirname($save_kas_path) . "/</code></div>";
        }
        echo "</div>";
        
        // ==============================================
        // 6. TEST FORM MANUAL
        // ==============================================
        echo "<div class='test-section'>";
        echo "<h2>6️⃣ Test Manual Submit Kas</h2>";
        
        if (isset($_SESSION['user_session']) && $_SESSION['user_session']['role'] === 'kasir') {
            ?>
        <p style="margin-bottom: 20px;">Gunakan form di bawah untuk test submit kas masuk secara manual:</p>

        <form id="testForm">
            <label>Jumlah (Rp):</label>
            <input type="number" name="jumlah" value="50000" min="1" required>

            <label>Keterangan:</label>
            <textarea name="keterangan" rows="3" required>Test kas masuk dari diagnostic tool</textarea>

            <button type="submit" class="btn">🧪 Test Submit Kas Masuk</button>
        </form>

        <div id="result" style="margin-top:25px;"></div>

        <script>
        document.getElementById('testForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            const resultDiv = document.getElementById('result');
            resultDiv.innerHTML = '<div class="info">⏳ Mengirim request ke save_kas.php...</div>';

            const formData = new FormData(this);
            formData.append('jenis', 'masuk');

            try {
                const response = await fetch('save_kas.php', {
                    method: 'POST',
                    body: formData
                });

                const text = await response.text();

                let html = `
                        <h3 style="margin-top: 20px; color: #0a6b4e;">📡 Response Detail:</h3>
                        <div class="info">
                            <strong>HTTP Status:</strong> ${response.status} ${response.statusText}<br>
                            <strong>Content-Type:</strong> ${response.headers.get('content-type')}
                        </div>
                        <h4 style="color: #475569; margin-top: 15px;">Raw Response:</h4>
                        <pre>${text.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</pre>
                    `;

                try {
                    const json = JSON.parse(text);
                    if (json.success) {
                        html += '<div class="success">✅ SUCCESS: ' + json.message + '</div>';
                        if (json.data) {
                            html += '<pre>' + JSON.stringify(json.data, null, 2) + '</pre>';
                        }
                    } else {
                        html += '<div class="error">❌ ERROR: ' + json.message + '</div>';
                        if (json.code) {
                            html += '<div class="warning">⚠️ Error Code: ' + json.code + '</div>';
                        }
                    }
                } catch (e) {
                    html += '<div class="error">❌ Response bukan JSON valid! Parse error: ' + e.message +
                        '</div>';
                    html +=
                        '<div class="warning">⚠️ Kemungkinan ada output lain sebelum json_encode() atau error PHP</div>';
                }

                resultDiv.innerHTML = html;
            } catch (err) {
                resultDiv.innerHTML = '<div class="error">❌ Fetch Error: ' + err.message + '</div>';
            }
        });
        </script>

        <?php
        } else {
            echo "<div class='warning'>⚠️ Anda harus login sebagai kasir untuk test form ini</div>";
        }
        
        echo "</div>";
        
        // ==============================================
        // 7. INFORMASI SERVER
        // ==============================================
        echo "<div class='test-section'>";
        echo "<h2>7️⃣ Informasi Server</h2>";
        echo "<table>";
        echo "<tr><td><strong>Document Root</strong></td><td><code>" . $_SERVER['DOCUMENT_ROOT'] . "</code></td></tr>";
        echo "<tr><td><strong>Current File</strong></td><td><code>" . __FILE__ . "</code></td></tr>";
        echo "<tr><td><strong>Current Directory</strong></td><td><code>" . __DIR__ . "</code></td></tr>";
        echo "<tr><td><strong>PHP Version</strong></td><td><code>" . phpversion() . "</code></td></tr>";
        echo "<tr><td><strong>Server Software</strong></td><td><code>" . $_SERVER['SERVER_SOFTWARE'] . "</code></td></tr>";
        echo "</table>";
        echo "</div>";
        
        // ==============================================
        // KESIMPULAN
        // ==============================================
        echo "<div class='test-section' style='background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); border-color: #059669;'>";
        echo "<h2 style='color: #059669;'>📋 Kesimpulan & Rekomendasi</h2>";
        echo "<div class='info' style='background: white;'>";
        echo "<strong>Yang harus dipastikan sebelum submit kas:</strong><br><br>";
        echo "1. ✅ Session 'user_session' dengan role 'kasir' harus ada<br>";
        echo "2. ✅ File save_kas.php harus ada di folder ajax/<br>";
        echo "3. ✅ Path database.php harus benar<br>";
        echo "4. ✅ Tabel 'kas' harus sudah dibuat<br>";
        echo "5. ✅ Koneksi database harus aktif<br>";
        echo "6. ✅ Kasir harus punya sesi aktif (status = 'buka')<br>";
        echo "</div>";
        echo "</div>";
        ?>

        <div style="text-align:center; margin-top:30px;">
            <a href="../opening.php" class="btn" style="text-decoration: none; display: inline-block;">🏠 Kembali ke
                Dashboard</a>
        </div>
    </div>
</body>

</html>