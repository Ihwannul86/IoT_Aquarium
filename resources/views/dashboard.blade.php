<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>IoT Aquarium Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-900 text-gray-100">
<div class="min-h-screen p-6">
    <h1 class="text-3xl font-bold mb-6 text-center">🐟 IoT Aquarium Monitoring System</h1>

    <!-- Remote Control Panel -->
    <div class="bg-gradient-to-r from-purple-600 to-blue-600 p-6 rounded-lg mb-6 shadow-xl">
        <h2 class="text-xl font-bold mb-4 flex items-center">
            <span class="mr-2">🎮</span> Remote Control
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <button onclick="sendCommand('buzzer_on')"
                class="bg-green-500 hover:bg-green-600 text-white font-bold py-3 px-6 rounded-lg transition transform hover:scale-105">
                🔊 Aktifkan Buzzer
            </button>
            <button onclick="sendCommand('buzzer_off')"
                class="bg-red-500 hover:bg-red-600 text-white font-bold py-3 px-6 rounded-lg transition transform hover:scale-105">
                🔇 Matikan Buzzer
            </button>
            <button onclick="openThresholdModal()"
                class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 px-6 rounded-lg transition transform hover:scale-105">
                ⚙️ Set Threshold
            </button>
        </div>
        <div id="commandStatus" class="mt-4 text-center text-sm"></div>
    </div>

    <!-- Status Cards -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
        <div class="bg-gray-800 p-4 rounded-lg shadow-lg">
            <h2 class="font-semibold mb-2 flex items-center">
                <span class="mr-2">📊</span> Status Terbaru
            </h2>
            <p id="statusText" class="text-lg mb-3">Menunggu data...</p>
            <div class="text-sm space-y-1">
                <p>🌡️ Suhu: <span id="lastTemp" class="font-bold">-</span> °C</p>
                <p>💧 TDS: <span id="lastTds" class="font-bold">-</span> ppm</p>
                <p>⏰ Waktu: <span id="lastTime" class="text-gray-400">-</span></p>
            </div>
        </div>

        <div class="bg-gray-800 p-4 rounded-lg shadow-lg">
            <h2 class="font-semibold mb-2">🌡️ Kondisi Suhu</h2>
            <ul class="text-sm space-y-1">
                <li>🔵 &lt; 30°C: Normal (LED Biru ON)</li>
                <li>🟠 ≥ 30°C: Panas (LED Oranye ON + Buzzer LOW)</li>
            </ul>
        </div>

        <div class="bg-gray-800 p-4 rounded-lg shadow-lg">
            <h2 class="font-semibold mb-2">💧 Kondisi Kualitas Air</h2>
            <ul class="text-sm space-y-1">
                <li>⚪ ≤ 200 ppm: Air OK (LED Putih ON)</li>
                <li>🔴 &gt; 200 ppm: Air Buruk (LED Merah + Buzzer HIGH)</li>
            </ul>
        </div>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-gray-800 p-4 rounded-lg shadow-lg">
            <h2 class="font-semibold mb-3">📈 Grafik Suhu (°C)</h2>
            <canvas id="tempChart" height="150"></canvas>
        </div>
        <div class="bg-gray-800 p-4 rounded-lg shadow-lg">
            <h2 class="font-semibold mb-3">📈 Grafik TDS (ppm)</h2>
            <canvas id="tdsChart" height="150"></canvas>
        </div>
    </div>

    <!-- Data Table -->
    <div class="mt-6 bg-gray-800 p-4 rounded-lg shadow-lg">
        <h2 class="font-semibold mb-3">📋 History Data (20 Terakhir)</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-700">
                        <th class="text-left p-2">No</th>
                        <th class="text-left p-2">Waktu</th>
                        <th class="text-left p-2">Suhu (°C)</th>
                        <th class="text-left p-2">TDS (ppm)</th>
                        <th class="text-left p-2">Status</th>
                    </tr>
                </thead>
                <tbody id="historyTable">
                    <tr>
                        <td colspan="5" class="text-center p-4 text-gray-400">Loading data...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Threshold -->
<div id="thresholdModal" class="hidden fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50">
    <div class="bg-gray-800 p-6 rounded-lg max-w-md w-full">
        <h3 class="text-xl font-bold mb-4">⚙️ Set Threshold</h3>
        <div class="space-y-4">
            <div>
                <label class="block mb-2">🌡️ Suhu Maksimal (°C)</label>
                <input type="number" id="tempInput" value="30" class="w-full bg-gray-700 text-white p-2 rounded">
            </div>
            <div>
                <label class="block mb-2">💧 TDS Maksimal (ppm)</label>
                <input type="number" id="tdsInput" value="200" class="w-full bg-gray-700 text-white p-2 rounded">
            </div>
        </div>
        <div class="mt-6 flex gap-4">
            <button onclick="setThreshold()" class="flex-1 bg-blue-500 hover:bg-blue-600 text-white py-2 rounded">
                ✅ Set
            </button>
            <button onclick="closeThresholdModal()" class="flex-1 bg-gray-600 hover:bg-gray-700 text-white py-2 rounded">
                ❌ Cancel
            </button>
        </div>
    </div>
</div>

<script>
const tempCtx = document.getElementById('tempChart').getContext('2d');
const tdsCtx = document.getElementById('tdsChart').getContext('2d');

