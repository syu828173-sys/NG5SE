Stripe 로컬 E2E 설정 및 실행 가이드

요약
- 목적: 로컬 개발환경에서 Stripe Checkout 및 webhook을 E2E로 검증
- 필요: Stripe CLI 설치, ngrok(선택), Stripe 테스트 계정

설치 (Windows PowerShell 예)

1) Stripe CLI 설치 (scoop 또는 수동)
```powershell
scoop install stripe/stripe-cli/stripe
# 또는 https://stripe.com/docs/stripe-cli#install
```

2) ngrok 설치 (선택)
```powershell
# https://ngrok.com/download 에서 Windows 다운로드 후 설치
```

3) 프로젝트에서 webhook endpoint 준비
- 예: `http://localhost/shop/stripe_webhook.php` (웹서버가 실행 중이어야 함)

4) Stripe CLI로 listen & forward
- Stripe CLI 사용 권장: 자동으로 이벤트를 Stripe Dashboard에 전달해 줌
```powershell
stripe login    # 브라우저에서 로그인
stripe listen --forward-to "http://localhost/shop/stripe_webhook.php"
```
- 명령 실행 후 표시되는 `Webhook signing secret`을 `data/stripe_webhook_secret.txt`에 저장하거나, 관리자 설정에 입력

5) Checkout 테스트
- 로컬에서 Checkout 세션을 생성하는 코드를 실행하고, 결제 테스트 카드(예: 4242 4242 4242 4242)를 사용
- 결제 완료 후 `checkout.session.completed` 이벤트가 webhook으로 전달되는지 확인

팁
- ngrok 대신 Stripe CLI의 `listen`을 권장합니다(한번 로그인하면 간편).
- Stripe 테스트 키는 `data/stripe_credentials.json`에 저장하고 `stripe.lib.php`에서 로드하도록 구성하세요.

문제 해결
- 웹훅 미수신: 방화벽, 포트, 또는 웹서버가 요청을 받아들이는지 확인
- Stripe CLI 권한 문제: `stripe login`으로 재인증

끝.
