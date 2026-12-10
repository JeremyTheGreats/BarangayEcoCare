<?php
require_once __DIR__ . '/config/db.php'; // Adjust path to your mysqli $conn file

$sql = "SELECT barangay_id, barangay_name, zone_label FROM barangays ORDER BY barangay_id ASC";
$result = $conn->query($sql);

$puroks = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $puroks[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BarangayEcoCare - Purok QR Codes</title>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #0b0f19;
      color: #f8fafc;
      margin: 0;
      padding: 24px;
    }
    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 12px;
    }
    .btn-print {
      background: #22c55e;
      color: #052e16;
      border: none;
      padding: 10px 18px;
      font-weight: bold;
      border-radius: 8px;
      cursor: pointer;
    }
    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
      gap: 20px;
    }
    .card {
      background: #111827;
      border: 1px solid #1f2937;
      border-radius: 12px;
      padding: 18px;
      text-align: center;
    }
    .qr-box {
      background: #ffffff;
      padding: 12px;
      border-radius: 8px;
      display: inline-block;
      margin: 10px 0;
    }
    .zone-badge {
      display: inline-block;
      font-size: 12px;
      background: #1e293b;
      color: #93c5fd;
      padding: 4px 10px;
      border-radius: 999px;
      margin-bottom: 6px;
    }
    .purok-title {
      font-size: 16px;
      font-weight: bold;
      margin: 6px 0 4px;
    }
    .qr-code-text {
      font-size: 12px;
      color: #94a3b8;
      font-family: monospace;
    }
    @media print {
      body { background: #ffffff; color: #000000; }
      .btn-print { display: none; }
      .card { background: #ffffff; border: 1px solid #cbd5e1; break-inside: avoid; }
      .zone-badge { background: #e2e8f0; color: #0f172a; }
      .qr-code-text { color: #334155; }
    }
  </style>
</head>
<body>

  <div class="header">
    <div>
      <h1 style="margin:0;">Purok QR Code Directory</h1>
      <p style="margin:4px 0 0; color:#94a3b8;">Scan any QR code to log collection or verify purok checkpoint</p>
    </div>
    <button class="btn-print" onclick="window.print()">Print / Save as PDF</button>
  </div>

  <div class="grid">
    <?php foreach ($puroks as $purok): 
      $id = (int)$purok['barangay_id'];
      $name = htmlspecialchars($purok['barangay_name'], ENT_QUOTES, 'UTF-8');
      $zone = htmlspecialchars($purok['zone_label'] ?? '', ENT_QUOTES, 'UTF-8');
      // Value encoded inside the QR code:
      $qrPayload = "PUROK:" . $id;
    ?>
      <div class="card">
        <?php if ($zone !== ''): ?>
          <span class="zone-badge"><?= $zone ?></span>
        <?php endif; ?>
        <div class="purok-title"><?= $name ?></div>
        <div class="qr-box" id="qr-<?= $id ?>" data-payload="<?= htmlspecialchars($qrPayload, ENT_QUOTES, 'UTF-8') ?>"></div>
        <div class="qr-code-text">ID: <?= $id ?> | Payload: <?= $qrPayload ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <script>
    document.querySelectorAll(".qr-box").forEach((box) => {
      const payload = box.dataset.payload;
      new QRCode(box, {
        text: payload,
        width: 160,
        height: 160,
        colorDark: "#000000",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.M
      });
    });
  </script>

</body>
</html>