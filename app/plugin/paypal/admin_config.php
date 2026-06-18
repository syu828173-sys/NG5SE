<?php
/**
 * PayPal 관리자 설정 UI
 * app/plugin/paypal/admin_config.php
 */
if (!defined('_GNUBOARD_')) exit;
?>
        <tr>
            <th scope="row" colspan="2" style="background:#ebf5fb;padding:8px 14px;font-size:13px;font-weight:700;color:#1a6fa0;">
                ⬛ PayPal 결제 설정
            </th>
        </tr>
        <tr>
            <th scope="row">PayPal 사용</th>
            <td>
                <?php echo help("PayPal REST API v2 해외카드 결제.\ndeveloper.paypal.com → My Apps &amp; Credentials → 앱 생성 후 발급"); ?>
                <label><input type="radio" name="de_paypal_use" value="1"
                    <?php echo !empty($default['de_paypal_use']) ? 'checked' : ''; ?>> 사용</label>
                &nbsp;&nbsp;
                <label><input type="radio" name="de_paypal_use" value="0"
                    <?php echo  empty($default['de_paypal_use']) ? 'checked' : ''; ?>> 사용안함</label>
            </td>
        </tr>
        <tr class="pp_paypal_key_row">
            <th scope="row">결제 모드</th>
            <td>
                <label><input type="radio" name="de_paypal_mode" value="sandbox"
                    <?php echo ($default['de_paypal_mode'] ?? 'sandbox') !== 'live' ? 'checked' : ''; ?>>
                    Sandbox <small>(테스트)</small></label>
                &nbsp;&nbsp;
                <label><input type="radio" name="de_paypal_mode" value="live"
                    <?php echo ($default['de_paypal_mode'] ?? '') === 'live' ? 'checked' : ''; ?>>
                    <strong style="color:#c53030;">Live (실결제)</strong></label>
                <?php if (($default['de_paypal_mode'] ?? '') === 'live'): ?>
                &nbsp;<span style="color:#c53030;font-size:11px;">⚠ 실결제 중</span>
                <?php endif; ?>
            </td>
        </tr>
        <tr class="pp_paypal_key_row">
            <th scope="row"><label for="de_paypal_client_id">Client ID</label></th>
            <td>
                <input type="text" name="de_paypal_client_id" id="de_paypal_client_id"
                       value="<?php echo get_sanitize_input($default['de_paypal_client_id'] ?? ''); ?>"
                       class="frm_input" size="60" maxlength="200" autocomplete="off">
            </td>
        </tr>
        <tr class="pp_paypal_key_row">
            <th scope="row"><label for="de_paypal_secret">Secret Key</label></th>
            <td>
                <input type="password" name="de_paypal_secret" id="de_paypal_secret"
                       value="<?php echo get_sanitize_input($default['de_paypal_secret'] ?? ''); ?>"
                       class="frm_input" size="60" maxlength="200" autocomplete="new-password">
                <button type="button" class="btn_frmline"
                    onclick="(function(b){var e=document.getElementById('de_paypal_secret');e.type=e.type==='password'?'text':'password';b.textContent=e.type==='password'?'보기':'숨기기';})(this)">보기</button>
            </td>
        </tr>
        <script>
        (function($){
            function ppPaypalToggle(){ $('.pp_paypal_key_row').toggle($('input[name="de_paypal_use"]:checked').val()==='1'); }
            ppPaypalToggle();
            $('input[name="de_paypal_use"]').on('change', ppPaypalToggle);
        })(jQuery);
        </script>
