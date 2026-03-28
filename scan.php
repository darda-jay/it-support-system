<?php
session_start();
if(!isset($_SESSION['user_id'])){ http_response_code(401); exit; }

header('Content-Type: application/json');
set_time_limit(15);

$mac_vendors = [
  'AC:DE:48'=>'Apple','A4:C3:F0'=>'Apple','F0:DB:F8'=>'Apple','DC:A4:CA'=>'Apple',
  '3C:22:FB'=>'Apple','A8:5C:2C'=>'Apple','D4:61:DA'=>'Apple','78:4F:43'=>'Apple',
  'F8:FF:C2'=>'Apple','B8:09:8A'=>'Apple','C8:2A:14'=>'Apple','8C:85:90'=>'Apple',
  '00:1E:52'=>'Apple','00:25:BC'=>'Apple','00:17:F2'=>'Apple','F4:F5:D8'=>'Apple',
  '34:E2:FD'=>'Samsung','8C:77:12'=>'Samsung','F4:42:8F'=>'Samsung','E8:50:8B'=>'Samsung',
  'CC:07:AB'=>'Samsung','B4:3A:28'=>'Samsung','78:52:1A'=>'Samsung','00:26:37'=>'Samsung',
  '18:67:B0'=>'Huawei','00:46:4B'=>'Huawei','00:E0:FC'=>'Huawei','00:18:82'=>'Huawei',
  '20:F4:1B'=>'Xiaomi','28:6C:07'=>'Xiaomi','64:09:80'=>'Xiaomi','F8:A4:5F'=>'Xiaomi',
  '00:15:5D'=>'Microsoft','00:50:F2'=>'Microsoft','28:18:78'=>'Microsoft',
  '00:1A:2B'=>'Dell','00:14:22'=>'Dell','F8:DB:88'=>'Dell','B8:AC:6F'=>'Dell',
  '3C:D9:2B'=>'HP','00:1F:29'=>'HP','B4:99:BA'=>'HP','FC:15:B4'=>'HP','00:25:B3'=>'HP',
  '00:1B:78'=>'Lenovo','00:24:7E'=>'Lenovo','28:D2:44'=>'Lenovo','54:EE:75'=>'Lenovo',
  '00:13:CE'=>'Intel','7C:B0:C2'=>'Intel','E0:CB:4E'=>'Intel','94:65:9C'=>'Intel',
  'E4:AA:5D'=>'TP-Link','C0:4A:00'=>'TP-Link','50:C7:BF'=>'TP-Link','F8:1A:67'=>'TP-Link',
  '90:F6:52'=>'TP-Link','14:CC:20'=>'TP-Link','E8:DE:27'=>'TP-Link','B0:BE:76'=>'TP-Link',
  '1C:7E:E5'=>'D-Link','28:10:7B'=>'D-Link','C8:D3:A3'=>'D-Link','14:D1:1F'=>'D-Link',
  '1C:BD:B9'=>'Netgear','20:4E:7F'=>'Netgear','A0:21:B7'=>'Netgear','C0:3F:0E'=>'Netgear',
  '20:E5:2A'=>'Google','3C:5A:B4'=>'Google','54:60:09'=>'Google','A4:77:33'=>'Google',
  'B0:34:95'=>'Amazon','FC:A6:67'=>'Amazon','74:75:48'=>'Amazon','68:37:E9'=>'Amazon',
  'AC:63:BE'=>'Sony','00:13:A9'=>'Sony','00:1D:BA'=>'Sony','30:17:C8'=>'Sony',
  '50:76:AF'=>'Cisco','00:1A:A0'=>'Cisco','00:09:5B'=>'Netgear','84:1B:5E'=>'Netgear',
  'B8:27:EB'=>'Raspberry Pi','DC:A6:32'=>'Raspberry Pi','E4:5F:01'=>'Raspberry Pi',
  '00:04:4B'=>'NVIDIA','00:19:DB'=>'NVIDIA','00:0C:29'=>'VMware','00:50:56'=>'VMware',
  '74:24:9F'=>'Ubiquiti','00:27:22'=>'Ubiquiti','24:A4:3C'=>'Ubiquiti','78:8A:20'=>'Ubiquiti',
  'DC:9F:DB'=>'Ubiquiti','FC:EC:DA'=>'Ubiquiti','44:D9:E7'=>'Ubiquiti','00:15:6D'=>'Ubiquiti',
  '80:2A:A8'=>'Ubiquiti','68:72:51'=>'Ubiquiti','18:E8:29'=>'Ubiquiti','04:18:D6'=>'Ubiquiti',
  'F4:E2:C6'=>'Starlink','98:ED:5A'=>'Starlink',
  'E4:8D:8C'=>'Oppo','A4:50:46'=>'Oppo','00:1A:7D'=>'Oppo',
  '18:4F:32'=>'Tecno','00:07:AB'=>'Tecno',
  'C8:47:8C'=>'Infinix','84:C2:E4'=>'Infinix',
  '14:F6:5A'=>'Itel','A0:C5:89'=>'Itel',
  '00:24:D4'=>'Nokia','00:1C:D4'=>'Nokia','40:4D:7F'=>'Nokia',
  '00:17:C9'=>'Motorola','B4:CE:F6'=>'Motorola','A8:9C:ED'=>'Motorola',
  '1C:B7:2C'=>'OnePlus','AC:14:18'=>'OnePlus','C0:EE:FB'=>'OnePlus',
  '00:13:EE'=>'Safaricom','00:0A:F5'=>'Safaricom',
];

