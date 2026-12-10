
// ==========================================
// 1. INISIALISASI PETA
// ==========================================

const map = L.map("map", {
    center: [-7.896, 110.345],
    zoom: 12
});


// ==========================================
// 2. BASEMAP OPENSTREETMAP
// ==========================================

const osm = L.tileLayer(
    "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
    {
        maxZoom: 19,
        attribution: "&copy; OpenStreetMap contributors"
    }
).addTo(map);


// ==========================================
// 3. KONFIGURASI GEOSERVER
// ==========================================

const geoserverURL =
    "http://localhost:8080/geoserver/pgweb/wms";


// ==========================================
// 4. LAYER BATAS ADMINISTRASI
// ==========================================

const layerBantul = L.tileLayer.wms(
    geoserverURL,
    {
        layers: "pgweb:Bantul_Admin_Kec",
        format: "image/png",
        transparent: true,
        version: "1.1.0"
    }
).addTo(map);


// ==========================================
// 5. LAYER INDUSTRI DARI GEOSERVER
// ==========================================

// Disediakan sebagai layer opsional.
// Titik utama pada peta diambil dari MySQL.

const layerIndustriWMS = L.tileLayer.wms(
    geoserverURL,
    {
        layers: "pgweb:industri_bantul",
        format: "image/png",
        transparent: true,
        version: "1.1.0"
    }
);


// ==========================================
// 6. MENAMPILKAN TITIK INDUSTRI MYSQL
// ==========================================

const dataIndustri = window.INDUSTRI_DATA || [];

const geojsonData = {
    type: "FeatureCollection",
    features: dataIndustri.map(function (item) {
        return {
            type: "Feature",
            properties: {
                id: item.id,
                nama: item.nama,
                jenis: item.jenis,
                latitude: item.latitude,
                longitude: item.longitude
            },
            geometry: {
                type: "Point",
                coordinates: [
                    Number(item.longitude),
                    Number(item.latitude)
                ]
            }
        };
    })
};


// ==========================================
// 7. SIMBOLISASI TITIK INDUSTRI
// ==========================================

const layerIndustriDB = L.geoJSON(
    geojsonData,
    {
        pointToLayer: function (feature, latlng) {
            return L.circleMarker(latlng, {
                radius: 7,
                fillColor: "#e53935",
                color: "#ffffff",
                weight: 1.5,
                opacity: 1,
                fillOpacity: 0.9
            });
        },

        onEachFeature: function (feature, layer) {
            const p = feature.properties;

            layer.bindPopup(`
                <div style="min-width:190px">
                    <b>${escapeHTML(p.nama)}</b>
                    <hr>
                    <b>Jenis:</b> ${escapeHTML(p.jenis)}<br>
                    <b>Latitude:</b> ${Number(p.latitude).toFixed(6)}<br>
                    <b>Longitude:</b> ${Number(p.longitude).toFixed(6)}
                </div>
            `);
        }
    }
).addTo(map);


// ==========================================
// 8. FUNGSI KEAMANAN TEKS POPUP
// ==========================================

function escapeHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, function (char) {
        return {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        }[char];
    });
}


// ==========================================
// 9. KONTROL LAYER
// ==========================================

const baseMaps = {
    "OpenStreetMap": osm
};

const overlayMaps = {
    "Batas Kecamatan Bantul": layerBantul,
    "Persebaran Industri (Database)": layerIndustriDB,
    "Persebaran Industri (GeoServer)": layerIndustriWMS
};

L.control.layers(
    baseMaps,
    overlayMaps,
    {
        collapsed: false,
        position: "topright"
    }
).addTo(map);


// ==========================================
// 10. CAKUPAN DATA
// ==========================================

if (dataIndustri.length > 0) {
    const bounds = layerIndustriDB.getBounds();

    if (bounds.isValid()) {
        map.fitBounds(bounds, {
            padding: [25, 25]
        });
    }
}


// ==========================================
// 11. SKALA PETA
// ==========================================

L.control.scale({
    position: "bottomleft",
    metric: true,
    imperial: false
}).addTo(map);


// ==========================================
// 12. INFORMASI KOORDINAT KLIK
// ==========================================

map.on("click", function (e) {
    L.popup()
        .setLatLng(e.latlng)
        .setContent(
            "<b>Koordinat Lokasi</b><br>" +
            "Latitude: " + e.latlng.lat.toFixed(6) + "<br>" +
            "Longitude: " + e.latlng.lng.toFixed(6)
        )
        .openOn(map);
});


// ==========================================
// 13. PEMANTAUAN GEOSERVER
// ==========================================

layerBantul.on("tileerror", function (error) {
    console.error("WMS batas administrasi gagal:", error);
});

layerIndustriWMS.on("tileerror", function (error) {
    console.error("WMS industri gagal:", error);
});

console.log("Jumlah titik industri:", dataIndustri.length);
