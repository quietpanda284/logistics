<?php
// edit_site.php

$db = new Database();
$conn = $db->getConnection();
$message = "";

// 1. GET THE SITE ID
$site_id = isset($_GET['id']) ? $_GET['id'] : 0;

// 2. HANDLE FORM SUBMISSIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if user is logged in
    if (!$currentUser) {
        $message = "<div class='alert alert-warning'><i class='fas fa-exclamation-triangle me-2'></i>Please <a href='index.php?page=login' class='alert-link'>login</a> first to perform this action.</div>";
    } else {
        // A. Update Site Details
        if (isset($_POST['update_site'])) {
        $name = $_POST['site_name'];
        $addr = $_POST['address'];
        $phone = $_POST['contact_phone'];
        $lat = $_POST['latitude'] ?? null;
        $lng = $_POST['longitude'] ?? null;
        
        $sql = "UPDATE sites SET site_name=?, address=?, contact_phone=?, latitude=?, longitude=? WHERE site_id=?";
        $stmt = $conn->prepare($sql);
        if ($stmt->execute([$name, $addr, $phone, $lat, $lng, $site_id])) {
            $message = "<div class='alert alert-success'>Site details updated successfully.</div>";
        }
    }
    
    // B. Reassign Vehicle (Move to another site)
    if (isset($_POST['reassign_vehicle'])) {
        $veh_id = $_POST['vehicle_id'];
        $new_home = $_POST['new_home_id'];
        
        $sql = "UPDATE vehicles SET home_site_id=? WHERE vehicle_id=?";
        $stmt = $conn->prepare($sql);
        if ($stmt->execute([$new_home, $veh_id])) {
            $message = "<div class='alert alert-success'>Vehicle moved successfully.</div>";
        }
    }

    // C. Add New Site
    if (isset($_POST['add_site'])) {
        $name = $_POST['new_site_name'];
        $addr = $_POST['new_address'];
        $phone = $_POST['new_contact_phone'];
        $lat = $_POST['new_latitude'] ?? null;
        $lng = $_POST['new_longitude'] ?? null;

        if (!empty($name) && !empty($addr) && !empty($lat) && !empty($lng)) {
            $sql = "INSERT INTO sites (site_name, address, contact_phone, latitude, longitude) VALUES (?,?,?,?,?)";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$name, $addr, $phone, $lat, $lng])) {
                $newId = $conn->lastInsertId();
                header("Location: index.php?page=edit_site&id=" . $newId);
                exit;
            }
        } else {
            $message = "<div class='alert alert-danger'>Please provide name, address, and pick a location on the map.</div>";
        }
    }
    }
}

// 3. FETCH DATA
// Get Site Details
$stmt = $conn->prepare("SELECT * FROM sites WHERE site_id = ?");
$stmt->execute([$site_id]);
$site = $stmt->fetch();

if (!$site) {
    echo "<div class='alert alert-danger'>Site not found.</div>";
    exit; // Stop execution if ID is invalid
}

