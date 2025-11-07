<?php
// Determine the current page
$current = basename($_SERVER['PHP_SELF']);
?>

<!-- 💰 Quick Fee Navigation Toolbar -->
<div class="card p-3 shadow-sm mb-4 bg-light border-0">
  <div class="d-flex flex-wrap justify-content-center gap-2 text-center">

    <a href="manage_fees.php"
       class="btn <?= ($current == 'manage_fees.php') ? 'btn-primary active' : 'btn-outline-primary'; ?>">
      🧾 Manage Fees
    </a>

    <a href="manage_master_fee.php"
       class="btn <?= ($current == 'manage_master_fee.php') ? 'btn-success active' : 'btn-outline-success'; ?>">
      💰 Manage Master Fee
    </a>

    <a href="record_fee_payment.php"
       class="btn <?= ($current == 'record_fee_payment.php') ? 'btn-secondary active' : 'btn-outline-secondary'; ?>">
      ✍️ Record Fee Payment
    </a>

    <a href="fee_report.php"
       class="btn <?= ($current == 'fee_report.php') ? 'btn-info active text-white' : 'btn-outline-info'; ?>">
      📈 Fee Report & Summary
    </a>

  </div>
</div>
