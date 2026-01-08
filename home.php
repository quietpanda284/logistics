<?php
// views/home.php

$db = new Database();
$conn = $db->getConnection();

// --- 1. GET METRICS (Dynamic Data) ---

// Count Total Active Jobs (Pending + In Transit)
$stmt = $conn->query("SELECT COUNT(*) as count FROM jobs WHERE job_status IN ('Pending', 'In Transit')");
$active_jobs = $stmt->fetch()['count'];

// Count Available Vehicles and Total Vehicles
$stmt = $conn->query("SELECT COUNT(*) as count FROM vehicles WHERE current_status = 'Available'");
$avail_vehicles = $stmt->fetch()['count'];
$stmt = $conn->query("SELECT COUNT(*) as count FROM vehicles");
$total_vehicles = $stmt->fetch()['count'];

// Count Hazardous Consignments (Active jobs with hazardous goods)
$stmt = $conn->query("
    SELECT COUNT(*) as count 
    FROM jobs j
    JOIN goods g ON j.good_id = g.good_id
    WHERE g.is_hazardous = 1 AND j.job_status != 'Completed' AND j.job_status != 'Cancelled'
");
$haz_count = $stmt->fetch()['count'];

// Count Pending Deadlines (Jobs with deadline in the future and status not completed)
$stmt = $conn->query("
    SELECT COUNT(*) as count 
    FROM jobs 
    WHERE deadline_date >= CURDATE() 
    AND job_status != 'Completed' 
    AND job_status != 'Cancelled'
");
$pending_deadlines = $stmt->fetch()['count'];

// --- 2. GET RECENT ACTIVITY ---
$stmt = $conn->query("
    SELECT j.job_id, g.name as good_name, g.is_hazardous,
           s1.site_name as pickup, s2.site_name as dropoff, 
           j.deadline_date, j.job_status, j.start_date
    FROM jobs j
    JOIN goods g ON j.good_id = g.good_id
    JOIN sites s1 ON j.pickup_site_id = s1.site_id
    JOIN sites s2 ON j.dropoff_site_id = s2.site_id
    ORDER BY j.created_at DESC LIMIT 5
");
$recent_jobs = $stmt->fetchAll();

// --- 3. GET SITES FOR MAP ---
// include latitude / longitude for Google Maps
$stmt = $conn->query("SELECT site_id, site_name, address, latitude, longitude FROM sites");
$sites = $stmt->fetchAll();

// Google Maps API key
$mapsApiKey = 'AIzaSyDgDVDrMPmHeo9OOGzRgHbu-jFVA9gNWxc';
?>

<div class="container-fluid">
    
    <div class="row g-4 mb-4">
        
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card metric-card h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="metric-label text-secondary mb-1">Total Active Jobs</div>
                        <div class="metric-value"><?php echo $active_jobs; ?></div>
                    </div>
                    <div class="metric-icon">
                        <i class="fas fa-box"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card metric-card h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="metric-label text-secondary mb-1">Available Vehicles</div>
                        <div class="metric-value"><?php echo $avail_vehicles; ?>/<?php echo $total_vehicles; ?></div>
                    </div>
                    <div class="metric-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card metric-card h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="metric-label text-secondary mb-1">Hazardous Consignments</div>
                        <div class="metric-value"><?php echo $haz_count; ?></div>
                    </div>
                    <div class="metric-icon hazardous">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card metric-card h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="metric-label text-secondary mb-1">Pending Deadlines</div>
                        <div class="metric-value deadline-value"><?php echo $pending_deadlines; ?></div>
                    </div>
                    <div class="metric-icon deadline">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <div class="card">
                <div class="card-header border-0 pb-0 pt-4 px-4 bg-transparent">
                    <h5 class="mb-0">Recent Activity</h5>
                </div>
                <div class="card-body px-4 pt-3 pb-4">
                    <div class="recent-activity-list d-flex flex-column gap-3">
                        <?php if (count($recent_jobs) > 0): ?>
                            <?php foreach($recent_jobs as $job): ?>
                                <?php
                                    // Calculate progress and bar color to match spec
                                    $progress = 0;
                                    $barColor = 'bg-secondary'; // default grey

                                    if ($job['job_status'] === 'Completed') {
                                        $progress = 100;
                                        $barColor = 'bg-success';
                                    } elseif ($job['job_status'] === 'Pending') {
                                        $progress = 5; // tiny sliver
                                        $barColor = 'bg-secondary';
                                    } else {
                                        // "In Transit" – calculate based on time
                                        $start = strtotime($job['start_date']);
                                        $end   = strtotime($job['deadline_date']);
                                        $now   = time();

                                        if ($end > $start) {
                                            $total_duration = $end - $start;
                                            $elapsed = $now - $start;
                                            $progress = round(($elapsed / $total_duration) * 100);
                                        }

                                        // Safety clamps
                                        if ($progress < 5)  $progress = 5;   // minimum 5%
                                        if ($progress > 90) $progress = 90;  // cap at 90% until completed

                                        $barColor = 'bg-primary'; // active blue

                                        // If overdue, show red
                                        if ($now > $end) {
                                            $barColor = 'bg-danger';
                                        }
                                    }
                                    
                                    // Make styling decisions based on status
                                    $statusBadgeClass = 'bg-warning text-dark';
                                    if ($job['job_status'] == 'In Transit') $statusBadgeClass = 'bg-primary text-white';
                                    if ($job['job_status'] == 'Completed') $statusBadgeClass = 'bg-success text-white';
                                ?>

                                <div class="job-card p-3 rounded-3" style="background-color: #243045;"> <!-- Custom dark background for item -->
                                    <!-- Header: ID, Hazardous, Status -->
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bold text-white">JOB-<?php echo str_pad($job['job_id'], 3, '0', STR_PAD_LEFT); ?></span>
                                            <?php if($job['is_hazardous'] == 1): ?>
                                                <span class="badge bg-warning text-dark small-badge">Hazardous</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="dropdown">
                                            <button class="btn btn-sm dropdown-toggle status-dropdown <?php echo $statusBadgeClass; ?>" 
                                                    type="button" 
                                                    id="statusDropdown<?php echo $job['job_id']; ?>" 
                                                    data-bs-toggle="dropdown" 
                                                    aria-expanded="false"
                                                    style="border: none; background: transparent;">
                                                <i class="fas fa-edit me-1"></i><?php echo $job['job_status']; ?>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-dark" aria-labelledby="statusDropdown<?php echo $job['job_id']; ?>">
                                                <li><a class="dropdown-item" href="#" onclick="updateJobStatus(<?php echo $job['job_id']; ?>, 'Pending')">Pending</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="updateJobStatus(<?php echo $job['job_id']; ?>, 'In Transit')">In Transit</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="updateJobStatus(<?php echo $job['job_id']; ?>, 'Completed')">Completed</a></li>
                                                <li><a class="dropdown-item" href="#" onclick="updateJobStatus(<?php echo $job['job_id']; ?>, 'Cancelled')">Cancelled</a></li>
                                            </ul>
                                        </div>
                                    </div>
                                    
                                    <!-- Route -->
                                    <div class="text-secondary mb-3 small">
                                        <?php echo htmlspecialchars($job['pickup']); ?> &rarr; <?php echo htmlspecialchars($job['dropoff']); ?>
                                    </div>
                                    
                                    <!-- Progress -->
                                    <div class="d-flex justify-content-between text-secondary small mb-1">
                                        <span>Progress</span>
                                        <span><?php echo (int)$progress; ?>%</span>
                                    </div>
                                    <div class="progress" style="height: 6px; background-color: #334155;">
                                        <div class="progress-bar <?php echo $barColor; ?>" 
                                             role="progressbar" 
                                             style="width: <?php echo $progress; ?>%" 
                                             aria-valuenow="<?php echo $progress; ?>" 
                                             aria-valuemin="0" 
                                             aria-valuemax="100">
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-5 text-secondary">
                                <i class="fas fa-box-open fa-3x mb-3 d-block opacity-25"></i>
                                No recent jobs found.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-12 col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">UK Depot Locations</h5>
                </div>
                <div class="card-body">
                    <div id="depotMap" class="gm-map-container"></div>
                    <?php if (!$mapsApiKey): ?>
                        <div class="map-fallback text-secondary small mt-2">
                            Set GOOGLE_MAPS_API_KEY to display the live map.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($mapsApiKey): ?>
<script>
    const depotSites = <?php echo json_encode($sites); ?>;
    function initDepotMap() {
        const mapEl = document.getElementById('depotMap');
        if (!mapEl) return;
        const map = new google.maps.Map(mapEl, {
            center: { lat: 54.5, lng: -2.5 },
            zoom: 6,
            mapId: '4504f8b37365c3d0',
        });

        const bounds = new google.maps.LatLngBounds();
        let hasMarker = false;

        depotSites.forEach(site => {
            const lat = parseFloat(site.latitude);
            const lng = parseFloat(site.longitude);
            if (!isNaN(lat) && !isNaN(lng)) {
                const pos = { lat, lng };
                const marker = new google.maps.Marker({
                    position: pos,
                    map,
                    title: site.site_name
                });
                const info = new google.maps.InfoWindow({
                    content: `<div><strong>${site.site_name}</strong><br>${site.address}</div>`
                });
                marker.addListener('click', () => info.open({ anchor: marker, map }));
                bounds.extend(pos);
                hasMarker = true;
            }
        });

        if (hasMarker) {
            map.fitBounds(bounds);
        }
    }

    // Function to update job status
    function updateJobStatus(jobId, newStatus) {
        // Show loading state
        const dropdownButton = document.querySelector(`#statusDropdown${jobId}`);
        const originalText = dropdownButton.innerHTML;
        dropdownButton.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Updating...';
        dropdownButton.disabled = true;

        // Send AJAX request
        fetch('update_job_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `job_id=${jobId}&status=${encodeURIComponent(newStatus)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update the button appearance
                dropdownButton.innerHTML = `<i class="fas fa-edit me-1"></i>${newStatus}`;
                
                // Update button classes based on status
                dropdownButton.className = 'btn btn-sm dropdown-toggle status-dropdown ';
                if (newStatus === 'Pending') dropdownButton.className += 'bg-warning text-dark';
                if (newStatus === 'In Transit') dropdownButton.className += 'bg-primary text-white';
                if (newStatus === 'Completed') dropdownButton.className += 'bg-success text-white';
                if (newStatus === 'Cancelled') dropdownButton.className += 'bg-danger text-white';
                
                // Close dropdown
                const dropdown = bootstrap.Dropdown.getInstance(dropdownButton);
                if (dropdown) dropdown.hide();
                
                // Show success message (optional)
                console.log('Job status updated successfully');
            } else {
                // Show error
                alert('Error: ' + (data.error || 'Failed to update status'));
                dropdownButton.innerHTML = originalText;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error updating job status');
            dropdownButton.innerHTML = originalText;
        })
        .finally(() => {
            dropdownButton.disabled = false;
        });
    }
</script>
<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo urlencode($mapsApiKey); ?>&callback=initDepotMap" async defer></script>
<?php endif; ?>