// Get Vehicles at this Site
$stmt = $conn->prepare("
    SELECT v.*, vt.type_name, vt.max_weight_kg 
    FROM vehicles v 
    JOIN vehicle_types vt ON v.type_id = vt.type_id 
    WHERE v.home_site_id = ?
");
$stmt->execute([$site_id]);
$vehicles = $stmt->fetchAll();

// Get ALL sites (for the reassign dropdown)
$all_sites = $conn->query("SELECT * FROM sites ORDER BY site_name ASC")->fetchAll();

// Google Maps API key
$mapsApiKey = getenv('GOOGLE_MAPS_API_KEY') ?: 'AIzaSyDgDVDrMPmHeo9OOGzRgHbu-jFVA9gNWxc';
?>

<div class="container-fluid">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php?page=manage_sites" class="text-decoration-none">Depots</a></li>
            <li class="breadcrumb-item active text-light" aria-current="page"><?php echo htmlspecialchars($site['site_name']); ?></li>
        </ol>
    </nav>

    <?php echo $message; ?>

    <div class="row">
        <div class="col-lg-5 mb-4">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-edit me-2"></i> Edit Details
                </div>
                <div class="card-body bg-dark text-light">
                    <form method="POST" id="updateSiteForm">
                        <input type="hidden" name="update_site" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label">Site Name</label>
                            <input type="text" name="site_name" class="form-control bg-dark text-light border-secondary" value="<?php echo htmlspecialchars($site['site_name']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control bg-dark text-light border-secondary" rows="3" required><?php echo htmlspecialchars($site['address']); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Contact Phone</label>
                            <input type="text" name="contact_phone" class="form-control bg-dark text-light border-secondary" value="<?php echo htmlspecialchars($site['contact_phone']); ?>">
                        </div>

                        <input type="hidden" id="edit_latitude" name="latitude" value="<?php echo htmlspecialchars($site['latitude']); ?>">
                        <input type="hidden" id="edit_longitude" name="longitude" value="<?php echo htmlspecialchars($site['longitude']); ?>">
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <div class="small text-secondary mb-1">Click on the map to set/update coordinates.</div>
                            <div class="d-flex gap-2 flex-wrap">
                                <div class="badge bg-secondary">Lat: <span id="editLatDisplay"><?php echo htmlspecialchars($site['latitude']); ?></span></div>
                                <div class="badge bg-secondary">Lng: <span id="editLngDisplay"><?php echo htmlspecialchars($site['longitude']); ?></span></div>
                            </div>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-success" <?php echo !$currentUser ? 'disabled' : ''; ?>>Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="card mt-3 shadow">
                <div class="card-body bg-dark p-0">
                    <div id="editSiteMap" style="height: 250px;"></div>
                    <?php if (!$mapsApiKey): ?>
                        <div class="p-3 text-center text-secondary">
                            <i class="fas fa-map-marked-alt fa-2x mb-2"></i><br>
                            Set API Key to view map
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($mapsApiKey): ?>
            <script>
                let editMap, editMarker, addMap, addMarker;
                function initEditMap() {
                    const mapEl = document.getElementById('editSiteMap');
                    if (mapEl) {
                        const lat = parseFloat("<?php echo $site['latitude']; ?>") || 54.5;
                        const lng = parseFloat("<?php echo $site['longitude']; ?>") || -2.5;
                        const siteName = "<?php echo htmlspecialchars($site['site_name']); ?>";

                        const pos = { lat: lat, lng: lng };
                        editMap = new google.maps.Map(mapEl, {
                            center: pos,
                            zoom: 12,
                            mapId: '4504f8b37365c3d0',
                            disableDefaultUI: true,
                            zoomControl: true
                        });
                        editMarker = new google.maps.Marker({
                            position: pos,
                            map: editMap,
                            title: siteName
                        });
                        editMap.addListener('click', (e) => {
                            setEditPosition(e.latLng);
                        });
                    }

                    const addMapEl = document.getElementById('addSiteMap');
                    if (addMapEl) {
                        const defaultPos = { lat: 54.5, lng: -2.5 };
                        addMap = new google.maps.Map(addMapEl, {
                            center: defaultPos,
                            zoom: 6,
                            mapId: '4504f8b37365c3d0',
                            disableDefaultUI: true,
                            zoomControl: true
                        });
                        addMap.addListener('click', (e) => {
                            setAddPosition(e.latLng);
                        });
                    }
                }

                function setEditPosition(latLng) {
                    if (!editMarker) {
                        editMarker = new google.maps.Marker({ map: editMap });
                    }
                    editMarker.setPosition(latLng);
                    editMap.panTo(latLng);
                    document.getElementById('edit_latitude').value = latLng.lat();
                    document.getElementById('edit_longitude').value = latLng.lng();
                    document.getElementById('editLatDisplay').textContent = latLng.lat().toFixed(6);
                    document.getElementById('editLngDisplay').textContent = latLng.lng().toFixed(6);
                }

                function setAddPosition(latLng) {
                    if (!addMarker) {
                        addMarker = new google.maps.Marker({ map: addMap });
                    }
                    addMarker.setPosition(latLng);
                    addMap.panTo(latLng);
                    document.getElementById('new_latitude').value = latLng.lat();
                    document.getElementById('new_longitude').value = latLng.lng();
                    document.getElementById('addLatDisplay').textContent = latLng.lat().toFixed(6);
                    document.getElementById('addLngDisplay').textContent = latLng.lng().toFixed(6);
                }
            </script>
            <script src="https://maps.googleapis.com/maps/api/js?key=<?php echo urlencode($mapsApiKey); ?>&callback=initEditMap" async defer></script>
            <?php endif; ?>
        </div>

        <div class="col-lg-7">
            <div class="card shadow">
                <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-truck-moving me-2"></i> Fleet Allocation</span>
                    <span class="badge bg-light text-dark"><?php echo count($vehicles); ?> Vehicles</span>
                </div>
                <div class="card-body bg-dark text-light p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Reg Plate</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Reassign To</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($vehicles) > 0): ?>
                                    <?php foreach ($vehicles as $veh): ?>
                                    <tr>
                                        <td class="fw-bold"><?php echo htmlspecialchars($veh['registration_plate']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($veh['type_name']); ?>
                                            <br><small class="text-muted">Max: <?php echo $veh['max_weight_kg']; ?>kg</small>
                                        </td>
                                        <td>
                                            <?php 
                                            $statusClass = 'bg-success';
                                            if ($veh['current_status'] == 'Maintenance') $statusClass = 'bg-danger';
                                            if ($veh['current_status'] == 'On Job') $statusClass = 'bg-warning text-dark';
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo $veh['current_status']; ?></span>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-flex gap-2 reassignVehicleForm">
                                                <input type="hidden" name="reassign_vehicle" value="1">
                                                <input type="hidden" name="vehicle_id" value="<?php echo $veh['vehicle_id']; ?>">
                                                
                                                <select name="new_home_id" class="form-select form-select-sm bg-dark text-light border-secondary" style="width: 130px;">
                                                    <?php foreach ($all_sites as $s): ?>
                                                        <option value="<?php echo $s['site_id']; ?>" <?php echo ($s['site_id'] == $site_id) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($s['site_name']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-outline-info" title="Move Vehicle" <?php echo !$currentUser ? 'disabled' : ''; ?>>
                                                    <i class="fas fa-exchange-alt"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center py-4 text-muted">No vehicles currently based at this depot.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add New Site -->
    <div class="row mt-4">
        <div class="col-lg-5 mb-4">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-plus-circle me-2"></i> Add New Site
                </div>
                <div class="card-body bg-dark text-light">
                    <form method="POST" id="addSiteForm">
                        <input type="hidden" name="add_site" value="1">
                        <div class="mb-3">
                            <label class="form-label">Site Name</label>
                            <input type="text" name="new_site_name" class="form-control bg-dark text-light border-secondary" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="new_address" class="form-control bg-dark text-light border-secondary" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contact Phone</label>
                            <input type="text" name="new_contact_phone" class="form-control bg-dark text-light border-secondary">
                        </div>

                        <input type="hidden" id="new_latitude" name="new_latitude">
                        <input type="hidden" id="new_longitude" name="new_longitude">
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <div class="small text-secondary mb-1">Click on the map to set coordinates.</div>
                            <div class="d-flex gap-2 flex-wrap">
                                <div class="badge bg-secondary">Lat: <span id="addLatDisplay">-</span></div>
                                <div class="badge bg-secondary">Lng: <span id="addLngDisplay">-</span></div>
                            </div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-success" <?php echo !$currentUser ? 'disabled' : ''; ?>>Add Site</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-7 mb-4">
            <div class="card shadow">
                <div class="card-body bg-dark p-0">
                    <div id="addSiteMap" style="height: 300px;"></div>
                    <?php if (!$mapsApiKey): ?>
                        <div class="p-3 text-center text-secondary">
                            <i class="fas fa-map-marked-alt fa-2x mb-2"></i><br>
                            Set API Key to view map
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Prevent form submission if user is not logged in
    const isLoggedIn = <?php echo $currentUser ? 'true' : 'false'; ?>;
    
    if (!isLoggedIn) {
        // Disable form inputs
        const updateSiteForm = document.getElementById('updateSiteForm');
        const addSiteForm = document.getElementById('addSiteForm');
        const reassignForms = document.querySelectorAll('.reassignVehicleForm');
        
        function disableForm(form) {
            if (form) {
                const formInputs = form.querySelectorAll('input, select, textarea, button[type="submit"]');
                formInputs.forEach(input => {
                    if (input.type !== 'submit') {
                        input.disabled = true;
                    }
                });
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    alert('Please login first to perform this action.');
                    window.location.href = 'index.php?page=login';
                    return false;
                });
            }
        }
        
        disableForm(updateSiteForm);
        disableForm(addSiteForm);
        reassignForms.forEach(form => disableForm(form));
    }
</script>