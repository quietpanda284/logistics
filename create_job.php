<?php
// create_job.php

// 1. HANDLE FORM SUBMISSION
$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if user is logged in
    if (!$currentUser) {
        $message = "<div class='alert alert-warning'><i class='fas fa-exclamation-triangle me-2'></i>Please <a href='index.php?page=login' class='alert-link'>login</a> first to create a consignment.</div>";
    } else {
        try {
            $db = new Database();
            $conn = $db->getConnection();

        // Collect and Sanitize Input
        $good_id = $_POST['good_id'];
        $quantity = $_POST['quantity'];
        $pickup = $_POST['pickup_site_id'];
        $dropoff = $_POST['dropoff_site_id'];
        $start = $_POST['start_date'];
        $deadline = $_POST['deadline_date'];

        // Basic Validation (Server-Side)
        if ($pickup == $dropoff) {
            $message = "<div class='alert alert-danger'>Error: Pickup and Drop-off sites cannot be the same.</div>";
        } elseif ($start > $deadline) {
            $message = "<div class='alert alert-danger'>Error: Start date cannot be after the deadline.</div>";
        } else {
            // Insert into Database
            $sql = "INSERT INTO jobs (good_id, quantity, pickup_site_id, dropoff_site_id, start_date, deadline_date, job_status) 
                    VALUES (:good, :qty, :pickup, :dropoff, :start, :deadline, 'Pending')";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':good' => $good_id,
                ':qty' => $quantity,
                ':pickup' => $pickup,
                ':dropoff' => $dropoff,
                ':start' => $start,
                ':deadline' => $deadline
            ]);

            $message = "<div class='alert alert-success'>Success! Consignment created. <a href='index.php?page=home'>View Dashboard</a></div>";
            }
        } catch (PDOException $e) {
            $message = "<div class='alert alert-danger'>Database Error: " . $e->getMessage() . "</div>";
        }
    }
}

// 2. FETCH DATA FOR DROPDOWNS (Dynamic Information)
$db = new Database();
$conn = $db->getConnection();

// Get Goods (Catalog)
$goods = $conn->query("SELECT * FROM goods ORDER BY name ASC")->fetchAll();

// Get Sites
$sites = $conn->query("SELECT * FROM sites ORDER BY site_name ASC")->fetchAll();
?>

