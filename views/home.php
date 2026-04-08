<?php
require_once '../config.php';
// Featured vehicles (limit 3)
$vehicles = $pdo->query("SELECT v.*, l.name AS location_name FROM vehicles v LEFT JOIN locations l ON v.location_id = l.id ORDER BY v.created_at DESC LIMIT 3")->fetchAll();
// Locations (limit 3)
$locations = $pdo->query("SELECT * FROM locations ORDER BY name LIMIT 3")->fetchAll();
?>
<!-- Hero Section -->
<section class="py-5 hero-section" style="background: linear-gradient(135deg, rgba(79, 70, 229, 0.8), rgba(6, 182, 212, 0.8)), url('https://images.unsplash.com/photo-1506905925346-21bda4d32df4?auto=format&fit=crop&w=1500&q=80') center/cover no-repeat; min-height: 60vh;">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 text-white">
                <h1 class="display-4 fw-bold mb-3">Let the journey begin</h1>
                <p class="lead mb-4">Get the best prices on premium vehicles in top locations.</p>
            </div>
            <div class="col-lg-6">
                <div class="bg-white rounded-4 shadow p-4">
                    <form action="/views/vehicles.php" method="get">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-6">
                                <label class="form-label">Pickup Location</label>
                                <input type="text" class="form-control" name="pickup_location" placeholder="Where are you going?">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Pickup Date</label>
                                <input type="date" class="form-control" name="pickup_date">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Return Date</label>
                                <input type="date" class="form-control" name="return_date">
                            </div>
                            <div class="col-12 mt-3">
                                <button type="submit" class="btn btn-primary w-100 py-2">Search Vehicles</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Vehicles -->
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-5 fw-bold">Featured Vehicles</h2>
        <div class="row">
            <?php if (count($vehicles) === 0): ?>
                <div class="col-12 text-center text-muted">No vehicles available yet.</div>
            <?php else: ?>
                <?php foreach ($vehicles as $v): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 shadow-sm border-0" style="border-radius:18px;">
                            <div class="text-center p-3 bg-white" style="border-radius:18px 18px 0 0;">
                                <?php
                                $img = $pdo->prepare("SELECT image_path FROM vehicle_images WHERE vehicle_id = ? LIMIT 1");
                                $img->execute([$v['id']]);
                                $img_path = $img->fetchColumn();
                                ?>
                                <img src="<?= $img_path ? '/uploads/vehicles/' . htmlspecialchars($img_path) : 'https://via.placeholder.com/320x180?text=No+Image' ?>" class="img-fluid" alt="<?= htmlspecialchars($v['name']) ?>" style="height: 180px; object-fit: contain;">
                            </div>
                            <div class="card-body">
                                <h5 class="card-title fw-bold text-dark mb-1"><?= htmlspecialchars($v['name']) ?></h5>
                                <div class="mb-2 text-secondary small">Type: <?= htmlspecialchars(ucfirst($v['type'])) ?> | Location: <?= htmlspecialchars($v['location_name'] ?? '-') ?></div>
                                <div class="fw-bold mb-2" style="color:#4f46e5;">KES <?= number_format($v['price_per_day'],2) ?> / day</div>
                                <a href="/views/vehicle_details.php?id=<?= $v['id'] ?>" class="btn btn-outline-primary w-100">View Details</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Locations Section -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center mb-5 fw-bold">Our Locations</h2>
        <div class="row">
            <?php if (count($locations) === 0): ?>
                <div class="col-12 text-center text-muted">No locations available yet.</div>
            <?php else: ?>
                <?php foreach ($locations as $loc): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100 shadow-sm border-0" style="border-radius:18px;">
                            <div class="card-body">
                                <h5 class="card-title fw-bold text-dark mb-1"><?= htmlspecialchars($loc['name']) ?></h5>
                                <div class="mb-2 text-secondary small">Address: <?= htmlspecialchars($loc['address']) ?></div>
                                <?php if ($loc['map_url']): ?>
                                    <iframe src="<?= htmlspecialchars($loc['map_url']) ?>" width="100%" height="180" style="border:0;border-radius:12px;" allowfullscreen="" loading="lazy"></iframe>
                                <?php else: ?>
                                    <div class="text-muted small">No map available</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php include 'partials/footer.php'; ?> 