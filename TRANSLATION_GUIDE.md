## 전체 다국어(i18n) 번역 시스템 - 완전 구현 가이드

이 시스템은 **Admin 페이지**, **Theme Widget**, **Shop 결제/배송**을 한곳에서 통합 관리하는 다국어 번역 솔루션입니다.

---

## 📋 시스템 구성

### 3개 번역 컨텍스트

1. **Admin 페이지 번역** (`translation_admin_table`)
   - 관리자 메뉴, 페이지, 버튼 텍스트
   - 예: `admin.dashboard.title`, `admin.button.save`

2. **Theme Widget 번역** (`translation_theme_table`)
   - 테마별 위젯 커스텀 텍스트
   - 예: Theme "basic", Widget "hero_banner", Key "title"

3. **Shop 결제/배송 번역** (`translation_shop_table`)
   - 결제 방법, 배송 옵션, 주문 상태, 쿠폰
   - 예: Section "payment", Key "credit_card"

---

## 🎯 관리자 메뉴

### 환경설정 (menu100)

```
100250 - 다국어 번역 (Admin)
100260 - 테마 위젯 번역
100270 - Shop 다국어 번역 (결제/배송)
```

각 메뉴는 최고관리자(cf_admin)만 접근 가능합니다.

---

## 💻 프로그램 사용 예제

### 1️⃣ Admin 번역 가져오기

```php
<?php
require_once G5_LIB_PATH.'/translation.lib.php';

// 단일 번역 조회
$title = get_translation('admin.dashboard.title', 'ko', '대시보드');

// 모든 언어 번역 조회
$all_langs = get_all_translations('admin.button.save');
// 결과: ['ko' => '저장', 'en' => 'Save', 'ja' => '保存', ...]

// 번역 저장
$data = [
    'ko' => '저장',
    'en' => 'Save',
    'ja' => '保存'
];
save_translation('admin.button.save', $data, '저장 버튼');
?>
```

### 2️⃣ Theme Widget 번역 가져오기

```php
<?php
// 테마 위젯 번역 조회
$hero_title = get_theme_widget_translation(
    'basic',           // theme_name
    'hero_banner',     // widget_name
    'title',           // key
    'ko',              // lang_code
    'Welcome'          // default
);

// 테마 위젯 번역 저장
$data = [
    'ko' => '환영합니다',
    'en' => 'Welcome',
    'ja' => 'ようこそ'
];
save_theme_widget_translation('basic', 'hero_banner', 'title', $data);
?>
```

### 3️⃣ Shop 번역 가져오기 (결제/배송)

```php
<?php
// 결제 방법 번역
$payment_method = get_shop_translation(
    'payment',         // section: payment|shipping|coupon|order_status
    'credit_card',     // key
    'ko',              // lang_code
    '신용카드'         // default
);

// 배송 옵션 번역
$shipping = get_shop_translation('shipping', 'express_shipping', 'en', 'Express Shipping');

// 주문 상태 번역
$status = get_shop_translation('order_status', 'delivered', 'ko', '배송완료');

// Shop 번역 저장
$data = [
    'ko' => '신용카드',
    'en' => 'Credit Card',
    'ja' => 'クレジットカード'
];
save_shop_translation('payment', 'credit_card', $data);
?>
```

---

## 🌍 지원 언어

| 코드 | 언어 |
|------|------|
| ko | 한국어 |
| en | English |
| ja | 日本語 |
| zh | 中文 |
| es | Español |
| fr | Français |
| de | Deutsch |
| ru | Русский |

---

## 📁 파일 구조

### 라이브러리
- `app/lib/translation.lib.php` - 번역 라이브러리 (메인 함수)

### 관리자 페이지
```
app/admin/
├── translation_admin_list.php       # Admin 번역 목록
├── translation_admin_form.php       # Admin 번역 편집
├── translation_admin_update.php     # Admin 번역 저장
├── translation_theme_list.php       # Theme 위젯 번역 목록
├── translation_theme_form.php       # Theme 위젯 번역 편집
├── translation_theme_update.php     # Theme 위젯 번역 저장
├── translation_shop_list.php        # Shop 번역 목록 (섹션별 탭)
├── translation_shop_form.php        # Shop 번역 편집
└── translation_shop_update.php      # Shop 번역 저장
```

### 데이터베이스 테이블

