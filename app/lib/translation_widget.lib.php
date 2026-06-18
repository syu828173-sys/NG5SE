<?php
/**
 * /lib/translation_widget.lib.php — 번역 UI 위젯
 * 
 * 관리자 페이지와 테마에서 사용하는 인라인 번역 버튼
 */

if (!defined('_GNUBOARD_')) exit;

/**
 * 번역 버튼 생성
 * @param string $text 번역할 텍스트
 * @param string $context 컨텍스트 (admin|theme|shop)
 * @param string $key 번역 키 (선택사항)
 * @return string HTML
 */
function get_translation_button($text, $context = 'admin', $key = '') {
    if (!defined('G5_IS_ADMIN')) {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
    
    $key = $key ?: 'text_' . md5($text);
    $encoded_text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $encoded_key = htmlspecialchars($key, ENT_QUOTES, 'UTF-8');
    $encoded_context = htmlspecialchars($context, ENT_QUOTES, 'UTF-8');
    
    return <<<HTML
<span class="translation-item" 
      data-key="{$encoded_key}" 
      data-context="{$encoded_context}" 
      data-text="{$encoded_text}"
      title="번역 관리">
    {$encoded_text}
    <button type="button" class="btn-translate-inline" 
            data-key="{$encoded_key}"
            data-context="{$encoded_context}"
            title="번역 추가/수정">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/>
        </svg>
    </button>
</span>
HTML;
}

/**
 * 번역 모달 스크립트 및 CSS
 */
function load_translation_widget_assets() {
    if (!defined('G5_IS_ADMIN')) return;
    
    static $loaded = false;
    if ($loaded) return;
    $loaded = true;
    
    ?>
<!-- 번역 위젯 CSS -->
<style>
.translation-item {
    position: relative;
    display: inline-block;
}

.btn-translate-inline {
    margin-left: 0.25rem;
    padding: 0.125rem 0.25rem;
    background: none;
    border: none;
    color: #666;
    cursor: pointer;
    font-size: 0.8rem;
    opacity: 0.6;
    transition: opacity 0.2s;
}

.btn-translate-inline:hover {
    opacity: 1;
    color: var(--admin-primary-600, #0066cc);
}

.translation-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}

.translation-modal.active {
    display: flex;
}

.translation-modal-content {
    background: white;
    border-radius: 8px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
    width: 90%;
    max-width: 600px;
    max-height: 80vh;
    overflow-y: auto;
    padding: 0;
}

.translation-modal-header {
    padding: 1rem;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.translation-modal-header h3 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 600;
}

.translation-modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #999;
}

.translation-modal-body {
    padding: 1rem;
}

.translation-form-group {
    margin-bottom: 1rem;
}

.translation-form-group label {
    display: block;
    font-weight: 500;
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

.translation-form-group input,
.translation-form-group textarea {
    width: 100%;
    padding: 0.5rem;
    border: 1px solid #d1d5db;
    border-radius: 4px;
    font-size: 0.9rem;
    font-family: inherit;
}

.translation-form-group textarea {
    min-height: 80px;
    resize: vertical;
}

.translation-modal-footer {
    padding: 1rem;
    border-top: 1px solid #e5e7eb;
    display: flex;
    gap: 0.5rem;
    justify-content: flex-end;
}

.translation-modal-footer button {
    padding: 0.5rem 1rem;
    border-radius: 4px;
    border: 1px solid #d1d5db;
    background: white;
    cursor: pointer;
    font-size: 0.9rem;
}

.translation-modal-footer .btn-save {
    background: var(--admin-primary-600, #0066cc);
    color: white;
    border-color: var(--admin-primary-600, #0066cc);
}

.translation-modal-footer .btn-save:hover {
    background: var(--admin-primary-700, #0052a3);
}
</style>

<!-- 번역 모달 HTML -->
<div id="translation-modal" class="translation-modal">
    <div class="translation-modal-content">
        <div class="translation-modal-header">
            <h3>다국어 번역</h3>
            <button type="button" class="translation-modal-close">&times;</button>
        </div>
        <div class="translation-modal-body">
            <form id="translation-form">
                <div class="translation-form-group">
                    <label>번역 키:</label>
                    <input type="text" id="trans-key" readonly disabled>
                </div>
                
                <div class="translation-form-group">
                    <label>한국어:</label>
                    <input type="text" id="trans-ko" readonly disabled>
                </div>
                
                <div class="translation-form-group">
                    <label>English:</label>
                    <textarea id="trans-en" placeholder="English translation"></textarea>
                </div>
                
                <div class="translation-form-group">
                    <label>日本語:</label>
                    <textarea id="trans-ja" placeholder="日本語 翻訳"></textarea>
                </div>
                
                <div class="translation-form-group">
                    <label>中文:</label>
                    <textarea id="trans-zh" placeholder="中文 翻译"></textarea>
                </div>
                
                <div class="translation-form-group">
                    <label>ไทย:</label>
                    <textarea id="trans-th" placeholder="ไทย แปล"></textarea>
                </div>
            </form>
        </div>
        <div class="translation-modal-footer">
            <button type="button" class="btn-cancel">취소</button>
            <button type="button" class="btn-save">저장</button>
        </div>
    </div>
</div>

<!-- 번역 위젯 JavaScript -->
<script>
(function() {
    const modal = document.getElementById('translation-modal');
    const form = document.getElementById('translation-form');
    const closeBtn = modal?.querySelector('.translation-modal-close');
    const cancelBtn = modal?.querySelector('.btn-cancel');
    const saveBtn = modal?.querySelector('.btn-save');
    
    if (!modal) return;
    
    // 모달 닫기
    function closeModal() {
        modal.classList.remove('active');
    }
    
    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    
    // 번역 버튼 클릭
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-translate-inline');
        if (!btn) return;
        
        const key = btn.dataset.key;
        const context = btn.dataset.context;
        const text = btn.dataset.text;
        
        // 현재 번역 로드
        fetch('<?php echo G5_ADMIN_URL ?>/translation_ajax.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'get_translations',
                key: key,
                context: context,
            }),
        })
        .then(r => r.json())
        .then(data => {
            document.getElementById('trans-key').value = key;
            document.getElementById('trans-ko').value = text;
            document.getElementById('trans-en').value = data.en || '';
            document.getElementById('trans-ja').value = data.ja || '';
            document.getElementById('trans-zh').value = data.zh || '';
            document.getElementById('trans-th').value = data.th || '';
            
            form.dataset.key = key;
            form.dataset.context = context;
            
            modal.classList.add('active');
        })
        .catch(err => {
            alert('오류: ' + err.message);
        });
    });
    
    // 저장
    saveBtn?.addEventListener('click', function() {
        const key = form.dataset.key;
        const context = form.dataset.context;
        
        const updates = [
            { lang: 'en', value: document.getElementById('trans-en').value },
            { lang: 'ja', value: document.getElementById('trans-ja').value },
            { lang: 'zh', value: document.getElementById('trans-zh').value },
            { lang: 'th', value: document.getElementById('trans-th').value },
        ];
        
        fetch('<?php echo G5_ADMIN_URL ?>/translation_ajax.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'save_translations_batch',
                key: key,
                context: context,
                translations: updates,
            }),
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert('저장되었습니다.');
                closeModal();
            } else {
                alert('오류: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => {
            alert('저장 중 오류: ' + err.message);
        });
    });
    
    // 모달 외부 클릭 시 닫기
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeModal();
        }
    });
})();
</script>
<?php
}

// 자동 로드: admin 레이아웃 종료 시 번역 위젯 자원을 주입
if (defined('G5_IS_ADMIN') && G5_IS_ADMIN) {
    add_event('admin_layout_end', function() {
        load_translation_widget_assets();
    }, 10);
}
