<?php
/**
 * PayPal / PayPay 미완료주문 관리
 * app/admin/shop_admin/pp_incompletelist.php
 */
$sub_menu = '400415';
require_once __DIR__ . '/_common.php';
require_once __DIR__ . '/../_layout.php';
admin_require_login();
auth_check_menu($auth, $sub_menu, 'r');

foreach ([
    G5_PLUGIN_PATH . '/paypal/paypal.lib.php',
    G5_PLUGIN_PATH . '/paypay/paypay.lib.php',
    G5_PLUGIN_PATH . '/stripe/stripe.lib.php',
    G5_LIB_PATH    . '/pp_security.lib.php',
] as $_f) { if (file_exists($_f)) include_once($_f); }

// ── 검색 파라미터 ─────────────────────────────────────────
$sfl  = isset($_GET['sfl']) && in_array($_GET['sfl'], ['od_id','mb_id','od_name'], true)
        ? $_GET['sfl'] : 'od_id';
$stx  = isset($_GET['stx']) ? get_search_string($_GET['stx']) : '';
$sst  = in_array($_GET['sst'] ?? '', ['od_id','od_time','od_receipt_price','od_status'], true)
        ? $_GET['sst'] : 'od_time';
$sod  = (($_GET['sod'] ?? '') === 'asc') ? 'asc' : 'desc';
$pg   = in_array($_GET['pg'] ?? '', ['paypal','paypay','stripe','unionpay','alipay','tenpay','wechat','bankpay','all'], true) ? $_GET['pg'] : 'all';
$page = max(1, (int)($_GET['page'] ?? 1));

$where = "WHERE od_pg IN ('paypal','paypay','stripe','unionpay','alipay','tenpay','wechat','bankpay')
          AND od_status NOT IN ('결제완료','배송중','배송완료')";
if ($pg !== 'all') $where .= " AND od_pg = '" . sql_real_escape_string($pg) . "'";
if ($stx) {
    $col = in_array($sfl, ['od_id','mb_id','od_name'], true) ? $sfl : 'od_id';
    $where .= " AND {$col} LIKE '%" . sql_real_escape_string($stx) . "%'";
}
$order_by = "ORDER BY {$sst} {$sod}";

$rows        = (int)($config['cf_page_rows'] ?? 20);
$total_count = (int)(sql_pdo_fetch("SELECT COUNT(*) AS cnt FROM {$g5['g5_shop_order_table']} {$where}")['cnt'] ?? 0);
$total_page  = max(1, (int)ceil($total_count / $rows));
$from_record = ($page - 1) * $rows;

$list = sql_pdo_query(
    "SELECT od_id, mb_id, od_name, od_tel, od_pg, od_status,
            od_receipt_price, od_tno, od_time, od_test
     FROM {$g5['g5_shop_order_table']}
     {$where} {$order_by}
     LIMIT {$from_record}, {$rows}"
);

$g5['title'] = '결제 미완료주문 (PayPal / PayPay / Stripe)';
admin_layout_start($g5['title'], 'shop');

$qstr = http_build_query(array_filter(['sfl'=>$sfl,'stx'=>$stx,'sst'=>$sst,'sod'=>$sod,'pg'=>$pg]));
?>
<main class="flex-1 p-4 sm:p-6 lg:p-8 w-full">
<header class="flex items-center gap-3 mb-5">
    <h2 class="text-xl font-bold"><?php echo get_text($g5['title']); ?></h2>
    <?php
    $active = [];
    if (!empty($default['de_paypal_use'])) $active[] = 'PayPal ('.($default['de_paypal_mode']==='live'?'Live':'Sandbox').')';
    if (!empty($default['de_paypay_use'])) $active[] = 'PayPay ('.($default['de_paypay_mode']==='production'?'Prod':'Staging').')';
    if (!empty($default['de_stripe_use'])) $active[] = 'Stripe ('.(($default['de_stripe_mode'] ?? 'test')==='live'?'Live':'Test').')';
    if ($active): ?>
    <span style="font-size:12px;color:#276749;background:#f0fff4;padding:2px 8px;border-radius:4px;">
        <?php echo implode(' / ', $active); ?> 활성화
    </span>
    <?php else: ?>
    <span style="font-size:12px;color:#c53030;background:#fff5f5;padding:2px 8px;border-radius:4px;">⚠ 설정 비활성화</span>
    <?php endif; ?>