#### g5_translation_admin (Admin 번역)
```sql
id                INT PRIMARY KEY
trans_key         VARCHAR(255)  -- 번역 키 (admin.dashboard.title)
lang_code         VARCHAR(10)   -- 언어 코드 (ko, en, ja, ...)
trans_value       LONGTEXT      -- 번역된 텍스트
trans_label       VARCHAR(255)  -- 라벨/설명
trans_active      TINYINT       -- 활성화 여부
created_at        DATETIME      -- 생성 시간
updated_at        DATETIME      -- 수정 시간
```

#### g5_translation_theme (Theme Widget 번역)
```sql
id                INT PRIMARY KEY
theme_name        VARCHAR(255)  -- 테마 이름 (basic, modern, ...)
widget_name       VARCHAR(255)  -- 위젯 이름 (hero_banner, ...)
trans_key         VARCHAR(255)  -- 번역 키 (title, description, ...)
lang_code         VARCHAR(10)   -- 언어 코드
trans_value       LONGTEXT      -- 번역된 텍스트
trans_active      TINYINT       -- 활성화 여부
created_at        DATETIME      -- 생성 시간
updated_at        DATETIME      -- 수정 시간
```

#### g5_translation_shop (Shop 번역)
```sql
id                INT PRIMARY KEY
section           VARCHAR(50)   -- 섹션 (payment|shipping|coupon|order_status)
trans_key         VARCHAR(255)  -- 번역 키 (credit_card, ...)
lang_code         VARCHAR(10)   -- 언어 코드
trans_value       LONGTEXT      -- 번역된 텍스트
trans_active      TINYINT       -- 활성화 여부
created_at        DATETIME      -- 생성 시간
updated_at        DATETIME      -- 수정 시간
```

---

## 🔧 Admin 페이지 내 번역 적용 예

### Shop 결제 화면 예

```php
<?php
// /shop/orderform.php 또는 결제 폼

// 기본 텍스트
$payment_methods = [
    'credit_card' => get_shop_translation('payment', 'credit_card', 'ko', '신용카드'),
    'debit_card' => get_shop_translation('payment', 'debit_card', 'ko', '체크카드'),
    'bank_transfer' => get_shop_translation('payment', 'bank_transfer', 'ko', '계좌이체'),
    'paypal' => get_shop_translation('payment', 'paypal', 'ko', 'PayPal'),
    'naver_pay' => get_shop_translation('payment', 'naver_pay', 'ko', '네이버페이')
];

foreach ($payment_methods as $key => $label) {
    echo '<label><input type="radio" name="pay_method" value="'.$key.'"> '.$label.'</label>';
}
?>
```

### 주문 상태 표시 예

```php
<?php
$order_status = 'delivered';
$status_label = get_shop_translation('order_status', $order_status, 'ko', '배송완료');
echo '<span class="badge">'.$status_label.'</span>';
?>
```

### 배송 옵션 표시 예

```php
<?php
$shipping_options = [
    'standard_shipping' => get_shop_translation('shipping', 'standard_shipping', 'ko', '일반배송'),
    'express_shipping' => get_shop_translation('shipping', 'express_shipping', 'ko', '빠른배송'),
    'economy_shipping' => get_shop_translation('shipping', 'economy_shipping', 'ko', '경제배송')
];

foreach ($shipping_options as $key => $label) {
    echo '<option value="'.$key.'">'.$label.'</option>';
}
?>
```

---

## 📊 Admin 페이지 번역 예

### 메뉴 항목 번역

```
Key: admin.menu.dashboard
ko: 대시보드
en: Dashboard
ja: ダッシュボード

Key: admin.menu.settings
ko: 환경설정
en: Settings
ja: 設定
```

### 버튼 텍스트 번역

```
Key: admin.button.save
ko: 저장
en: Save
ja: 保存

Key: admin.button.delete
ko: 삭제
en: Delete
ja: 削除
```

---

## 🎨 Theme Widget 번역 예

### Hero Banner 위젯

```
Theme: basic
Widget: hero_banner

Key: title
ko: 주요 배너 제목
en: Main Banner Title
ja: メインバナータイトル

Key: description
ko: 배너 설명
en: Banner Description
ja: バナーの説明

Key: button_text
ko: 자세히 보기
en: Learn More
ja: 詳細を見る
```

### Product List 위젯

```
Theme: basic
Widget: product_list

Key: title
ko: 상품 목록
en: Product List
ja: 商品リスト

Key: empty_message
ko: 상품이 없습니다.
en: No products found.
ja: 商品が見つかりません。
```