const tempChart = new Chart(tempCtx, {
    type: 'line',
    data: {
        labels: [],
        datasets: [{
            label: 'Suhu (°C)',
            data: [],
            borderColor: 'rgb(59, 130, 246)',
            backgroundColor: 'rgba(59, 130, 246, 0.2)',
            tension: 0.3,
            pointRadius: 3,
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
            y: {
                beginAtZero: false,
                grid: { color: 'rgba(255, 255, 255, 0.1)' },
                ticks: { color: 'rgba(255, 255, 255, 0.8)' }
            },
            x: {
                grid: { color: 'rgba(255, 255, 255, 0.1)' },
                ticks: { color: 'rgba(255, 255, 255, 0.8)' }
            }
        },
        plugins: {
            legend: { labels: { color: 'rgba(255, 255, 255, 0.8)' } }
        },
        animation: { duration: 300 }
    }
});

const tdsChart = new Chart(tdsCtx, {
    type: 'line',
    data: {
        labels: [],
        datasets: [{
            label: 'TDS (ppm)',
            data: [],
            borderColor: 'rgb(248, 113, 113)',
            backgroundColor: 'rgba(248, 113, 113, 0.2)',
            tension: 0.3,
            pointRadius: 3,
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: 'rgba(255, 255, 255, 0.1)' },
                ticks: { color: 'rgba(255, 255, 255, 0.8)' }
            },
            x: {
                grid: { color: 'rgba(255, 255, 255, 0.1)' },
                ticks: { color: 'rgba(255, 255, 255, 0.8)' }
            }
        },
        plugins: {
            legend: { labels: { color: 'rgba(255, 255, 255, 0.8)' } }
        },
        animation: { duration: 300 }
    }
});

function addData(chart, label, value) {
    chart.data.labels.push(label);
    chart.data.datasets[0].data.push(value);
    const maxPoints = 50;
    if (chart.data.labels.length > maxPoints) {
        chart.data.labels.shift();
        chart.data.datasets[0].data.shift();
    }
    chart.update('none');
}

function updateHistoryTable(logs) {
    const tbody = document.getElementById('historyTable');
    if (logs.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center p-4 text-gray-400">Belum ada data</td></tr>';
        return;
    }

    const last20 = logs.slice(-20);
    tbody.innerHTML = last20.map((item, index) => {
        const time = new Date(item.created_at).toLocaleString('id-ID');
        return `
            <tr class="border-b border-gray-700 hover:bg-gray-700">
                <td class="p-2">${index + 1}</td>
                <td class="p-2">${time}</td>
                <td class="p-2">${parseFloat(item.temperature).toFixed(2)}</td>
                <td class="p-2">${item.tds}</td>
                <td class="p-2">${item.status}</td>
            </tr>
        `;
    }).join('');
}

function updateStatusUI(item) {
    document.getElementById('statusText').textContent = item.status;
    document.getElementById('lastTemp').textContent = parseFloat(item.temperature).toFixed(2);
    document.getElementById('lastTds').textContent = item.tds;
    document.getElementById('lastTime').textContent = new Date(item.created_at).toLocaleString('id-ID');
}

async function loadHistory() {
    try {
        const res = await fetch('/api/history');
        const logs = await res.json();

        if (logs.length > 0) {
            // Load ke grafik
            logs.forEach(item => {
                const timeLabel = new Date(item.created_at).toLocaleTimeString('id-ID');
                addData(tempChart, timeLabel, item.temperature);
                addData(tdsChart, timeLabel, item.tds);
            });

            // Update status dengan data terakhir
            updateStatusUI(logs[logs.length - 1]);

            // Update tabel
            updateHistoryTable(logs);
        }
    } catch (e) {
        console.error('Gagal load history', e);
    }
}

function pollData() {
    setInterval(async () => {
        try {
            const res = await fetch('/api/history');
            const logs = await res.json();

            if (logs.length > 0) {
                const latestItem = logs[logs.length - 1];
                const timeLabel = new Date(latestItem.created_at).toLocaleTimeString('id-ID');

                // Update grafik
                addData(tempChart, timeLabel, latestItem.temperature);
                addData(tdsChart, timeLabel, latestItem.tds);

                // Update status
                updateStatusUI(latestItem);

                // Update tabel
                updateHistoryTable(logs);
            }
        } catch (e) {
            console.error('Error polling data', e);
        }
    }, 3000); // Update setiap 3 detik
}

// Remote Control Functions
async function sendCommand(command, params = {}) {
    const statusDiv = document.getElementById('commandStatus');
    statusDiv.textContent = '⏳ Sending command...';

    try {
        const res = await fetch('/api/command', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ command, params })
        });

        const data = await res.json();
        if (data.success) {
            statusDiv.textContent = '✅ Command sent successfully!';
            setTimeout(() => statusDiv.textContent = '', 3000);
        }
    } catch (e) {
        statusDiv.textContent = '❌ Failed to send command';
        console.error(e);
    }
}

function openThresholdModal() {
    document.getElementById('thresholdModal').classList.remove('hidden');
}

function closeThresholdModal() {
    document.getElementById('thresholdModal').classList.add('hidden');
}

function setThreshold() {
    const temp = parseFloat(document.getElementById('tempInput').value);
    const tds = parseInt(document.getElementById('tdsInput').value);

    sendCommand('set_threshold', { temp, tds });
    closeThresholdModal();
}

// Initialize
loadHistory().then(() => {
    pollData(); // Mulai polling data
});
</script>
</body>
</html>