</header>
<div class="legacy-admin-content space-y-4">
<div class="local_ov01 local_ov">
    <span class="btn_ov01">
        <span class="ov_txt">미완료주문 </span>
        <span class="ov_num"><?php echo number_format($total_count); ?> 건</span>
    </span>
</div>
<form name="fsearch" method="get" class="local_sch01 local_sch">
    <select name="pg" onchange="this.form.submit()">
        <option value="all"    <?php echo $pg==='all'   ?'selected':''; ?>>전체 PG</option>
        <option value="paypal" <?php echo $pg==='paypal'?'selected':''; ?>>PayPal</option>
        <option value="paypay" <?php echo $pg==='paypay'?'selected':''; ?>>PayPay</option>
        <option value="stripe" <?php echo $pg==='stripe'?'selected':''; ?>>Stripe</option>
        <option value="unionpay" <?php echo $pg==='unionpay'?'selected':''; ?>>UnionPay</option>
        <option value="alipay" <?php echo $pg==='alipay'?'selected':''; ?>>Alipay</option>
        <option value="tenpay" <?php echo $pg==='tenpay'?'selected':''; ?>>Tenpay</option>
        <option value="wechat" <?php echo $pg==='wechat'?'selected':''; ?>>WeChat</option>
        <option value="bankpay" <?php echo $pg==='bankpay'?'selected':''; ?>>BankPay</option>
    </select>
    <select name="sfl">
        <option value="od_id"   <?php echo $sfl==='od_id'  ?'selected':''; ?>>주문번호</option>
        <option value="mb_id"   <?php echo $sfl==='mb_id'  ?'selected':''; ?>>회원ID</option>
        <option value="od_name" <?php echo $sfl==='od_name'?'selected':''; ?>>주문자명</option>
    </select>
    <input type="text" name="stx" value="<?php echo htmlspecialchars($stx); ?>"
           class="frm_input" placeholder="검색어">
    <input type="submit" class="btn_submit" value="검색">
</form>

<form id="fpplist" method="post" action="./pp_incomplete_action.php">
    <input type="hidden" name="token" value="<?php echo get_write_token('pp_admin_action'); ?>">
    <input type="hidden" name="action" value="">
<div class="tbl_head01 tbl_wrap">
<table>
<caption>PayPal/PayPay 미완료주문 목록</caption>
<thead>
<tr>
    <th><label for="chkall" class="sound_only">전체선택</label>
        <input type="checkbox" id="chkall" onclick="check_all(this.form)"></th>
    <th><?php echo subject_sort_link('od_id'); ?>주문번호</a></th>
    <th>PG</th>
    <th>회원ID</th>
    <th>주문자</th>
    <th>주문금액</th>
    <th><?php echo subject_sort_link('od_status'); ?>상태</a></th>
    <th><?php echo subject_sort_link('od_time'); ?>주문일시</a></th>
    <th>API 확인</th>
    <th>관리</th>
