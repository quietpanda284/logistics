<?php
// manage_sites.php

$db = new Database();
$conn = $db->getConnection();

// All sites with vehicle counts
$sqlSites = "SELECT s.*, COUNT(v.vehicle_id) as vehicle_count 
             FROM sites s 
             LEFT JOIN vehicles v ON s.site_id = v.home_site_id 
             GROUP BY s.site_id 
             ORDER BY s.site_name ASC";
$sites = $conn->query($sqlSites)->fetchAll();

// Determine selected site (first or via ?id)
$selectedId = isset($_GET['id']) ? (int)$_GET['id'] : (isset($sites[0]['site_id']) ? (int)$sites[0]['site_id'] : null);

// Fetch selected site info
$selectedSite = null;
if ($selectedId) {
    $stmt = $conn->prepare("SELECT * FROM sites WHERE site_id = :id");
    $stmt->execute([':id' => $selectedId]);
    $selectedSite = $stmt->fetch();
}

// Vehicle count for selected site
$selectedVehicleCount = 0;
if ($selectedId) {
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM vehicles WHERE home_site_id = :id");
    $stmt->execute([':id' => $selectedId]);
    $selectedVehicleCount = (int) $stmt->fetchColumn();
}

// Vehicles for selected site with type/status
$vehicles = [];
if ($selectedId) {
    $stmt = $conn->prepare("
        SELECT v.*, vt.type_name 
        FROM vehicles v
        JOIN vehicle_types vt ON v.type_id = vt.type_id
        WHERE v.home_site_id = :id
        ORDER BY v.vehicle_id ASC
    ");
    $stmt->execute([':id' => $selectedId]);
    $vehicles = $stmt->fetchAll();
}

// Simple garage capacity (static demo)
$garageCapacity = 15;
$garageUsed = $selectedVehicleCount;
$garagePercent = $garageCapacity > 0 ? round(($garageUsed / $garageCapacity) * 100) : 0;

// Google Maps API key
$mapsApiKey = 'AIzaSyDgDVDrMPmHeo9OOGzRgHbu-jFVA9gNWxc';
?>

<div class="container-fluid site-mgmt-page">
    <!-- Select Site -->
    <div class="card site-select-card">
        <div class="card-body">
            <h5 class="text-white mb-3">Select Site</h5>
            <div class="site-select-grid">
                <?php foreach ($sites as $site): 
                    $isActive = ($site['site_id'] == $selectedId);
                ?>
                    <a href="index.php?page=manage_sites&id=<?php echo $site['site_id']; ?>" class="site-pill <?php echo $isActive ? 'active' : ''; ?>">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-map-marker-alt"></i>
                            <div>
                                <div class="site-pill-title"><?php echo htmlspecialchars($site['site_name']); ?></div>
                                <div class="site-pill-sub"><?php echo htmlspecialchars($site['address']); ?></div>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Site Information -->
        <div class="col-lg-8">
            <div class="card site-info-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Site Information</h5>
                    <?php if ($selectedSite): ?>
                        <?php if ($currentUser): ?>
                            <a class="edit-link" href="index.php?page=edit_site&id=<?php echo $selectedSite['site_id']; ?>">
                                <i class="fas fa-pen"></i> Edit
                            </a>
                        <?php else: ?>
                            <span class="edit-link text-secondary" style="cursor: not-allowed;" onclick="alert('Please login first to edit sites.'); window.location.href='index.php?page=login';">
                                <i class="fas fa-pen"></i> Edit
                            </span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if ($selectedSite): ?>
                        <div class="mb-3">
                            <label class="form-label text-secondary">Site Name</label>
                            <div class="info-field"><?php echo htmlspecialchars($selectedSite['site_name']); ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-secondary">Full Address</label>
                            <div class="info-field"><?php echo htmlspecialchars($selectedSite['address']); ?></div>
                        </div>
                        <div class="mb-1">
                            <label class="form-label text-secondary">Contact Phone</label>
                            <div class="info-field"><?php echo htmlspecialchars($selectedSite['contact_phone']); ?></div>
                        </div>
                    <?php else: ?>
                        <div class="text-secondary">No site selected.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Fleet Allocation -->
        <div class="col-lg-4">
            <div class="card fleet-card h-100">
                <div class="card-header">
                    <h5 class="mb-0">Fleet Allocation</h5>
                </div>
                <div class="card-body fleet-list">
                    <?php if (count($vehicles) === 0): ?>
                        <div class="text-secondary text-center py-3">No vehicles assigned.</div>
                    <?php else: ?>
                        <?php foreach ($vehicles as $v): 
                            $statusClass = 'status-pill pending';
                            if ($v['current_status'] === 'Available') $statusClass = 'status-pill available';
                            if ($v['current_status'] === 'On Job') $statusClass = 'status-pill inuse';
                            if ($v['current_status'] === 'Maintenance') $statusClass = 'status-pill maintenance';
                        ?>
                            <div class="fleet-item">
                                <div>
                                    <div class="fleet-title"><?php echo htmlspecialchars($v['registration_plate']); ?></div>
                                    <div class="fleet-sub"><?php echo htmlspecialchars($v['type_name']); ?></div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="<?php echo $statusClass; ?>">
                                        <?php echo $v['current_status'] === 'On Job' ? 'In Use' : $v['current_status']; ?>
                                    </span>
                                    <?php if ($currentUser): ?>
                                        <a href="index.php?page=edit_site&id=<?php echo $selectedId; ?>" class="edit-vehicle"><i class="fas fa-pen"></i></a>
                                    <?php else: ?>
                                        <span class="edit-vehicle text-secondary" style="cursor: not-allowed;" onclick="alert('Please login first to edit vehicles.'); window.location.href='index.php?page=login';"><i class="fas fa-pen"></i></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <!-- Location Map (placeholder) -->
        <div class="col-lg-8">
            <div class="card map-card">
                <div class="card-header">
                    <h5 class="mb-0">Location Map</h5>
                </div>
                <div class="card-body map-body">
                    <div id="siteMap" class="gm-map-container"></div>
                    <?php if (!$mapsApiKey): ?>
                        <div class="map-fallback text-secondary small mt-2">Set GOOGLE_MAPS_API_KEY to display the live map.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Garage Capacity -->
        <div class="col-lg-4">
            <div class="card capacity-card h-100">
                <div class="card-header">
                    <h5 class="mb-0">Garage Capacity</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-secondary">Current Occupancy</span>
                        <span class="text-white"><?php echo $garageUsed; ?> / <?php echo $garageCapacity; ?></span>
                    </div>
                    <div class="progress capacity-progress mb-2">
                        <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo min($garagePercent, 100); ?>%;" aria-valuenow="<?php echo $garagePercent; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div class="text-center text-secondary small"><?php echo $garagePercent; ?>% Full</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($mapsApiKey): ?>
<script>
    const selectedSiteData = <?php echo json_encode($selectedSite); ?>;
    function initSiteMap() {
        const mapEl = document.getElementById('siteMap');
        if (!mapEl) return;

        const defaultCenter = { lat: 54.5, lng: -2.5 };
        const map = new google.maps.Map(mapEl, {
            center: defaultCenter,
            zoom: 6,
            mapId: '4504f8b37365c3d0',
        });

        if (selectedSiteData && selectedSiteData.latitude && selectedSiteData.longitude) {
            const lat = parseFloat(selectedSiteData.latitude);
            const lng = parseFloat(selectedSiteData.longitude);
            if (!isNaN(lat) && !isNaN(lng)) {
                const pos = { lat, lng };
                const marker = new google.maps.Marker({
                    position: pos,
                    map,
                    title: selectedSiteData.site_name
                });
                const info = new google.maps.InfoWindow({
                    content: `<div><strong>${selectedSiteData.site_name}</strong><br>${selectedSiteData.address}</div>`
                });
                marker.addListener('click', () => info.open({ anchor: marker, map }));
                map.setCenter(pos);
                map.setZoom(12);
            }
        }
    }
</script>
<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo urlencode($mapsApiKey); ?>&callback=initSiteMap" async defer></script>
<?php endif; ?>