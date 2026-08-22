/*
 * ============================================================
 * FINAL YEAR PROJECT
 *
 * LIGHTWEIGHT RULE-BASED IOT BOTNET DETECTION
 * AND TRAFFIC MONITORING USING ESP32 GATEWAY
 *
 * DASHBOARD LIVE MONITOR
 * ============================================================
 */


// ============================================================
// SETTINGS
// ============================================================

const API_URL =
    'api/stats.php';

const REFRESH_INTERVAL =
    3000;


// ============================================================
// HELPER
// ============================================================

function getElement(id) {

    return document.getElementById(id);
}


function setText(id, value) {

    const element =
        getElement(id);

    if (!element) {

        return;
    }

    element.textContent =
        value;
}


// ============================================================
// BOOLEAN CONVERSION
// ============================================================
//
// PostgreSQL/PHP may return booleans as:
//
// true
// false
// "true"
// "false"
// "t"
// "f"
// 1
// 0
//
// Handle all common forms.
// ============================================================

function databaseBoolean(value) {

    return (
        value === true ||
        value === 1 ||
        value === '1' ||
        value === 'true' ||
        value === 'TRUE' ||
        value === 't' ||
        value === 'T'
    );
}


// ============================================================
// NUMBER FORMAT
// ============================================================

function numberValue(value) {

    const number =
        Number(value);

    if (
        Number.isNaN(number)
    ) {

        return 0;
    }

    return number;
}


// ============================================================
// BYTE FORMAT
// ============================================================

function formatBytes(bytes) {

    bytes =
        numberValue(bytes);

    if (bytes < 1024) {

        return (
            bytes +
            ' B'
        );
    }

    if (
        bytes <
        1024 * 1024
    ) {

        return (
            (
                bytes /
                1024
            ).toFixed(1) +
            ' KB'
        );
    }

    return (
        (
            bytes /
            1024 /
            1024
        ).toFixed(2) +
        ' MB'
    );
}


// ============================================================
// GATEWAY STATUS
// ============================================================

function updateGateway(gateway) {

    const statusElement =
        getElement(
            'gatewayStatus'
        );


    if (!gateway) {

        if (statusElement) {

            statusElement.textContent =
                'GATEWAY OFFLINE';

            statusElement.className =
                'status offline';
        }

        return;
    }


    const online =
        databaseBoolean(
            gateway.online
        );


    if (statusElement) {

        statusElement.textContent =
            online
                ? 'GATEWAY ONLINE'
                : 'GATEWAY OFFLINE';


        statusElement.className =
            online
                ? 'status online'
                : 'status offline';
    }


    // --------------------------------------------------------
    // Optional gateway information
    // --------------------------------------------------------

    setText(
        'gatewayIp',
        gateway.ip ||
        '--'
    );


    setText(
        'gatewayRssi',
        gateway.rssi !== null &&
        gateway.rssi !== undefined
            ? gateway.rssi + ' dBm'
            : '--'
    );


    setText(
        'gatewayHeap',
        gateway.free_heap
            ? formatBytes(
                gateway.free_heap
            )
            : '--'
    );


    let sdStatus =
        '--';


    if (
        gateway.sd_ok !== null &&
        gateway.sd_ok !== undefined
    ) {

        sdStatus =
            databaseBoolean(
                gateway.sd_ok
            )
                ? 'READY'
                : 'NOT AVAILABLE';
    }


    setText(
        'gatewaySd',
        sdStatus
    );
}


// ============================================================
// DEVICE STATUS
// ============================================================