</tr>
</thead>
<tbody>
<?php
$i = 0;
while ($row = sql_fetch_array($list)) {
    $i++;
    $bg   = 'bg' . ($i % 2);
    $color = $row['od_pg'] === 'paypal' ? '#0070ba' : '#ff0033';
    $mode  = $row['od_pg'] === 'paypal'
             ? (($default['de_paypal_mode'] ?? 'sandbox') === 'live' ? 'Live' : 'Sandbox')
             : (($default['de_paypay_mode'] ?? 'staging') === 'production' ? 'Prod' : 'Staging');
    $status_color = match($row['od_status']) {
        '취소','환불' => '#e53e3e',
        '결제완료'    => '#276749',
        default       => '#718096',
    };
?>
<tr class="<?php echo $bg; ?>">
    <td class="td_chk">
        <input type="hidden" name="od_id[<?php echo $i; ?>]"
               value="<?php echo htmlspecialchars($row['od_id']); ?>">
        <input type="checkbox" name="chk[]" value="<?php echo $i; ?>">
    </td>
    <td style="font-size:11px;"><?php echo htmlspecialchars($row['od_id']); ?>
        <?php if ($row['od_test']): ?><span style="color:#e53e3e;font-size:10px;">[TEST]</span><?php endif; ?>
    </td>
    <td class="td_center">
        <strong style="color:<?php echo $color; ?>"><?php echo strtoupper($row['od_pg']); ?></strong>
        <br><span style="font-size:10px;color:#a0aec0;"><?php echo $mode; ?></span>
    </td>
    <td style="font-size:12px;"><?php echo htmlspecialchars($row['mb_id']); ?></td>
    <td><?php echo get_text($row['od_name']); ?><br>
        <span style="font-size:11px;color:#a0aec0;"><?php echo get_text($row['od_tel']); ?></span></td>
    <td class="td_price"><?php echo number_format($row['od_receipt_price']); ?>円</td>
    <td class="td_center">
        <span id="status_<?php echo htmlspecialchars($row['od_id']); ?>"
              style="color:<?php echo $status_color; ?>;">
            <?php echo htmlspecialchars($row['od_status'] ?: '미처리'); ?>
        </span>
    </td>
    <td style="font-size:11px;"><?php echo $row['od_time'] ? date('Y-m-d H:i', strtotime($row['od_time'])) : '-'; ?></td>
    <td class="td_center">
        <button type="button" class="btn btn_03 pp-check-btn" style="font-size:11px;"
                data-od_id="<?php echo htmlspecialchars($row['od_id']); ?>"
                data-pg="<?php echo htmlspecialchars($row['od_pg']); ?>">API확인</button>
    </td>
    <td class="td_mng" style="white-space:nowrap;">
        <?php if (!in_array($row['od_status'], ['취소','환불','결제완료'], true)): ?>
        <button type="button" class="btn btn_01 pp-force-btn" style="font-size:11px;"
                data-od_id="<?php echo htmlspecialchars($row['od_id']); ?>"
                data-pg="<?php echo htmlspecialchars($row['od_pg']); ?>">강제완료</button>
        <?php endif; ?>
        <?php if ($row['od_status'] === '결제완료'): ?>
        <button type="button" class="btn pp-refund-btn"
                style="font-size:11px;background:#553c9a;color:#fff;"
                data-od_id="<?php echo htmlspecialchars($row['od_id']); ?>"
                data-pg="<?php echo htmlspecialchars($row['od_pg']); ?>"
                data-amount="<?php echo (int)$row['od_receipt_price']; ?>">환불</button>
        <?php elseif (!in_array($row['od_status'], ['취소','환불'], true)): ?>
        <button type="button" class="btn pp-cancel-btn"
                style="font-size:11px;background:#dd6b20;color:#fff;"
                data-od_id="<?php echo htmlspecialchars($row['od_id']); ?>"
                data-pg="<?php echo htmlspecialchars($row['od_pg']); ?>">취소</button>
        <?php endif; ?>
        <button type="button" class="btn btn_02 pp-delete-btn" style="font-size:11px;"
                data-od_id="<?php echo htmlspecialchars($row['od_id']); ?>">삭제</button>
    </td>
</tr>
<?php } if ($i === 0): ?>
<tr><td colspan="10" class="empty_table">미완료 PayPal/PayPay 주문이 없습니다.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
<div class="btn_fixed_top">
    <button type="button" id="btn-bulk-cancel" class="btn"
            style="background:#dd6b20;color:#fff;">선택 취소처리</button>
    <button type="button" id="btn-bulk-delete" class="btn btn_02">선택 삭제</button>
</div>
</form>

<?php echo get_paging($config['cf_write_pages'], $page, $total_page,
    "{$_SERVER['SCRIPT_NAME']}?{$qstr}&amp;page="); ?>

<div id="pp-api-result" style="display:none;margin-top:16px;padding:14px;
     border:1px solid #e2e8f0;border-radius:8px;background:#f7fafc;">
    <strong style="font-size:13px;">API 조회 결과</strong>
    <div id="pp-api-result-body" style="font-size:12px;line-height:2;margin-top:8px;"></div>
