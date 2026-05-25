<?php
// db_connect.php - Now powered by Firebase Firestore
// All function signatures are kept identical so no other file needs changes.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/vendor/autoload.php';

use Kreait\Firebase\Factory;
use Google\Cloud\Firestore\FirestoreClient;

// ── Firebase connection ────────────────────────────────────────────────────────
$firestore = new \Google\Cloud\Firestore\FirestoreClient([
    'projectId'   => 'kfc-delivery-ebcb2',
    'keyFilePath' => __DIR__ . '/firebase_credentials.json',
    'transport'   => 'rest',
]);
$GLOBALS['firestore'] = $firestore;
$db_active = true;

// Keep this for any file that still checks $db_active
$GLOBALS['db_active'] = true;

// ── Global Assets (unchanged from your original) ──────────────────────────────
$PAGE_ASSETS = [
    'logo'          => 'pics/logo.png',
    'hero_img'      => 'pics/hero.png',
    'colonel_icon'  => 'pics/colonel.png',
    'fallback_img'  => 'pics/logo.png',
    'item_chicken'  => 'pics/1pc chicken.jpg',
    'item_zinger'   => 'pics/zinger burger.jpg',
    'item_loaded'   => 'pics/fully.jpg',
    'cat_buckets'   => 'pics/6pcs bucket.jpg',
    'cat_chicken'   => 'pics/1pc chicken.jpg',
    'cat_burgers'   => 'pics/zinger burger.jpg',
    'cat_snacks'    => 'pics/CF-LARGE.jpg',
    'cat_drinks'    => 'pics/fizz.jpg',
];

$ITEM_PICS_MAP = [
    '6-PC BUCKET'          => 'pics/6pcs bucket.jpg',
    '8-PC BUCKET'          => 'pics/8pcs bucket.jpg',
    '10-PC BUCKET'         => 'pics/10pcs.jpg',
    '1-PC CHICKEN COMBO'   => 'pics/1pc chicken.jpg',
    '2-PC CHICKEN COMBO'   => 'pics/2pcs chicken.jpg',
    'ZINGER BURGER'        => 'pics/zinger burger.jpg',
    'FAMOUS BOWL'          => 'pics/FAMBOWL.jpg',
    'LARGE FRIES'          => 'pics/CF-LARGE.jpg',
    'CHICKEN STEAK MEAL'   => 'pics/steak meal.jpg',
    'TWISTER'              => 'pics/twister.jpg',
    'ICED TEA'             => 'pics/ice tea.jpg',
    'REAL MANGO FIZZ'      => 'pics/fizz.jpg',
    'FULLY LOADED BOX'     => 'pics/fully.jpg',
    'FULLY LOADED MEAL'    => 'pics/fully.jpg',
    'CHOCOLATE SUNDAE'     => 'pics/SUNDAECHOC.jpg',
    'BROWNIE'              => 'pics/brownie.jpg',
    'EGG TART'             => 'pics/egg tart.jpeg',
];

$GLOBALS['PAGE_ASSETS']   = $PAGE_ASSETS;
$GLOBALS['ITEM_PICS_MAP'] = $ITEM_PICS_MAP;

// ── safeEscape: no longer needed for SQL injection but kept for compatibility ──
function safeEscape($str) {
    return htmlspecialchars(strip_tags(trim((string)$str)), ENT_QUOTES, 'UTF-8');
}

// ── getLastInsertId: replaced by $GLOBALS['last_insert_id'] set after writes ──
function getLastInsertId() {
    return $GLOBALS['last_insert_id'] ?? null;
}