function updateDevice(device) {

    const statusElement =
        getElement(
            'deviceStatus'
        );


    // --------------------------------------------------------
    // NO DEVICE
    // --------------------------------------------------------

    if (!device) {

        if (statusElement) {

            statusElement.textContent =
                'OFFLINE';

            statusElement.className =
                'device-status offline';
        }


        setText(
            'deviceId',
            'ESP8266-01'
        );

        setText(
            'deviceIp',
            '--'
        );

        setText(
            'deviceMac',
            '--'
        );

        setText(
            'temperature',
            '--'
        );

        setText(
            'humidity',
            '--'
        );

        return;
    }


    // --------------------------------------------------------
    // ONLINE STATE FROM POSTGRESQL
    // --------------------------------------------------------

    const online =
        databaseBoolean(
            device.online
        );


    if (statusElement) {

        statusElement.textContent =
            online
                ? 'ONLINE'
                : 'OFFLINE';


        statusElement.className =
            online
                ? 'device-status online'
                : 'device-status offline';
    }


    // --------------------------------------------------------
    // DEVICE ID
    // --------------------------------------------------------

    setText(
        'deviceId',
        device.device_id ||
        'ESP8266-01'
    );


    // --------------------------------------------------------
    // IP
    // --------------------------------------------------------

    setText(
        'deviceIp',
        device.ip ||
        '--'
    );


    // --------------------------------------------------------
    // MAC
    // --------------------------------------------------------

    setText(
        'deviceMac',
        device.mac ||
        '--'
    );


    // --------------------------------------------------------
    // TEMPERATURE
    // --------------------------------------------------------

    if (
        device.temperature !== null &&
        device.temperature !== undefined
    ) {

        setText(
            'temperature',
            numberValue(
                device.temperature
            ).toFixed(1) +
            ' °C'
        );

    }

    else {

        setText(
            'temperature',
            '--'
        );
    }


    // --------------------------------------------------------
    // HUMIDITY
    // --------------------------------------------------------

    if (
        device.humidity !== null &&
        device.humidity !== undefined
    ) {

        setText(
            'humidity',
            numberValue(
                device.humidity
            ).toFixed(1) +
            ' %'
        );

    }

    else {

        setText(
            'humidity',
            '--'
        );
    }


    // --------------------------------------------------------
    // REQUEST RATE
    // --------------------------------------------------------

    setText(
        'requestRate',
        numberValue(
            device.packet_rate
        ) +
        ' / 10 sec'
    );


    // --------------------------------------------------------
    // CONNECTION RATE
    // --------------------------------------------------------

    setText(
        'connectionRate',
        numberValue(
            device.connection_rate
        ) +
        ' / 10 sec'
    );


    // --------------------------------------------------------
    // TRAFFIC
    // --------------------------------------------------------

    setText(
        'trafficBytes',
        formatBytes(
            device.outbound_bytes
        )
    );
}


// ============================================================
// SECURITY STATUS
// ============================================================

function updateSecurityStatus(
    status
) {

    status =
        (
            status ||
            'NORMAL'
        ).toUpperCase();


    const element =
        getElement(
            'securityStatus'
        );


    if (!element) {

        return;
    }


    element.textContent =
        status;


    element.classList.remove(
        'normal',
        'warning',
        'critical'
    );


    switch (status) {

        case 'CRITICAL':

            element.classList.add(
                'critical'
            );

            break;


        case 'WARNING':

            element.classList.add(
                'warning'
            );

            break;


        default:

            element.classList.add(
                'normal'
            );

            break;
    }
}


// ============================================================
// SIMULATION MODE
// ============================================================

function updateSimulationMode(
    mode
) {

    mode =
        (
            mode ||
            'NORMAL'
        ).toUpperCase();


    setText(
        'simulationMode',
        mode
    );


    const element =
        getElement(
            'simulationMode'
        );


    if (!element) {

        return;
    }


    element.classList.remove(
        'normal',
        'warning',
        'critical'
    );


    if (
        mode ===
        'NORMAL'
    ) {

        element.classList.add(
            'normal'
        );

    }

    else {

        element.classList.add(
            'critical'
        );
    }
}


// ============================================================
// SUMMARY CARDS
// ============================================================

function updateSummary(data) {

    setText(
        'onlineDevices',
        data.online_devices ?? 0
    );


    setText(
        'alertsToday',
        data.alerts_today ?? 0
    );


    setText(
        'criticalToday',
        data.critical_today ?? 0
    );
}


// ============================================================
// RECENT EVENTS
// ============================================================

