<?php
// search_jobs.php

// Fetch sites for the dropdown filter
$db = new Database();
$conn = $db->getConnection();
$sites = $conn->query("SELECT * FROM sites ORDER BY site_name ASC")->fetchAll();
$initialQuery = isset($_GET['q']) ? trim($_GET['q']) : '';
?>

<div class="container-fluid search-layout">
    <div class="row g-4">
        
        <!-- Filters -->
        <div class="col-12 col-lg-4 col-xl-3">
            <div class="card filters-card">
                <div class="card-header">
                    <h5 class="mb-0">Filters</h5>
                </div>
                <div class="card-body">
                    <form id="filterForm" class="filter-list">

                        <!-- Date Range -->
                        <div class="filter-item collapsible open" data-target="#dateRangeBody">
                            <div class="filter-title">
                                <span>Date Range</span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="filter-body show" id="dateRangeBody">
                                <label class="filter-sub-label">From</label>
                                <input type="date" class="form-control filter-control mb-2" id="dateFrom" placeholder="mm/dd/yyyy">
                                <label class="filter-sub-label">To</label>
                                <input type="date" class="form-control filter-control" id="dateTo" placeholder="mm/dd/yyyy">
                            </div>
                        </div>

                        <!-- Status -->
                        <div class="filter-item collapsible open" data-target="#statusBody">
                            <div class="filter-title">
                                <span>Status</span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="filter-body show" id="statusBody">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" value="Pending" id="statusPending" checked>
                                    <label class="form-check-label" for="statusPending">Pending</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" value="In Transit" id="statusTransit" checked>
                                    <label class="form-check-label" for="statusTransit">In Transit</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="Completed" id="statusCompleted">
                                    <label class="form-check-label" for="statusCompleted">Completed</label>
                                </div>
                            </div>
                        </div>

                        <!-- Cargo Type -->
                        <div class="filter-item collapsible open" data-target="#cargoBody">
                            <div class="filter-title">
                                <span>Cargo Type</span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="filter-body show" id="cargoBody">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="hazardOnly">
                                    <label class="form-check-label" for="hazardOnly">Hazardous Only</label>
                                </div>
                            </div>
                        </div>

                        <!-- Location -->
                        <div class="filter-item collapsible open" data-target="#locationBody">
                            <div class="filter-title">
                                <span>Location</span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="filter-body show" id="locationBody">
                                <select class="form-select filter-select" id="siteFilter">
                                    <option value="">Any Location</option>
                                    <?php foreach ($sites as $site): ?>
                                        <option value="<?php echo $site['site_id']; ?>">
                                            <?php echo htmlspecialchars($site['site_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="d-grid mt-2">
                            <button type="button" class="btn btn-secondary clear-filters-btn" onclick="resetFilters()">
                                Clear Filters
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Results -->
        <div class="col-12 col-lg-8 col-xl-9">
            <div class="card results-card">
                <div class="card-header results-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="mb-0">Search Results <span id="resultCount" class="text-secondary"></span></h5>
                        <div id="loadingSpinner" class="spinner-border spinner-border-sm text-primary d-none" role="status"></div>
                    </div>
                    <div class="sort-control d-flex align-items-center gap-2">
                        <span class="text-secondary small">Sort by:</span>
                        <select class="form-select sort-select" id="sortSelect">
                            <option value="deadline_asc">Deadline (Soonest)</option>
                            <option value="deadline_desc">Deadline (Latest)</option>
                        </select>
                        <i class="fas fa-exchange-alt text-secondary"></i>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="results-table">
                        <div class="results-head align-items-center">
                            <div>Job ID</div>
                            <div>Description</div>
                            <div class="text-center">Weight (kg)</div>
                            <div>Route</div>
                            <div class="text-center">Deadline</div>
                            <div class="text-center">Status</div>
                        </div>
                        <div id="resultsBody" class="results-body"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // 1. Load all data on page load
    fetchJobs();

    // 2. Listen for changes on ANY filter input
    $('.form-check-input, #siteFilter, #dateFrom, #dateTo, #sortSelect').on('change', function() {
        fetchJobs();
    });

    // collapsible handlers
    $('.filter-item.collapsible .filter-title').on('click', function() {
        const parent = $(this).closest('.filter-item');
        const target = parent.data('target');
        $(target).toggleClass('show');
        parent.toggleClass('open');
    });
});

function fetchJobs() {
    // Show spinner
    $('#loadingSpinner').removeClass('d-none');

    // Collect Data
    // gather statuses
    var statuses = [];
    $('.form-check-input[type="checkbox"][id^="status"]:checked').each(function() {
        statuses.push($(this).val());
    });

    var filters = {
        status: statuses.join(','),
        site_id: $('#siteFilter').val(),
        hazardous: $('#hazardOnly').is(':checked') ? '1' : '',
        date_from: $('#dateFrom').val(),
        date_to: $('#dateTo').val(),
        sort: $('#sortSelect').val(),
        q: $('#qSearch').val()
    };

    // AJAX Call
    $.ajax({
        url: 'index.php?page=api_search', // Points to our router
        type: 'GET',
        data: filters,
        dataType: 'json',
        success: function(data) {
            var html = '';
            var count = data.length || 0;
            $('#resultCount').text('(' + count + ')');
            
            if (count === 0) {
                html = '<div class="no-results text-secondary text-center py-4">No consignments found matching criteria.</div>';
            } else {
                // Loop through JSON data and build row layout
                $.each(data, function(index, job) {
                    // Badge Logic
                    var statusClass = 'status-pill pending';
                    if(job.job_status === 'In Transit') statusClass = 'status-pill transit';
                    if(job.job_status === 'Completed') statusClass = 'status-pill completed';

                    var hazBadge = job.is_hazardous == 1 
                        ? '<span class="hazard-pill">Hazardous</span>' 
                        : '';

                    html += '<div class="result-row">';
                    html += '  <div class="result-cell job-id">JOB-' + String(job.job_id).padStart(3, "0") + '</div>';
                    html += '  <div class="result-cell description">' + job.good_name + ' ' + hazBadge + '</div>';
                    html += '  <div class="result-cell weight text-center">' + job.weight_kg + '</div>';
                    html += '  <div class="result-cell route"><div class="text-secondary small">' + job.pickup_name + ' &rarr; ' + job.dropoff_name + '</div></div>';
                    html += '  <div class="result-cell deadline text-center">' + job.deadline_date + '</div>';
                    html += '  <div class="result-cell status text-center"><span class="' + statusClass + '">' + job.job_status + '</span></div>';
                    html += '</div>';
                });
            }

            // Update list
            $('#resultsBody').html(html);
            $('#loadingSpinner').addClass('d-none');
        },
        error: function(xhr, status, error) {
            console.error("Error fetching data:", error);
            $('#resultsBody').html('<tr><td colspan="6" class="text-danger text-center">Error loading data. Check console.</td></tr>');
        }
    });
}

function resetFilters() {
    $('#filterForm')[0].reset();
    // default checked pending & transit
    $('#statusPending, #statusTransit').prop('checked', true);
    $('#statusCompleted').prop('checked', false);
    $('#hazardOnly').prop('checked', false);
    fetchJobs();
}
</script>