<div class="container-fluid create-job-page">
    <div class="row justify-content-center">
        <div class="col-12 col-xxl-10 col-xl-10">
            
            <?php echo $message; ?>

            <div class="card create-job-card border-0">
                <div class="card-body p-5">
                    
                    <h4 class="mb-4 text-white fw-semibold">Create New Consignment</h4>
                    
                    <form action="index.php?page=create_job" method="POST" id="createJobForm">
                        
                        <!-- THE GOOD -->
                        <div class="form-section">
                            <h5 class="section-title">The Good</h5>
                            
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Select Good Type</label>
                                    <select name="good_id" id="goodSelect" class="form-select" required>
                                        <option value="" selected disabled>Choose a good type</option>
                                        <?php foreach ($goods as $good): ?>
                                            <option value="<?php echo $good['good_id']; ?>" 
                                                    data-haz="<?php echo $good['is_hazardous']; ?>"
                                                    data-weight="<?php echo $good['weight_per_unit_kg']; ?>"
                                                    data-size="<?php echo $good['size_per_unit_m3']; ?>">
                                                <?php echo htmlspecialchars($good['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Quantity</label>
                                    <input type="number" name="quantity" id="quantityInput" class="form-control" placeholder="Enter quantity" min="1" required>
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Total Weight (kg)</label>
                                    <input type="text" id="totalWeight" class="form-control muted-input" value="0" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Total Size (m³)</label>
                                    <input type="text" id="totalSize" class="form-control muted-input" value="0.0" readonly>
                                </div>
                            </div>

                            <div class="hazard-card">
                                <div>
                                    <div class="fw-semibold text-white mb-1">Hazardous Cargo</div>
                                    <div class="text-secondary small">Mark if this cargo contains hazardous materials</div>
                                </div>
                                <div class="form-check form-switch ms-3">
                                    <input class="form-check-input" type="checkbox" id="hazSwitch" disabled>
                                </div>
                            </div>
                        </div>

                        <!-- THE ROUTE -->
                        <div class="form-section">
                            <h5 class="section-title">The Route</h5>
                            
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Pickup Site</label>
                                    <select name="pickup_site_id" class="form-select" required>
                                        <option value="" selected disabled>Select pickup location</option>
                                        <?php foreach ($sites as $site): echo "<option value='{$site['site_id']}'>{$site['site_name']}</option>"; endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Drop-off Site</label>
                                    <select name="dropoff_site_id" class="form-select" required>
                                        <option value="" selected disabled>Select drop-off location</option>
                                        <?php foreach ($sites as $site): echo "<option value='{$site['site_id']}'>{$site['site_name']}</option>"; endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Start Date</label>
                                    <input type="date" name="start_date" class="form-control" required style="color-scheme: dark;">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Deadline</label>
                                    <input type="date" name="deadline_date" class="form-control" required style="color-scheme: dark;">
                                </div>
                            </div>
                        </div>

                        <!-- ASSIGNMENT -->
                        <div class="form-section mb-0">
                            <h5 class="section-title">Assignment</h5>
                            
                            <div class="row">
                                <div class="col-12">
                                    <label class="form-label">Recommended Vehicle</label>
                                    <select name="vehicle_id_placeholder" class="form-select">
                                        <option value="" selected disabled>Choose a vehicle</option>
                                        <!-- Logic to fetch vehicles could be added here, leaving static for now as per previous code -->
                                        <option value="1">Ford Transit (Van) - Available</option>
                                        <option value="2">Mercedes Sprinter (Van) - Available</option>
                                        <option value="3">Volvo FH16 (HGV) - Available</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-3 mt-4">
                            <a href="index.php?page=home" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Create Job</button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const goodSelect = document.getElementById('goodSelect');
    const hazSwitch = document.getElementById('hazSwitch');
    const quantityInput = document.getElementById('quantityInput');
    const totalWeightInput = document.getElementById('totalWeight');
    const totalSizeInput = document.getElementById('totalSize');

    function updateCalculations() {
        const option = goodSelect.options[goodSelect.selectedIndex];
        
        // Update Hazardous Switch
        if (option && option.value) {
            const isHaz = option.getAttribute('data-haz') === '1';
            hazSwitch.checked = isHaz;
        } else {
            hazSwitch.checked = false;
        }

        // Update Total Weight
        const weightPerUnit = option && option.value ? parseFloat(option.getAttribute('data-weight')) : 0;
        const qty = parseFloat(quantityInput.value) || 0;
        if(qty > 0) {
           totalWeightInput.value = (weightPerUnit * qty).toFixed(0); 
        } else {
            totalWeightInput.value = "0";
        }

        // Update Total Size
        const sizePerUnit = option && option.value ? parseFloat(option.getAttribute('data-size')) : 0;
        if(qty > 0) {
            totalSizeInput.value = (sizePerUnit * qty).toFixed(1);
        } else {
            totalSizeInput.value = "0.0";
        }
    }

    goodSelect.addEventListener('change', updateCalculations);
    quantityInput.addEventListener('input', updateCalculations);

    // Prevent form submission if user is not logged in
    const createJobForm = document.getElementById('createJobForm');
    const isLoggedIn = <?php echo $currentUser ? 'true' : 'false'; ?>;
    
    if (createJobForm && !isLoggedIn) {
        createJobForm.addEventListener('submit', function(e) {
            e.preventDefault();
            alert('Please login first to create a consignment.');
            window.location.href = 'index.php?page=login';
            return false;
        });
    }
</script>