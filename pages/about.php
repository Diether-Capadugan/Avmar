<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$pageTitle = 'About Us';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-heading">
    <div><p class="eyebrow">OUR STORY</p><h1>About AVmar Bakery</h1></div>
</div>

<div class="panel" style="padding: 40px;">
    <h2 style="margin-bottom: 16px;">Baked with Passion</h2>
    <p class="muted" style="line-height: 1.6; margin-bottom: 24px;">
        AVmar Bakery started as a small home kitchen experiment and grew into the neighborhood's favorite spot for fresh bread and celebration cakes. We believe in using only the finest ingredients—real butter, premium chocolate, and locally sourced flour.
    </p>
    
    <h2 style="margin-bottom: 16px;">Visit Us</h2>
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px;">
        <div style="background: rgba(255,255,255,0.4); padding: 20px; border-radius: 16px;">
            <strong>Store Hours</strong>
            <p class="muted" style="margin-top: 8px;">Mon - Sat: 7:00 AM - 8:00 PM<br>Sunday: 8:00 AM - 5:00 PM</p>
        </div>
        <div style="background: rgba(255,255,255,0.4); padding: 20px; border-radius: 16px;">
            <strong>Pickup Location</strong>
            <p class="muted" style="margin-top: 8px;">123 Baker Street, Breadtown City<br>(Beside the central park)</p>
        </div>
    </div>
    
    <h2 style="margin-bottom: 16px;">Delivery Areas</h2>
    <p class="muted">We currently deliver to nearby barangays for a flat fee of ₱50.00. If you are unsure if you are within our delivery zone, please contact us.</p>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
