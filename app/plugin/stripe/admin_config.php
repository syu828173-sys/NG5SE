<?php
if (!defined('_GNUBOARD_')) exit;
?>
        <tr>
            <th scope="row" colspan="2" style="background:#f6f5ff;padding:8px 14px;font-size:13px;font-weight:700;color:#4c51bf;">
                ⬛ Stripe Checkout 설정
            </th>
        </tr>
        <tr>
            <th scope="row">Stripe 사용</th>
            <td>
                <?php echo help("Stripe Checkout을 이용한 해외 카드 결제입니다.\n스트라이프 대시보드에서 API 키를 발급받아 입력해주세요."); ?>
                <label><input type="radio" name="de_stripe_use" value="1"
                    <?php echo !empty($default['de_stripe_use']) ? 'checked' : ''; ?>> 사용</label>
                &nbsp;&nbsp;
                <label><input type="radio" name="de_stripe_use" value="0"
                    <?php echo empty($default['de_stripe_use']) ? 'checked' : ''; ?>> 사용안함</label>
            </td>
        </tr>
        <tr class="stripe_key_row">
            <th scope="row">Stripe 모드</th>
            <td>
                <label><input type="radio" name="de_stripe_mode" value="test"
                    <?php echo ($default['de_stripe_mode'] ?? 'test') !== 'live' ? 'checked' : ''; ?>> 테스트</label>
                &nbsp;&nbsp;
                <label><input type="radio" name="de_stripe_mode" value="live"
                    <?php echo ($default['de_stripe_mode'] ?? '') === 'live' ? 'checked' : ''; ?>> 실결제</label>
                <?php if (($default['de_stripe_mode'] ?? '') === 'live'): ?>
                &nbsp;<span style="color:#c53030;font-size:11px;">⚠ 실결제 중</span>
                <?php endif; ?>
            </td>
        </tr>
        <tr class="stripe_key_row">
            <th scope="row"><label for="de_stripe_publishable_key">Publishable Key</label></th>
            <td>
                <input type="text" name="de_stripe_publishable_key" id="de_stripe_publishable_key"
                       value="<?php echo get_sanitize_input($default['de_stripe_publishable_key'] ?? ''); ?>"
                       class="frm_input" size="60" maxlength="255" autocomplete="off">
            </td>
        </tr>
        <tr class="stripe_key_row">
            <th scope="row"><label for="de_stripe_secret_key">Secret Key</label></th>
            <td>
                <input type="password" name="de_stripe_secret_key" id="de_stripe_secret_key"
                       value="<?php echo get_sanitize_input($default['de_stripe_secret_key'] ?? ''); ?>"
                       class="frm_input" size="60" maxlength="255" autocomplete="new-password">
                <button type="button" class="btn_frmline"
                    onclick="(function(b){var e=document.getElementById('de_stripe_secret_key');e.type=e.type==='password'?'text':'password';b.textContent=e.type==='password'?'보기':'숨기기';})(this)">보기</button>
            </td>
        </tr>
        <tr class="stripe_key_row">
            <th scope="row"><label for="de_stripe_webhook_secret">Webhook Secret</label></th>
            <td>
                <input type="password" name="de_stripe_webhook_secret" id="de_stripe_webhook_secret"
                       value="<?php echo get_sanitize_input($default['de_stripe_webhook_secret'] ?? ''); ?>"
                       class="frm_input" size="60" maxlength="255" autocomplete="new-password">
                <button type="button" class="btn_frmline"
                    onclick="(function(b){var e=document.getElementById('de_stripe_webhook_secret');e.type=e.type==='password'?'text':'password';b.textContent=e.type==='password'?'보기':'숨기기';})(this)">보기</button>
                <div style="margin-top:6px;color:#555;font-size:12px;">웹훅 URL: <?php echo G5_SHOP_URL . '/shop/stripe_webhook.php'; ?></div>
            </td>
        </tr>
        <script>
        (function($){
            function stripeToggle(){ $('.stripe_key_row').toggle($('input[name="de_stripe_use"]:checked').val()==='1'); }
            stripeToggle();
            $('input[name="de_stripe_use"]').on('change', stripeToggle);
        })(jQuery);
        </script>