function updateEvents(events) {

    const container =
        getElement(
            'recentEvents'
        );


    if (!container) {

        return;
    }


    if (
        !events ||
        events.length === 0
    ) {

        container.innerHTML =
            `
            <tr>
                <td colspan="6">
                    No security events detected.
                </td>
            </tr>
            `;

        return;
    }


    let html =
        '';


    events.forEach(
        event => {

            const threat =
                (
                    event.threat_level ||
                    'UNKNOWN'
                ).toUpperCase();


            html +=
                `
                <tr>

                    <td>
                        ${
                            event.created_at ||
                            '--'
                        }
                    </td>

                    <td>
                        ${
                            event.device_id ||
                            '--'
                        }
                    </td>

                    <td>
                        ${
                            event.attack_type ||
                            '--'
                        }
                    </td>

                    <td>
                        ${
                            event.packet_rate ??
                            '--'
                        }
                    </td>

                    <td>
                        ${
                            formatBytes(
                                event.outbound_bytes
                            )
                        }
                    </td>

                    <td>
                        <span class="event-level ${threat.toLowerCase()}">
                            ${threat}
                        </span>
                    </td>

                </tr>
                `;
        }
    );


    container.innerHTML =
        html;
}


// ============================================================
// LAST REFRESH
// ============================================================

function updateRefreshTime() {

    const now =
        new Date();


    setText(
        'lastRefresh',
        now.toLocaleTimeString()
    );
}


// ============================================================
// DATABASE INDICATOR
// ============================================================

function updateDatabaseStatus(
    connected
) {

    const element =
        getElement(
            'databaseStatus'
        );


    if (!element) {

        return;
    }


    element.textContent =
        connected
            ? 'DATABASE LIVE'
            : 'DATABASE ERROR';


    element.className =
        connected
            ? 'status online'
            : 'status offline';
}


// ============================================================
// FETCH DASHBOARD DATA
// ============================================================

async function loadDashboard() {

    try {

        const response =
            await fetch(
                API_URL +
                '?t=' +
                Date.now(),
                {
                    method:
                        'GET',

                    cache:
                        'no-store',

                    headers: {
                        'Accept':
                            'application/json'
                    }
                }
            );


        if (!response.ok) {

            throw new Error(
                'HTTP ' +
                response.status
            );
        }


        const data =
            await response.json();


        if (!data.ok) {

            throw new Error(
                data.message ||
                'Dashboard API error'
            );
        }


        // ----------------------------------------------------
        // DATABASE
        // ----------------------------------------------------

        updateDatabaseStatus(
            data.database ===
            'connected'
        );


        // ----------------------------------------------------
        // SUMMARY
        // ----------------------------------------------------

        updateSummary(
            data
        );


        // ----------------------------------------------------
        // GATEWAY
        // ----------------------------------------------------

        updateGateway(
            data.gateway
        );


        // ----------------------------------------------------
        // ESP8266
        // ----------------------------------------------------

        updateDevice(
            data.device
        );


        // ----------------------------------------------------
        // IDS
        // ----------------------------------------------------

        updateSecurityStatus(
            data.security_status
        );


        // ----------------------------------------------------
        // SIMULATION
        // ----------------------------------------------------

        updateSimulationMode(
            data.simulation_mode
        );


        // ----------------------------------------------------
        // SECURITY EVENTS
        // ----------------------------------------------------

        updateEvents(
            data.recent_events
        );


        updateRefreshTime();


        console.log(
            '[IDS Dashboard]',
            data
        );

    }

    catch (error) {

        console.error(
            '[IDS Dashboard] Update failed:',
            error
        );


        updateDatabaseStatus(
            false
        );
    }
}


// ============================================================
// CLOCK
// ============================================================

function updateClock() {

    const element =
        getElement(
            'clock'
        );


    if (!element) {

        return;
    }


    element.textContent =
        new Date()
            .toLocaleString();
}


// ============================================================
// START DASHBOARD
// ============================================================

document.addEventListener(
    'DOMContentLoaded',
    () => {

        console.log(
            'IoT Botnet IDS Dashboard Started'
        );


        // Initial load

        loadDashboard();

        updateClock();


        // Live API refresh

        setInterval(
            loadDashboard,
            REFRESH_INTERVAL
        );


        // Clock

        setInterval(
            updateClock,
            1000
        );
    }
);
