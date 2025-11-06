<?php
// ----------- LOCAL (LAN) IP -----------
$localIP = 'Not found';
if (function_exists('shell_exec')) {
    $localIP = trim(shell_exec("hostname -I | awk '{print $1}'"));
}

// ----------- PUBLIC (WAN) IP -----------
$publicIP = 'Not found';
$services = [
    'https://ifconfig.me/ip',
    'https://api.ipify.org',
    'https://checkip.amazonaws.com'
];

foreach ($services as $service) {
    $publicIP = @file_get_contents($service);
    if ($publicIP !== false) {
        $publicIP = trim($publicIP);
        break;
    }
}

// ----------- WIFI SSID -----------
$wifiSSID = 'Not connected';
if (function_exists('shell_exec')) {
    $wifiSSID = trim(shell_exec("iwgetid -r")); // SSID only
    if ($wifiSSID === '') {
        $wifiSSID = 'Not connected';
    }
}

// ----------- WIFI HIDDEN/NOT HIDDEN -----------
$wifiHidden = 'Unknown';
if ($wifiSSID !== 'Not connected') {
    // nmcli provides "SSID: ... hidden:yes/no"
    $nmcliOutput = shell_exec("nmcli -t -f active,ssid,hidden dev wifi | grep '^yes'");
    if ($nmcliOutput) {
        $parts = explode(":", $nmcliOutput);
        if (count($parts) >= 3) {
            $wifiHidden = ($parts[2] === "yes") ? "Hidden" : "Visible";
        }
    }
}

// ----------- DISPLAY RESULTS -----------
echo "<h1>Raspberry Pi Network Information</h1>";
echo "<p><strong>Local (LAN) IP:</strong> $localIP</p>";
echo "<p><strong>Public (WAN) IP:</strong> $publicIP</p>";
echo "<p><strong>Wi-Fi SSID:</strong> $wifiSSID</p>";
echo "<p><strong>Wi-Fi Network Visibility:</strong> $wifiHidden</p>";
?>