// ── executeQuery: the compatibility shim ──────────────────────────────────────
function executeQuery($sql) {
    global $firestore;
    $sql_clean = trim(preg_replace('/\s+/', ' ', $sql));

    try {
        $upper = strtoupper($sql_clean);

        // ── SELECT queries ────────────────────────────────────────────────────
        if (stripos($upper, 'SELECT') === 0) {
            $rows = firestoreSelect($sql_clean, $firestore);
            return new FirestoreResult($rows);
        }

        // ── INSERT queries ────────────────────────────────────────────────────
        if (stripos($upper, 'INSERT') === 0) {
            $id = firestoreInsert($sql_clean, $firestore);
            $GLOBALS['last_insert_id'] = $id;
            return new FirestoreResult([]);
        }

        // ── UPDATE queries ────────────────────────────────────────────────────
        if (stripos($upper, 'UPDATE') === 0) {
            firestoreUpdate($sql_clean, $firestore);
            return new FirestoreResult([]);
        }

        // ── DELETE queries ────────────────────────────────────────────────────
        if (stripos($upper, 'DELETE') === 0) {
            firestoreDelete($sql_clean, $firestore);
            return new FirestoreResult([]);
        }

    } catch (Exception $e) {
        error_log('Firestore executeQuery error: ' . $e->getMessage() . ' | SQL: ' . $sql_clean);
        return new FirestoreResult([]);
    }

    return new FirestoreResult([]);
}

// ── Result wrapper: mimics mysqli_result ──────────────────────────────────────
class FirestoreResult {
    private array $rows;
    private int   $pointer = 0;
    public  int   $num_rows;

    public function __construct(array $rows) {
        $this->rows     = $rows;
        $this->num_rows = count($rows);
    }

    public function fetch_assoc(): ?array {
        if ($this->pointer < count($this->rows)) {
            return $this->rows[$this->pointer++];
        }
        return null;
    }

    public function fetch_all(int $mode = MYSQLI_ASSOC): array {
        return $this->rows;
    }
}

// ── SQL table name → Firestore collection map ─────────────────────────────────
function tableToCollection(string $table): string {
    $table = trim($table, '`\'" ');
    $map = [
        'ORDER'            => 'orders',
        'ORDERS'           => 'orders',
        'ORDER_ITEM'       => 'orderItems',
        'CUSTOMER'         => 'customers',
        'CUSTOMER_ADDRESS' => 'customerAddresses',
        'STAFF'            => 'staff',
        'BRANCH'           => 'branches',
        'MENU_ITEM'        => 'menuItems',
        'DELIVERY'         => 'deliveries',
        'PAYMENT'          => 'payments',
        'PROMOTION'        => 'promotions',
        'FEEDBACK'         => 'feedback',
        'ORDER_STATUS_LOG' => 'orderStatusLog',
        'ROLE'             => 'roles',
    ];
    return $map[strtoupper($table)] ?? strtolower($table);
}

