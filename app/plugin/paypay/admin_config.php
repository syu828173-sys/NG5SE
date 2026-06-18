<?php
/**
 * PayPay 관리자 설정 UI
 * app/plugin/paypay/admin_config.php
 */
if (!defined('_GNUBOARD_')) exit;
?>
        <tr>
            <th scope="row" colspan="2" style="background:#fff0f0;padding:8px 14px;font-size:13px;font-weight:700;color:#c53030;">
                🅿 PayPay 결제 설정 (日本)
            </th>
        </tr>
        <tr>
            <th scope="row">PayPay 사용</th>
            <td>
                <?php echo help("PayPay QR 결제 (일본 전용).\ndeveloper.paypay.ne.jp 에서 API Key와 Secret을 발급받으세요.\nStaging에서 테스트 후 Production으로 전환하세요."); ?>
                <label><input type="radio" name="de_paypay_use" value="1"
                    <?php echo !empty($default['de_paypay_use']) ? 'checked' : ''; ?>> 사용</label>
                &nbsp;&nbsp;
                <label><input type="radio" name="de_paypay_use" value="0"
                    <?php echo  empty($default['de_paypay_use']) ? 'checked' : ''; ?>> 사용안함</label>
            </td>
        </tr>
        <tr class="pp_paypay_key_row">
            <th scope="row">결제 모드</th>
            <td>
                <label><input type="radio" name="de_paypay_mode" value="staging"
                    <?php echo ($default['de_paypay_mode'] ?? 'staging') !== 'production' ? 'checked' : ''; ?>>
                    Staging <small>(테스트)</small></label>
                &nbsp;&nbsp;
                <label><input type="radio" name="de_paypay_mode" value="production"
                    <?php echo ($default['de_paypay_mode'] ?? '') === 'production' ? 'checked' : ''; ?>>
                    <strong style="color:#c53030;">Production (실결제)</strong></label>
                <?php if (($default['de_paypay_mode'] ?? '') === 'production'): ?>
                &nbsp;<span style="color:#c53030;font-size:11px;">⚠ 실결제 중</span>
                <?php endif; ?>
            </td>
        </tr>
        <tr class="pp_paypay_key_row">
            <th scope="row"><label for="de_paypay_api_key">API Key</label></th>
            <td>
                <input type="text" name="de_paypay_api_key" id="de_paypay_api_key"
                       value="<?php echo get_sanitize_input($default['de_paypay_api_key'] ?? ''); ?>"
                       class="frm_input" size="50" maxlength="200" autocomplete="off">
            </td>
        </tr>
        <tr class="pp_paypay_key_row">
            <th scope="row"><label for="de_paypay_api_secret">API Secret</label></th>
            <td>
                <input type="password" name="de_paypay_api_secret" id="de_paypay_api_secret"
                       value="<?php echo get_sanitize_input($default['de_paypay_api_secret'] ?? ''); ?>"
                       class="frm_input" size="50" maxlength="200" autocomplete="new-password">
                <button type="button" class="btn_frmline"
                    onclick="(function(b){var e=document.getElementById('de_paypay_api_secret');e.type=e.type==='password'?'text':'password';b.textContent=e.type==='password'?'보기':'숨기기';})(this)">보기</button>
            </td>
        </tr>
        <tr class="pp_paypay_key_row">
            <th scope="row"><label for="de_paypay_merchant_id">Merchant ID <small>(선택)</small></label></th>
            <td>
                <?php echo help("X-ASSUME-MERCHANT 헤더값. 미입력해도 동작합니다."); ?>
                <input type="text" name="de_paypay_merchant_id" id="de_paypay_merchant_id"
                       value="<?php echo get_sanitize_input($default['de_paypay_merchant_id'] ?? ''); ?>"
                       class="frm_input" size="30" maxlength="100" autocomplete="off">
            </td>
        </tr>
        <script>
        (function($){
            function ppPaypayToggle(){ $('.pp_paypay_key_row').toggle($('input[name="de_paypay_use"]:checked').val()==='1'); }
            ppPaypayToggle();
            $('input[name="de_paypay_use"]').on('change', ppPaypayToggle);
        })(jQuery);
        </script>