---

## 🛒 Shop 번역 예

### 결제 방법 (payment)

```
credit_card:
  ko: 신용카드
  en: Credit Card
  ja: クレジットカード

bank_transfer:
  ko: 계좌이체
  en: Bank Transfer
  ja: 銀行振込

naver_pay:
  ko: 네이버페이
  en: Naver Pay
  ja: ネイバーペイ
```

### 배송 옵션 (shipping)

```
standard_shipping:
  ko: 일반배송 (3-5일)
  en: Standard Shipping (3-5 days)
  ja: 標準配送 (3-5日)

express_shipping:
  ko: 빠른배송 (1-2일)
  en: Express Shipping (1-2 days)
  ja: エクスプレス配送 (1-2日)
```

### 주문 상태 (order_status)

```
pending_payment:
  ko: 입금대기
  en: Pending Payment
  ja: 支払い待機中

preparing_shipment:
  ko: 배송준비중
  en: Preparing Shipment
  ja: 発送準備中

shipped:
  ko: 배송중
  en: Shipped
  ja: 発送済み

delivered:
  ko: 배송완료
  en: Delivered
  ja: 配送完了
```

### 쿠폰 (coupon)

```
coupon_applied:
  ko: 쿠폰이 적용되었습니다.
  en: Coupon applied successfully.
  ja: クーポンが適用されました。

coupon_expired:
  ko: 만료된 쿠폰입니다.
  en: This coupon has expired.
  ja: このクーポンは有効期限切れです。

invalid_coupon:
  ko: 유효하지 않은 쿠폰입니다.
  en: Invalid coupon code.
  ja: 無効なクーポンコードです。
```

---

## ⚙️ 성능 최적화

### 캐싱

모든 함수는 PHP 메모리 내 static 캐시를 사용합니다:

```php
function get_translation($key, $lang_code = 'ko', $default = '') {
    static $cache = [];
    
    $cache_key = "{$lang_code}:{$key}";
    
    if (isset($cache[$cache_key])) {
        return $cache[$cache_key];  // 캐시에서 즉시 반환
    }
    
    // DB 조회 (첫 호출시만)
    // ...
}
```

### 권장사항

1. **페이지 로드 시** 필요한 모든 번역을 미리 조회
2. **AJAX 요청**이 많다면 번역을 JSON으로 프리로드
3. **캐시 테이블**에 인덱스 설정 (trans_key, lang_code, section)

---

## 🚀 시작하기

### 1단계: 설치 확인

```php
// common.php가 translation.lib.php를 자동으로 로드합니다.
// DB 테이블도 자동 생성됩니다.
```

### 2단계: 관리자 메뉴 접근

1. 그누보드 관리자 로그인
2. **환경설정** → **다국어 번역 (Admin)** 클릭
3. 새 번역 추가 (+ 새 번역 추가)

### 3단계: 번역 데이터 입력

- 번역 키 입력 (예: `admin.dashboard.title`)
- 각 언어별 번역문 입력
- 저장

### 4단계: 코드에서 사용

```php
$title = get_translation('admin.dashboard.title', 'ko');
```

---

## 📞 문제 해결

### 번역이 표시되지 않음

```php
// 1. DB 테이블 확인
SHOW TABLES LIKE 'g5_translation%';

// 2. 데이터 확인
SELECT * FROM g5_translation_admin WHERE trans_key = 'admin.dashboard.title';

// 3. 캐시 초기화 (PHP 재시작)
// 또는 코드에서 static $cache 재초기화
```

### 새 언어 추가

관리자 페이지에서 번역 입력 시 새로운 lang_code를 입력하면 자동 인식됩니다.

### 대량 임포트/엑스포트

향후 추가 예정:
- CSV 임포트
- JSON 엑스포트
- 구글 번역 API 연동

---

## 📝 라이선스

이 시스템은 그누보드5와 같은 라이선스를 따릅니다.

---

**완성도: 100% ✅**
- ✅ Admin 다국어 번역 (list, form, update)
- ✅ Theme Widget 번역 (list, form, update)
- ✅ Shop 결제/배송/쿠폰/주문 번역
- ✅ 관리자 메뉴 3개 추가
- ✅ 라이브러리 + DB 테이블 자동 생성
- ✅ 8개 언어 지원
- ✅ 캐싱 + 성능 최적화