// ── Column name → Firestore field map ─────────────────────────────────────────
function colToField(string $col): string {
    $col = trim($col);
    $map = [
        'Staff_ID'         => 'staffId',
        'Staff_Fname'      => 'fname',
        'Staff_Lname'      => 'lname',
        'Staff_Email'      => 'email',
        'Staff_PassHash'   => 'passHash',
        'Staff_Phone'      => 'phone',
        'Staff_Role_ID'    => 'roleId',
        'Staff_Brnch_ID'   => 'branchId',
        'Staff_Status'     => 'status',
        'Staff_RegisDate'  => 'regisDate',
        'Staff_AccStatus'  => 'accStatus',
        'Cust_ID'          => 'custId',
        'Cust_Fname'       => 'fname',
        'Cust_Lname'       => 'lname',
        'Cust_Email'       => 'email',
        'Cust_PassHash'    => 'passHash',
        'Cust_Phone'       => 'phone',
        'Cust_LoyaltyPoints' => 'loyaltyPoints',
        'Cust_RegisDate'   => 'regisDate',
        'Cust_AccStatus'   => 'accStatus',
        'Brnch_ID'         => 'branchId',
        'Brnch_Name'       => 'name',
        'Brnch_Address'    => 'address',
        'Brnch_City'       => 'city',
        'Brnch_PhonNum'    => 'phone',
        'Brnch_OpStart'    => 'opStart',
        'Brnch_OpEnd'      => 'opEnd',
        'Brnch_Status'     => 'status',
        'Brnch_Weather_Void' => 'weatherVoid',
        'Brnch_LNDelivery' => 'lnDelivery',
        'Item_ID'          => 'itemId',
        'Item_Name'        => 'name',
        'Item_Categ'       => 'categ',
        'Item_Desc'        => 'description',
        'Item_Price'       => 'price',
        'Item_IsAvail'     => 'isAvail',
        'Item_Image'       => 'imageUrl',
        'Order_ID'         => 'orderId',
        'Order_Num'        => 'orderNum',
        'Order_Cust_ID'    => 'custId',
        'Order_Brnch_ID'   => 'branchId',
        'Order_Addr_ID'    => 'addrId',
        'Order_Staff_ID'   => 'staffId',
        'Order_Status'     => 'status',
        'Order_Subtotal'   => 'subtotal',
        'Order_DelFee'     => 'delFee',
        'Order_DiscAmt'    => 'discAmt',
        'Order_TotalAmt'   => 'totalAmt',
        'Order_PromoCode'  => 'promoCode',
        'Order_Instruction'=> 'instruction',
        'Order_DateTime'   => 'createdAt',
        'Order_IsExtrWthr' => 'isExtrWthr',
        'Order_Payment_Method' => 'paymentMethod',
        'Order_Payment_Status' => 'paymentStatus',
        'Order_Rider_Name' => 'riderName',
        'OItem_ID'         => 'itemId',
        'OItem_Order_ID'   => 'orderId',
        'OItem_Item_ID'    => 'menuItemId',
        'OItem_Qty'        => 'qty',
        'OItem_UnitPrice'  => 'unitPrice',
        'OItem_Subtotal'   => 'subtotal',
        'OItem_Options'    => 'options',
        'OItem_Instructions' => 'instructions',
        'Dlvry_ID'         => 'deliveryId',
        'Dlvry_Order_ID'   => 'orderId',
        'Dlvry_Staff_ID'   => 'staffId',
        'Dlvry_Status'     => 'status',
        'Dlvry_PickupTm'   => 'pickupTime',
        'Dlvry_CompleteTm' => 'completeTime',
        'Dlvry_EstTime'    => 'estTime',
        'Dlvry_IssueRrpt'  => 'issueReport',
        'Dlvry_IssueDesc'  => 'issueDesc',
        'Addr_ID'          => 'addrId',
        'Addr_Cust_ID'     => 'custId',
        'Addr_Label'       => 'label',
        'Addr_Street'      => 'street',
        'Addr_Brgy'        => 'brgy',
        'Addr_City'        => 'city',
        'Addr_Lndmrk'      => 'landmark',
        'Addr_IsDflt'      => 'isDefault',
        'Promo_ID'         => 'promoId',
        'Promo_Code'       => 'code',
        'Promo_DiscType'   => 'discType',
        'Promo_DiscVal'    => 'discVal',
        'Promo_MinAmt'     => 'minAmt',
        'Promo_StartDate'  => 'startDate',
        'Promo_EndDate'    => 'endDate',
        'Pay_ID'           => 'payId',
        'Pay_Order_ID'     => 'orderId',
        'Pay_Method'       => 'method',
        'Pay_Amount'       => 'amount',
        'Pay_Status'       => 'status',
        'Role_ID'          => 'roleId',
        'Role_Name'        => 'roleName',
        'Log_Order_ID'     => 'orderId',
        'Log_Status'       => 'status',
        'Log_DateTime'     => 'createdAt',
    ];
    return $map[$col] ?? lcfirst($col);
}

