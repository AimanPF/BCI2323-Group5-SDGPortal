<?php
include '../includes/header.php';

// Community Drop-Off & Distribution Hubs (Pekan & Kuantan, Pahang)
$locations = [
    [
        "name" => "UMPSA Pekan Campus Food Pantry",
        "lat" => 3.5437,
        "lng" => 103.4289,
        "address" => "Universiti Malaysia Pahang Al-Sultan Abdullah, 26600 Pekan, Pahang",
        "hours" => "Mon - Fri: 8:30 AM - 5:00 PM",
        "status" => "Open - Accepting Dry Food & Hygiene Kits"
    ],
    [
        "name" => "Bandar Pekan Community Aid Center",
        "lat" => 3.4926,
        "lng" => 103.3896,
        "address" => "Jalan Sultan Abdullah, 26600 Pekan, Pahang",
        "hours" => "Daily: 9:00 AM - 6:00 PM",
        "status" => "Open - High Need for Rice & Cooking Oil"
    ],
    [
        "name" => "Kuantan Urban Food Bank Hub",
        "lat" => 3.8077,
        "lng" => 103.3260,
        "address" => "Jalan Mahkota, 25000 Kuantan, Pahang",
        "hours" => "Tue - Sun: 10:00 AM - 7:00 PM",
        "status" => "Open - Distribution & Cold Storage Available"
    ]
];
?>

<!-- Leaflet CSS (OpenStreetMap External API) -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold text-success mb-1">Donation Drop-Off & Aid Centers Map</h3>
        <p class="text-muted mb-0">Locate nearby SDG 2 community pantries using OpenStreetMap & Leaflet API.</p>
    </div>
    <span class="badge bg-success">External API #1: Leaflet / OpenStreetMap</span>
</div>

<!-- API Error Handling Alert (Hidden unless API fails to load) -->
<div id="mapErrorAlert" class="alert alert-danger d-none" role="alert">
    <strong>Map API Unavailable:</strong> Unable to load interactive map tiles from OpenStreetMap. Please check your internet connection or use the address directory below.
</div>

<div class="row g-4">
    <!-- Interactive Map Container -->
    <div class="col-lg-8">
        <div class="card p-2">
            <div id="dropoffMap" style="height: 430px; width: 100%; border-radius: 8px; background-color: #e9ecef;"></div>
        </div>
    </div>

    <!-- Interactive Location Cards -->
    <div class="col-lg-4">
        <div class="card p-3 h-100">
            <h5 class="fw-bold text-success mb-3">Drop-Off Hubs (Click to Zoom)</h5>
            <div class="list-group">
                <?php foreach ($locations as $index => $loc): ?>
                    <button type="button" class="list-group-item list-group-item-action" onclick="focusLocation(<?php echo $loc['lat']; ?>, <?php echo $loc['lng']; ?>, <?php echo $index; ?>)">
                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($loc['name']); ?></div>
                        <small class="text-muted d-block"><?php echo htmlspecialchars($loc['address']); ?></small>
                        <small class="text-success fw-semibold"><?php echo htmlspecialchars($loc['hours']); ?></small>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

<script>
const locations = <?php echo json_encode($locations); ?>;
let map;
let markers = [];

document.addEventListener("DOMContentLoaded", function () {
    const errorBox = document.getElementById("mapErrorAlert");

    // Verify Leaflet API loaded properly
    if (typeof L === "undefined") {
        errorBox.classList.remove("d-none");
        return;
    }

    try {
        // Center map between Pekan and Kuantan
        map = L.map("dropoffMap").setView([3.6500, 103.3800], 10);

        const tileLayer = L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        });

        // Handle tile loading failures gracefully
        tileLayer.on("tileerror", function () {
            errorBox.classList.remove("d-none");
        });

        tileLayer.addTo(map);

        // Plot markers from PHP location array
        locations.forEach((loc) => {
            const marker = L.marker([loc.lat, loc.lng]).addTo(map);
            marker.bindPopup(`
                <strong>${loc.name}</strong><br>
                <small>${loc.address}</small><br>
                <span class="badge bg-success mt-1">${loc.status}</span>
            `);
            markers.push(marker);
        });
    } catch (err) {
        errorBox.classList.remove("d-none");
        console.error("Map initialization failed:", err);
    }
});

function focusLocation(lat, lng, index) {
    if (map && markers[index]) {
        map.setView([lat, lng], 15);
        markers[index].openPopup();
    }
}
</script>

<?php include '../includes/footer.php'; ?>