</div>
</div>
</main>
<script>
(function($){
    var TOKEN  = '<?php echo get_write_token('pp_admin_action'); ?>';
    var ACTURL = './pp_incomplete_action.php';

    function ppPost(data, cb){
        data.token = TOKEN;
        $.ajax({ url:ACTURL, type:'POST', data:data, dataType:'json',
            success:function(r){ cb(null,r); },
            error:function(x){ cb(x.responseText||'network error'); }
        });
    }

    /* API 확인 */
    $(document).on('click','.pp-check-btn',function(){
        var btn=$(this).prop('disabled',true).text('조회중...');
        var od_id=$(this).data('od_id'), pg=$(this).data('pg');
        ppPost({action:'check_status',od_id:od_id,pg:pg},function(e,r){
            btn.prop('disabled',false).text('API확인');
            if(e||r.error){alert(e||r.error);return;}
            var h='<table style="border-collapse:collapse;">';
            $.each(r.data||{},function(k,v){
                h+='<tr><td style="padding:2px 8px;color:#718096;width:150px;">'+k+'</td>'
                  +'<td style="padding:2px 8px;font-weight:500;">'+v+'</td></tr>';
            });
            h+='</table>';
            if(r.action_hint) h+='<div style="margin-top:6px;padding:6px 10px;background:#fef9c3;border-radius:4px;">'+r.action_hint+'</div>';
            $('#pp-api-result-body').html(h);
            $('#pp-api-result').show();
            if(r.data&&r.data['결제상태']) $('#status_'+od_id).text(r.data['결제상태']);
            if(r.data&&r.data['PayPay 상태']) $('#status_'+od_id).text(r.data['PayPay 상태']);
        });
    });

    /* 강제완료 */
    $(document).on('click','.pp-force-btn',function(){
        var od_id=$(this).data('od_id'),pg=$(this).data('pg');
        if(!confirm('['+od_id+']\nAPI 검증 후 강제완료 처리합니다.\n계속하시겠습니까?'))return;
        var btn=$(this).prop('disabled',true).text('처리중...');
        ppPost({action:'force_complete',od_id:od_id,pg:pg},function(e,r){
            btn.prop('disabled',false).text('강제완료');
            if(e||r.error){alert(e||r.error);return;}
            alert(r.message); location.reload();
        });
    });

    /* 환불 */
    $(document).on('click','.pp-refund-btn',function(){
        var od_id=$(this).data('od_id'),pg=$(this).data('pg'),amount=$(this).data('amount');
        var reason=prompt('['+od_id+'] '+pg.toUpperCase()+' 환불\n금액: '+Number(amount).toLocaleString()+'円\n\n환불 사유:','관리자 환불');
        if(reason===null)return;
        var action = 'cancel_paypay';
        if (pg === 'paypal') action = 'refund_paypal';
        else if (pg === 'stripe') action = 'refund_stripe';
        else if (['unionpay','alipay','tenpay','wechat','bankpay'].indexOf(pg) !== -1) action = 'refund_other';
        var btn=$(this).prop('disabled',true).text('처리중...');
        ppPost({action:action,od_id:od_id,pg:pg,amount:amount,reason:reason},function(e,r){
            btn.prop('disabled',false).text('환불');
            if(e||r.error){alert(e||r.error);return;}
            alert(r.message); location.reload();
        });
    });

    /* 취소 */
    $(document).on('click','.pp-cancel-btn',function(){
        var od_id=$(this).data('od_id'),pg=$(this).data('pg');
        if(!confirm('['+od_id+'] 취소 처리합니다.\n쿠폰·포인트가 복원됩니다.'))return;
        var action=pg==='paypay'?'cancel_paypay':'cancel';
        var btn=$(this).prop('disabled',true).text('처리중...');
        ppPost({action:action,od_id:od_id,pg:pg},function(e,r){
            btn.prop('disabled',false).text('취소');
            if(e||r.error){alert(e||r.error);return;}
            alert(r.message); location.reload();
        });
    });

    /* 삭제 */
    $(document).on('click','.pp-delete-btn',function(){
        var od_id=$(this).data('od_id');
        if(!confirm('['+od_id+'] 레코드를 삭제합니다. 되돌릴 수 없습니다.'))return;
        var btn=$(this).prop('disabled',true).text('처리중...');
        ppPost({action:'delete',od_id:od_id},function(e,r){
            btn.prop('disabled',false).text('삭제');
            if(e||r.error){alert(e||r.error);return;}
            location.reload();
        });
    });

    /* 일괄 */
    function bulkAction(action,msg){
        var checked=$('input[name="chk[]"]:checked');
        if(!checked.length){alert('항목을 선택하세요.');return;}
        if(!confirm(checked.length+'개 '+msg))return;
        var ids=[];
        checked.each(function(){
            var idx=$(this).val();
            var oid=$('input[name="od_id['+idx+']"]').val();
            if(oid)ids.push(oid);
        });
        ppPost({action:action,od_ids:ids},function(e,r){
            if(e||r.error){alert(e||r.error);return;}
            alert(r.message); location.reload();
        });
    }
    $('#btn-bulk-cancel').on('click',function(){bulkAction('bulk_cancel','항목을 취소 처리하시겠습니까?\n쿠폰·포인트가 복원됩니다.');});
    $('#btn-bulk-delete').on('click',function(){bulkAction('bulk_delete','항목을 삭제하시겠습니까?');});
})(jQuery);
</script>
<?php admin_layout_end(); ?>