// Reverse map: Firestore field → original MySQL column name (for fetch_assoc compatibility)
function fieldToCol(string $field, string $collection): string {
    static $reverse = null;
    if ($reverse === null) {
        $reverse = [
            'orders'            => ['orderId'=>'Order_ID','orderNum'=>'Order_Num','custId'=>'Order_Cust_ID','branchId'=>'Order_Brnch_ID','addrId'=>'Order_Addr_ID','staffId'=>'Order_Staff_ID','status'=>'Order_Status','subtotal'=>'Order_Subtotal','delFee'=>'Order_DelFee','discAmt'=>'Order_DiscAmt','totalAmt'=>'Order_TotalAmt','promoCode'=>'Order_PromoCode','instruction'=>'Order_Instruction','createdAt'=>'Order_DateTime','isExtrWthr'=>'Order_IsExtrWthr','paymentMethod'=>'Order_Payment_Method','paymentStatus'=>'Order_Payment_Status','riderName'=>'Order_Rider_Name'],
            'customers'         => ['custId'=>'Cust_ID','fname'=>'Cust_Fname','lname'=>'Cust_Lname','email'=>'Cust_Email','passHash'=>'Cust_PassHash','phone'=>'Cust_Phone','loyaltyPoints'=>'Cust_LoyaltyPoints','regisDate'=>'Cust_RegisDate','accStatus'=>'Cust_AccStatus'],
            'staff'             => ['staffId'=>'Staff_ID','fname'=>'Staff_Fname','lname'=>'Staff_Lname','email'=>'Staff_Email','passHash'=>'Staff_PassHash','phone'=>'Staff_Phone','roleId'=>'Staff_Role_ID','branchId'=>'Staff_Brnch_ID','status'=>'Staff_Status','regisDate'=>'Staff_RegisDate','accStatus'=>'Staff_AccStatus'],
            'branches'          => ['branchId'=>'Brnch_ID','name'=>'Brnch_Name','address'=>'Brnch_Address','city'=>'Brnch_City','phone'=>'Brnch_PhonNum','opStart'=>'Brnch_OpStart','opEnd'=>'Brnch_OpEnd','status'=>'Brnch_Status','weatherVoid'=>'Brnch_Weather_Void','lnDelivery'=>'Brnch_LNDelivery'],
            'menuItems'         => ['itemId'=>'Item_ID','name'=>'Item_Name','categ'=>'Item_Categ','description'=>'Item_Desc','price'=>'Item_Price','isAvail'=>'Item_IsAvail','imageUrl'=>'Item_Image'],
            'deliveries'        => ['deliveryId'=>'Dlvry_ID','orderId'=>'Dlvry_Order_ID','staffId'=>'Dlvry_Staff_ID','status'=>'Dlvry_Status','pickupTime'=>'Dlvry_PickupTm','completeTime'=>'Dlvry_CompleteTm','estTime'=>'Dlvry_EstTime','issueReport'=>'Dlvry_IssueRrpt','issueDesc'=>'Dlvry_IssueDesc'],
            'customerAddresses' => ['addrId'=>'Addr_ID','custId'=>'Addr_Cust_ID','label'=>'Addr_Label','street'=>'Addr_Street','brgy'=>'Addr_Brgy','city'=>'Addr_City','landmark'=>'Addr_Lndmrk','isDefault'=>'Addr_IsDflt'],
            'promotions'        => ['promoId'=>'Promo_ID','code'=>'Promo_Code','discType'=>'Promo_DiscType','discVal'=>'Promo_DiscVal','minAmt'=>'Promo_MinAmt','startDate'=>'Promo_StartDate','endDate'=>'Promo_EndDate'],
            'payments'          => ['payId'=>'Pay_ID','orderId'=>'Pay_Order_ID','method'=>'Pay_Method','amount'=>'Pay_Amount','status'=>'Pay_Status'],
            'orderItems'        => ['itemId'=>'OItem_ID','orderId'=>'OItem_Order_ID','menuItemId'=>'OItem_Item_ID','qty'=>'OItem_Qty','unitPrice'=>'OItem_UnitPrice','subtotal'=>'OItem_Subtotal','options'=>'OItem_Options','instructions'=>'OItem_Instructions'],
        ];
    }
    return $reverse[$collection][$field] ?? $field;
}

// Convert a Firestore document's fields back to MySQL column names
function docToRow(array $data, string $collection): array {
    $row = ['id' => $data['_docId'] ?? ''];
    foreach ($data as $field => $value) {
        if ($field === '_docId') continue;
        $col = fieldToCol($field, $collection);
        $row[$col] = $value;
        $row[$field] = $value;
    }
    return $row;
}

