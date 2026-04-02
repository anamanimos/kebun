<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Laporan Jurnal TaniSync</title>
  <style>
    body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 11px; color: #333; }
    h1 { font-size: 18px; margin-bottom: 4px; color: #16a34a; }
    .subtitle { font-size: 11px; color: #666; margin-bottom: 16px; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    th { background: #22c55e; color: #fff; padding: 8px 6px; font-size: 10px; text-transform: uppercase; text-align: left; }
    td { padding: 7px 6px; border-bottom: 1px solid #e5e7eb; font-size: 10px; }
    tr:nth-child(even) { background: #f9fafb; }
    .text-right { text-align: right; }
    .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; }
    .badge-success { background: #d1fae5; color: #059669; }
    .badge-warning { background: #fef3c7; color: #d97706; }
    .footer { margin-top: 20px; font-size: 9px; color: #999; text-align: center; }
  </style>
</head>
<body>
  <h1>📋 Laporan Jurnal Harian</h1>
  <div class="subtitle">TaniSync — Dicetak pada <?= date('d/m/Y H:i'); ?></div>

  <table>
    <thead>
      <tr>
        <th>No</th>
        <th>Tanggal</th>
        <th>Pegawai</th>
        <th>Kebun</th>
        <th>Kegiatan</th>
        <th>Jam</th>
        <th class="text-right">Gaji</th>
        <th class="text-right">Bonus</th>
        <th class="text-right">Total</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php $no = 1; $grandTotal = 0; foreach ($jurnal as $j): ?>
        <?php $total = $j->gaji + $j->bonus; $grandTotal += $total; ?>
        <tr>
          <td><?= $no++; ?></td>
          <td><?= date('d/m/Y', strtotime($j->tanggal)); ?></td>
          <td><?= htmlspecialchars($j->nama_pegawai); ?></td>
          <td><?= htmlspecialchars($j->nama_kebun); ?></td>
          <td><?= htmlspecialchars($j->nama_kegiatan); ?></td>
          <td><?= substr($j->jam_mulai, 0, 5) . '-' . substr($j->jam_selesai, 0, 5); ?></td>
          <td class="text-right">Rp <?= number_format($j->gaji, 0, ',', '.'); ?></td>
          <td class="text-right">Rp <?= number_format($j->bonus, 0, ',', '.'); ?></td>
          <td class="text-right"><strong>Rp <?= number_format($total, 0, ',', '.'); ?></strong></td>
          <td>
            <span class="badge <?= $j->status_pembayaran === 'Sudah Dibayar' ? 'badge-success' : 'badge-warning'; ?>">
              <?= $j->status_pembayaran; ?>
            </span>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr>
        <td colspan="8" class="text-right"><strong>GRAND TOTAL</strong></td>
        <td class="text-right"><strong>Rp <?= number_format($grandTotal, 0, ',', '.'); ?></strong></td>
        <td></td>
      </tr>
    </tfoot>
  </table>

  <div class="footer">
    Dokumen ini digenerate otomatis oleh TaniSync &copy; <?= date('Y'); ?>
  </div>
</body>
</html>
