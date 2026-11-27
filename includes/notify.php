<?php
/** Builds the notification list used by the topbar bell and notifications.php */
function get_notifications(): array {
    global $conn; static $cache = null;
    if ($cache !== null) return $cache;
    $n = [];
    $r = $conn->query("SELECT MID,NAME,END_DATE FROM MEMBERS WHERE END_DATE BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 7 DAY) ORDER BY END_DATE");
    while ($r && $x = $r->fetch_assoc())
        $n[] = ['⚠️', "{$x['NAME']}'s membership expires on " . date('d M', strtotime($x['END_DATE'])), 'renew.php?mid=' . $x['MID']];
    $r = @$conn->query("SELECT NAME,NEXT_SERVICE FROM EQUIPMENT WHERE NEXT_SERVICE IS NOT NULL AND NEXT_SERVICE<=CURDATE() AND CONDITION_STATUS<>'out_of_service'");
    while ($r && $x = $r->fetch_assoc())
        $n[] = ['🛠️', "{$x['NAME']} service overdue (due " . date('d M', strtotime($x['NEXT_SERVICE'])) . ")", 'equipment.php'];
    $r = $conn->query("SELECT M.MID,M.NAME FROM MEMBERS M WHERE M.END_DATE>=CURDATE() AND NOT EXISTS
        (SELECT 1 FROM ATTENDANCE A WHERE A.MID=M.MID AND A.MARK='P' AND A.ATTENDANCE_DATE>=DATE_SUB(CURDATE(),INTERVAL 14 DAY)) LIMIT 10");
    while ($r && $x = $r->fetch_assoc())
        $n[] = ['📉', "{$x['NAME']} hasn't visited in 14+ days (churn risk)", 'churn.php'];
    return $cache = $n;
}