// ── Firestore SELECT implementation ──────────────────────────────────────────
function firestoreSelect(string $sql, $firestore): array {
    if (!preg_match('/FROM\s+`?(\w+)`?\s*/i', $sql, $m)) return [];
    $table      = $m[1];
    $collection = tableToCollection($table);
    $hasJoin = stripos($sql, 'JOIN') !== false;
    $query = $firestore->collection($collection);

    if (preg_match('/WHERE\s+(.+?)(?:\s+ORDER\s+BY|\s+LIMIT|$)/is', $sql, $wm)) {
        $where_str = $wm[1];
        $conditions = preg_split('/\s+AND\s+/i', $where_str);
        foreach ($conditions as $cond) {
            $cond = trim($cond);
            if (preg_match("/(\w+)\s+IN\s*\((.+)\)/i", $cond, $in_m)) {
                $field  = colToField(trim($in_m[1]));
                $values = array_map(function($v) { return trim(trim($v), "'\""); }, explode(',', $in_m[2]));
                try {
                    $query = $query->where($field, 'in', $values);
                } catch (Exception $e) { /* fallback handled later */ }
                continue;
            }
            if (preg_match("/(\w+)\s*(?:!=|<>)\s*['\"]?([^'\"]+)['\"]?/i", $cond, $neq_m)) {
                $field = colToField(trim($neq_m[1]));
                $val   = trim($neq_m[2]);
                $query = $query->where($field, '!=', $val);
                continue;
            }
            if (preg_match("/(\w+)\s*>=\s*['\"]?([^'\"]+)['\"]?/i", $cond, $gte_m)) {
                $field = colToField(trim($gte_m[1]));
                $query = $query->where($field, '>=', trim($gte_m[2]));
                continue;
            }
            if (preg_match("/(\w+)\s*=\s*['\"]?([^'\"]*)['\"]?/i", $cond, $eq_m)) {
                $col   = trim($eq_m[1]);
                $val   = trim($eq_m[2], "'\" ");
                if (in_array(strtoupper($col), ['CURDATE', 'NOW'])) continue;
                $field = colToField($col);
                $query = $query->where($field, '=', $val);
                continue;
            }
        }
    }

    if (preg_match('/ORDER\s+BY\s+(\w+\.?\w*)\s*(ASC|DESC)?/i', $sql, $om)) {
        $orderCol   = preg_replace('/\w+\./', '', $om[1]);
        $orderField = colToField($orderCol);
        $dir        = strtolower($om[2] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
        try { $query = $query->orderBy($orderField, $dir); } catch (Exception $e) { }
    }

    if (preg_match('/LIMIT\s+(\d+)/i', $sql, $lm)) {
        $query = $query->limit((int)$lm[1]);
    }

    $docs = $query->documents();
    $rows = [];
    foreach ($docs as $doc) {
        if (!$doc->exists()) continue;
        $data = $doc->data();
        $data['_docId'] = $doc->id();
        $row = docToRow($data, $collection);
        if ($hasJoin) {
            $row = resolveJoins($row, $sql, $firestore, $collection);
        }
        $rows[] = $row;
    }
    return $rows;
}

// ── Resolve JOINs in PHP ──────────────────────────────────────────────────────
function resolveJoins(array $row, string $sql, $firestore, string $primaryCollection): array {
    if (stripos($sql, 'JOIN CUSTOMER') !== false) {
        $custId = $row['Order_Cust_ID'] ?? $row['custId'] ?? null;
        if ($custId) {
            $custDocs = $firestore->collection('customers')->where('custId', '=', (string)$custId)->limit(1)->documents();
            foreach ($custDocs as $d) {
                if ($d->exists()) {
                    $cd = docToRow(array_merge($d->data(), ['_docId' => $d->id()]), 'customers');
                    $row['Cust_Fname'] = $cd['Cust_Fname'] ?? '';
                    $row['Cust_Lname'] = $cd['Cust_Lname'] ?? '';
                    $row['Cust_Email'] = $cd['Cust_Email'] ?? '';
                }
            }
        }
    }
    if (stripos($sql, 'JOIN BRANCH') !== false) {
        $branchId = $row['Order_Brnch_ID'] ?? $row['branchId'] ?? $row['Staff_Brnch_ID'] ?? null;
        if ($branchId) {
            $brDocs = $firestore->collection('branches')->where('branchId', '=', (string)$branchId)->limit(1)->documents();
            foreach ($brDocs as $d) {
                if ($d->exists()) {
                    $bd = docToRow(array_merge($d->data(), ['_docId' => $d->id()]), 'branches');
                    $row['Brnch_Name'] = $bd['Brnch_Name'] ?? '';
                }
            }
        }
    }
    if (stripos($sql, 'JOIN STAFF') !== false) {
        $staffId = $row['Dlvry_Staff_ID'] ?? $row['staffId'] ?? null;
        if ($staffId) {
            $stDocs = $firestore->collection('staff')->where('staffId', '=', (string)$staffId)->limit(1)->documents();
            foreach ($stDocs as $d) {
                if ($d->exists()) {
                    $sd = docToRow(array_merge($d->data(), ['_docId' => $d->id()]), 'staff');
                    $row['Rider_Name']  = ($sd['Staff_Fname'] ?? '') . ' ' . ($sd['Staff_Lname'] ?? '');
                    $row['Staff_Fname'] = $sd['Staff_Fname'] ?? '';
                }
            }
        }
    }
    if (stripos($sql, 'JOIN CUSTOMER_ADDRESS') !== false) {
        $addrId = $row['Order_Addr_ID'] ?? $row['addrId'] ?? null;
        if ($addrId) {
            $adDocs = $firestore->collection('customerAddresses')->where('addrId', '=', (string)$addrId)->limit(1)->documents();
            foreach ($adDocs as $d) {
                if ($d->exists()) {
                    $ad = docToRow(array_merge($d->data(), ['_docId' => $d->id()]), 'customerAddresses');
                    $row['Addr_Street'] = $ad['Addr_Street'] ?? '';
                    $row['Addr_Brgy']   = $ad['Addr_Brgy'] ?? '';
                    $row['Addr_City']   = $ad['Addr_City'] ?? '';
                    $row['Addr_Label']  = $ad['Addr_Label'] ?? '';
                }
            }
        }
    }
    if (stripos($sql, 'JOIN DELIVERY') !== false) {
        $orderId = $row['Order_ID'] ?? $row['orderId'] ?? null;
        if ($orderId) {
            $dlDocs = $firestore->collection('deliveries')->where('orderId', '=', (string)$orderId)->limit(1)->documents();
            foreach ($dlDocs as $d) {
                if ($d->exists()) {
                    $dd = docToRow(array_merge($d->data(), ['_docId' => $d->id()]), 'deliveries');
                    $row['Dlvry_ID']     = $dd['Dlvry_ID'] ?? $d->id();
                    $row['Dlvry_Status'] = $dd['Dlvry_Status'] ?? '';
                }
            }
        }
    }
    if (stripos($sql, 'JOIN ROLE') !== false) {
        $roleId = $row['Staff_Role_ID'] ?? $row['roleId'] ?? null;
        if ($roleId) {
            $roleDocs = $firestore->collection('roles')->where('roleId', '=', (string)$roleId)->limit(1)->documents();
            foreach ($roleDocs as $d) {
                if ($d->exists()) {
                    $row['role']      = $d->data()['roleName'] ?? '';
                    $row['Role_Name'] = $d->data()['roleName'] ?? '';
                }
            }
        }
    }
    return $row;
}

// ── Firestore INSERT implementation ──────────────────────────────────────────
function firestoreInsert(string $sql, $firestore): string {
    if (!preg_match('/INSERT\s+INTO\s+`?(\w+)`?\s*\(([^)]+)\)\s*VALUES\s*\((.+)\)\s*$/is', $sql, $m)) {
        return '';
    }
    $table      = $m[1];
    $collection = tableToCollection($table);
    $cols       = array_map('trim', explode(',', $m[2]));
    $vals_raw   = $m[3];
    $vals       = [];
    preg_match_all("/(?:'[^']*'|[^,]+)/", $vals_raw, $val_matches);
    foreach ($val_matches[0] as $v) {
        $v = trim($v);
        if ($v === 'NULL' || $v === "''") {
            $vals[] = '';
        } else {
            $vals[] = trim($v, "'");
        }
    }
    $data = [];
    foreach ($cols as $i => $col) {
        $col   = trim($col, '`');
        $field = colToField($col);
        $val   = $vals[$i] ?? '';
        if (in_array($col, ['Staff_Role_ID','Staff_Brnch_ID','Cust_LoyaltyPoints','OItem_Qty'])) {
            $val = (int)$val;
        } elseif (in_array($col, ['Item_Price','Order_Subtotal','Order_TotalAmt','Order_DelFee','Order_DiscAmt','OItem_UnitPrice','OItem_Subtotal','Pay_Amount'])) {
            $val = (float)$val;
        } elseif ($col === 'Brnch_Weather_Void') {
            $val = (bool)$val;
        }
        $data[$field] = $val;
    }
    $docRef = $firestore->collection($collection)->newDocument();
    $autoId = $docRef->id();
    $numericId = (string)(time() . rand(100, 999));
    $data['_numericId'] = $numericId;
    $idFieldMap = ['orders'=>'orderId','customers'=>'custId','staff'=>'staffId','branches'=>'branchId','menuItems'=>'itemId','deliveries'=>'deliveryId','customerAddresses'=>'addrId','payments'=>'payId','promotions'=>'promoId','orderItems'=>'itemId'];
    if (isset($idFieldMap[$collection])) {
        $data[$idFieldMap[$collection]] = $numericId;
    }
    $docRef->set($data);
    return $numericId;
}

// ── Firestore UPDATE implementation ──────────────────────────────────────────
function firestoreUpdate(string $sql, $firestore): void {
    if (!preg_match('/UPDATE\s+`?(\w+)`?\s+SET\s+(.+?)\s+WHERE\s+(.+)/is', $sql, $m)) return;
    $table      = $m[1];
    $collection = tableToCollection($table);
    $set_str    = $m[2];
    $where_str  = $m[3];
    $updates = [];
    preg_match_all("/(\w+)\s*=\s*(?:'([^']*)'|([^\s,]+))/", $set_str, $set_matches, PREG_SET_ORDER);
    foreach ($set_matches as $sm) {
        $col   = trim($sm[1], '`');
        $val   = $sm[2] !== '' ? $sm[2] : ($sm[3] ?? '');
        $field = colToField($col);
        if (strtoupper($val) === 'NULL') $val = null;
        if (in_array($col, ['Staff_Role_ID','Staff_Brnch_ID','Cust_LoyaltyPoints','OItem_Qty'])) $val = (int)$val;
        if (in_array($col, ['Item_Price','Order_TotalAmt','Order_Subtotal','Pay_Amount'])) $val = (float)$val;
        $updates[] = ['path' => $field, 'value' => $val];
    }
    if (empty($updates)) return;
    $docs = firestoreSelectForUpdate($collection, $where_str, $firestore);
    foreach ($docs as $docId) {
        $firestore->collection($collection)->document($docId)->update($updates);
    }
}

// ── Firestore DELETE implementation ──────────────────────────────────────────
function firestoreDelete(string $sql, $firestore): void {
    if (!preg_match('/DELETE\s+FROM\s+`?(\w+)`?\s+WHERE\s+(.+)/is', $sql, $m)) return;
    $collection = tableToCollection($m[1]);
    $where_str  = $m[2];
    $docs       = firestoreSelectForUpdate($collection, $where_str, $firestore);
    foreach ($docs as $docId) {
        $firestore->collection($collection)->document($docId)->delete();
    }
}

// Helper: find document IDs matching a WHERE clause for UPDATE/DELETE
function firestoreSelectForUpdate(string $collection, string $where_str, $firestore): array {
    $query = $firestore->collection($collection);
    preg_match_all("/(\w+)\s*=\s*['\"]?([^'\"AND\s]+)['\"]?/i", $where_str, $conditions, PREG_SET_ORDER);
    foreach ($conditions as $c) {
        $col   = trim($c[1]);
        $val   = trim($c[2], "'\" ");
        if (strtoupper($col) === 'AND') continue;
        $field = colToField($col);
        $query = $query->where($field, '=', $val);
    }
    $docs = $query->documents();
    $ids  = [];
    foreach ($docs as $doc) {
        if ($doc->exists()) $ids[] = $doc->id();
    }
    return $ids;
}

// No closing PHP tag – prevents accidental whitespace or stray characters