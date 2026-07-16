import { expect, test } from "@playwright/test";

test("home and public routes render", async ({ page }) => {
  await page.goto("/");
  await expect(page).toHaveURL(/\/$/);
  await expect(page.locator('a[href="/shop"]').first()).toBeVisible();

  await page.goto("/shop");
  await expect(page).toHaveURL(/\/shop$/);
  await expect(page.locator("body")).toContainText(/عطر|Perfume|منتج|Product/);

  await page.goto("/track");
  await expect(page).toHaveURL(/\/track$/);
  await expect(page.locator("input").first()).toBeVisible();
});

test("admin route redirects when unauthenticated", async ({ page }) => {
  await page.goto("/admin");
  await expect(page).toHaveURL(/\/auth$/);
});

test("user can sign up then sign out", async ({ page }) => {
  const email = `e2e-${Date.now()}@rouh.test`;

  await page.goto("/auth");
  await page.getByRole("button", { name: /إنشاء حساب|Sign Up/ }).first().click();

  await page.locator("#name").fill("E2E User");
  await page.locator("#email").fill(email);
  await page.locator("#password").fill("secret123");
  await page.locator('form button[type="submit"]').click();

  await expect(page).toHaveURL(/\/$/);

  await page.getByRole("button", { name: "Account" }).click();
  await page.getByText(/تسجيل الخروج|Sign Out/).click();
  await expect(page.getByRole("link", { name: "Sign In" })).toBeVisible();
});
