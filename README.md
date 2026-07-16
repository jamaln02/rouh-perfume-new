# Rouh Perfume

Frontend storefront for Rouh perfumes built with React + Vite + TypeScript.

## Local Run

- Frontend: `npm run dev`
- Backend: `cd backend && php artisan serve --host=127.0.0.1 --port=8000`
- Frontend URL: `http://127.0.0.1:8080`
- Backend URL: `http://127.0.0.1:8000`

## Automated Checks

- `npm run lint`
- `npm run test`
- `npm run build`
- `npm run verify`

`npm run verify` intentionally excludes Playwright E2E and keeps browser testing manual.

## Manual Test Checklist

1. Open `http://127.0.0.1:8080` and confirm homepage loads.
2. Open `/shop` and confirm products appear.
3. Open `/auth` and test sign up or sign in.
4. Open `/track` and confirm order tracking form appears.
5. Open `/admin` while logged out and confirm redirect to `/auth`.
6. Log in as admin and confirm dashboard, products, categories, orders, users, reviews, and coupons pages load.
7. In checkout flow, confirm coupon validation and order creation work.

## Default Admin

- Email: `admin@rouh.local`
- Password: `secret123`
- Recreate/update admin: `cd backend && php artisan rouh:create-admin`

## Optional E2E

Playwright tests are available via `npm run test:e2e`, but they require local Playwright browser binaries to be installed successfully on the machine.
