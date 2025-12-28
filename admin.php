<?php
session_start();
include 'db.php';

/* ========= CONFIG ========= */
$ADMIN_PASS = "xirusfamily977";

/* ========= LOGIN ========= */
if (isset($_POST['login'])) {
    if ($_POST['password'] === $ADMIN_PASS) {
        $_SESSION['admin'] = true;
    } else {
        $err = "Wrong Password";
    }
}

/* ========= LOGOUT ========= */
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit;
}

if (!isset($_SESSION['admin'])):
?>
<!DOCTYPE html>
<html>
<head>
<title>Admin Login</title>
<style>
body{background:#050008;color:#fff;font-family:Arial}
.box{max-width:350px;margin:120px auto;background:#0d001a;padding:20px;border-radius:12px}
input,button{width:100%;padding:12px;margin:10px 0}
button{background:#a100ff;border:none;color:#fff}
</style>
</head>
<body>
<div class="box">
<h2>ADMIN LOGIN</h2>
<form method="post">
<input type="password" name="password" placeholder="Password">
<button name="login">LOGIN</button>
</form>
<?= isset($err)?$err:'' ?>
</div>
</body>
</html>
<?php exit; endif; ?>

<?php
/* ========= AUTO DELETE EXPIRED RANDOM KEYS ========= */
$conn->query("DELETE FROM random_keys WHERE expiry_time < NOW()");

/* ========= CREATE VIP KEY ========= */
if (isset($_POST['create_vip'])) {
    $key = trim($_POST['vip_key']);
    $days = (int)$_POST['days'];
    $exp = date("Y-m-d H:i:s", strtotime("+$days days"));

    if ($key != "") {
        $stmt = $conn->prepare(
            "INSERT INTO premium_keys (key_code, expiry_date) VALUES (?,?)"
        );
        $stmt->bind_param("ss", $key, $exp);
        $stmt->execute();
    }
}

/* ========= CREATE RANDOM KEY ========= */
if (isset($_POST['create_random'])) {
    $key = "RND-" . strtoupper(bin2hex(random_bytes(3)));
    $ip = $_SERVER['REMOTE_ADDR'];
    $ua = $_SERVER['HTTP_USER_AGENT'];
    $mobile = substr($ua,0,80);
    $state = "UNKNOWN";
    $exp = date("Y-m-d H:i:s", strtotime("+1 day"));

    $stmt = $conn->prepare(
        "INSERT INTO random_keys (key_code,ip_address,state,mobile,expiry_time)
         VALUES (?,?,?,?,?)"
    );
    $stmt->bind_param("sssss",$key,$ip,$state,$mobile,$exp);
    $stmt->execute();
}

/* ========= DELETE ACTIONS ========= */
if (isset($_GET['del_vip'])) {
    $conn->query("DELETE FROM premium_keys WHERE id=".(int)$_GET['del_vip']);
}
if (isset($_GET['del_all_vip'])) {
    $conn->query("TRUNCATE premium_keys");
}
if (isset($_GET['del_all_random'])) {
    $conn->query("TRUNCATE random_keys");
}

/* ========= DOWNLOAD RANDOM KEYS ========= */
if (isset($_GET['download_random'])) {
    header("Content-Type: text/csv");
    header("Content-Disposition: attachment; filename=random_keys.csv");
    $out = fopen("php://output", "w");
    fputcsv($out, ["KEY","IP","STATE","MOBILE","EXPIRY"]);
    $r=$conn->query("SELECT * FROM random_keys");
    while($row=$r->fetch_assoc()){
        fputcsv($out,$row);
    }
    fclose($out);
    exit;
}

/* ========= STATS ========= */
$vip = $conn->query("SELECT COUNT(*) c FROM premium_keys")->fetch_assoc()['c'];
$rand = $conn->query("SELECT COUNT(*) c FROM random_keys")->fetch_assoc()['c'];
?>

<!DOCTYPE html>
<html>
<head>
<title>XIRUS ADMIN</title>
<style>
body{background:#050008;color:#fff;font-family:Arial}
.card{background:#0d001a;margin:20px;padding:20px;border-radius:12px}
table{width:100%;color:#fff}
th,td{padding:8px;border-bottom:1px solid #222}
a{color:#ff004c;text-decoration:none}
</style>
</head>
<body>

<a href="?logout=1">LOGOUT</a>

<div class="card">
<b>VIP KEYS:</b> <?= $vip ?> |
<b>RANDOM KEYS:</b> <?= $rand ?>
</div>

<div class="card">
<h3>Create VIP Key</h3>
<form method="post">
<input name="vip_key" placeholder="Custom Key">
<input name="days" type="number" placeholder="Valid Days">
<button name="create_vip">CREATE VIP</button>
</form>
</div>

<div class="card">
<h3>VIP KEYS</h3>
<table>
<tr><th>KEY</th><th>EXPIRY</th><th>X</th></tr>
<?php
$r=$conn->query("SELECT * FROM premium_keys");
while($row=$r->fetch_assoc()){
echo "<tr>
<td>{$row['key_code']}</td>
<td>{$row['expiry_date']}</td>
<td><a href='?del_vip={$row['id']}'>DEL</a></td>
</tr>";
}
?>
</table>
<a href="?del_all_vip=1">DELETE ALL VIP</a>
</div>

<div class="card">
<h3>Random Keys</h3>
<form method="post">
<button name="create_random">GENERATE RANDOM</button>
</form>
<a href="?download_random=1">DOWNLOAD CSV</a> |
<a href="?del_all_random=1">DELETE ALL RANDOM</a>

<table>
<tr><th>KEY</th><th>IP</th><th>MOBILE</th><th>EXP</th></tr>
<?php
$r=$conn->query("SELECT * FROM random_keys");
while($row=$r->fetch_assoc()){
echo "<tr>
<td>{$row['key_code']}</td>
<td>{$row['ip_address']}</td>
<td>{$row['mobile']}</td>
<td>{$row['expiry_time']}</td>
</tr>";
}
?>
</table>
</div>

</body>
</html>