function getMacVendor($mac, $vendors){
    $prefix = strtoupper(substr(str_replace(['-','.'],':',$mac), 0, 8));

    // Check if locally administered (randomized MAC) — 2nd bit of first byte is 1
    // e.g. 9A, 8A, BA, AA, 2A, 6A etc.
    $first_byte = hexdec(substr($prefix, 0, 2));
    if($first_byte & 0x02){
        return 'Randomized MAC (Phone/Laptop)';
    }

    foreach($vendors as $k=>$v){
        if(strpos($prefix,$k)===0) return $v;
    }
    return null;
}

function guessDevice($vendor){
    if(!$vendor) return ['Unknown Device','❓',false];
    if($vendor==='Randomized MAC (Phone/Laptop)')            return ['Phone / Laptop (Private MAC)','📱',true];
    if($vendor==='Apple')                                    return ['Apple Device (iPhone/Mac)','🍎',true];
    if($vendor==='Samsung')                                  return ['Samsung Device','📱',true];
    if($vendor==='Huawei')                                   return ['Huawei Device','📱',true];
    if($vendor==='Xiaomi')                                   return ['Xiaomi Device','📱',true];
    if($vendor==='Oppo')                                     return ['Oppo Phone','📱',true];
    if($vendor==='Tecno')                                    return ['Tecno Phone','📱',true];
    if($vendor==='Infinix')                                  return ['Infinix Phone','📱',true];
    if($vendor==='Itel')                                     return ['Itel Phone','📱',true];
    if($vendor==='Nokia')                                    return ['Nokia Device','📱',true];
    if($vendor==='Motorola')                                 return ['Motorola Phone','📱',true];
    if($vendor==='OnePlus')                                  return ['OnePlus Phone','📱',true];
    if(in_array($vendor,['Dell','HP','Lenovo','Microsoft']))  return [$vendor.' PC/Laptop','💻',true];
    if($vendor==='Intel')                                    return ['Intel PC','💻',true];
    if(in_array($vendor,['TP-Link','D-Link','Netgear','Cisco'])) return [$vendor.' Router','📡',true];
    if(in_array($vendor,['Ubiquiti','Starlink']))             return [$vendor.' Router/Gateway','📡',true];
    if($vendor==='Google')                                   return ['Google Device','📱',true];
    if($vendor==='Amazon')                                   return ['Amazon Device','📦',true];
    if($vendor==='Sony')                                     return ['Sony Device','📺',true];
    if($vendor==='Raspberry Pi')                             return ['Raspberry Pi','🍓',true];
    if($vendor==='Safaricom')                                return ['Safaricom Device','📡',true];
    return [$vendor.' Device','💻',true];
}

// Load known devices from DB
$conn = mysqli_connect("localhost","root","","it_support");
$known_db = [];
if($conn){
    $kd_check = mysqli_query($conn,"SHOW TABLES LIKE 'known_devices'");
    if($kd_check && mysqli_num_rows($kd_check) > 0){
        $kd = mysqli_query($conn,"SELECT device_fingerprint, friendly_name, ip_address FROM known_devices");
        if($kd) while($row = mysqli_fetch_assoc($kd)){
            $known_db[$row['ip_address']] = $row['friendly_name'];
        }
    }
}

$devices = [];
$arp = function_exists('shell_exec') ? @shell_exec('arp -a 2>/dev/null') : '';

if($arp){
    $lines = explode("\n", trim($arp));
    foreach($lines as $line){
        if(preg_match('/\((\d+\.\d+\.\d+\.\d+)\)\s+at\s+([0-9a-f:]{17})/i', $line, $m)){
            $ip  = $m[1];
            $mac = strtoupper($m[2]);
            if($mac === 'FF:FF:FF:FF:FF:FF') continue;

            $vendor = getMacVendor($mac, $mac_vendors);
            [$name,$icon,$known] = guessDevice($vendor);

            // Check if this IP belongs to a named device
            $friendly = $known_db[$ip] ?? null;
            if($friendly){
                $name  = htmlspecialchars_decode($friendly);
                $known = true;
                $icon  = '✅';
            }

            $devices[] = [
                'ip'     => $ip,
                'mac'    => $mac,
                'name'   => $friendly ?? $name,
                'icon'   => $icon,
                'vendor' => $vendor ?? 'Unknown',
                'type'   => $name,
                'known'  => $known,
            ];
        }
    }
}

// Add this server
array_unshift($devices, [
    'ip'     => $_SERVER['SERVER_ADDR'] ?? '127.0.0.1',
    'mac'    => 'N/A',
    'name'   => 'This Server',
    'icon'   => '🖥️',
    'vendor' => 'This Machine',
    'type'   => 'Server',
    'known'  => true,
]);

echo json_encode([
    'devices' => $devices,
    'count'   => count($devices),
    'time'    => date('H:i:s'),
]);
?>