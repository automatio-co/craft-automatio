// Works the plugin in a real Craft with a real browser. See .github/workflows/tests.yml.
import assert from "node:assert/strict";
import { chromium } from "playwright";
import { checkDesk, saveTemplateDraft } from "../automatio-php/testing/desk-check.mjs";
import { execFileSync } from "node:child_process";

const base = process.env.SITE ?? "http://127.0.0.1:8080";
const browser = await chromium.launch();

async function signIn(name) {
  const page = await (await browser.newContext({ viewport: { width: 1360, height: 900 } })).newPage();
  page.on("pageerror", (error) => console.log("page error:", error.message.slice(0, 300)));
  await page.goto(`${base}/admin/login`);
  await page.locator('input[name="username"], .login-username').first().fill(name);
  await page.locator('input[type="password"]').first().fill("Test-password-1");
  await page.locator('button[type="submit"]').first().click();
  await page.waitForURL((url) => !url.pathname.includes("login"));
  return page;
}

const read = (page) =>
  page.evaluate(async () => {
    const body = new URLSearchParams({ do: "read", text: "https://example.com", [window.Craft.csrfTokenName]: window.Craft.csrfTokenValue });
    const response = await fetch(window.Craft.getActionUrl("automatio-research/desk/run"), { method: "POST", headers: { accept: "application/json" }, body });
    return [response.status, await response.text()];
  });

let page;
try {
  page = await signIn("boss");
  await page.locator("#nav, #global-sidebar").getByRole("link", { name: "Research" }).first().click();
  await page.locator(".automatio-desk__text").waitFor();
  const saved = await checkDesk(page, { shot: "shots/panel.png" });
  // Craft runs reference tags in HTML fields when it shows them. One from an answer stays text.
  await saveTemplateDraft(page);
  const shown = execFileSync("php", ["test/rendered.php", "/tmp/site"], { encoding: "utf8" });
  assert.match(shown, /user:1:email\}/);
  assert.ok(!shown.includes("boss@example.com"), `A reference tag ran: ${shown}`);
  assert.match(saved.message, /Saved as a draft/);
  assert.match((await read(page))[1], /for examples/);
  const action = await page.evaluate(() => window.Craft.getActionUrl("automatio-research/desk/run"));
  const forged = await page.request.post(action, { headers: { accept: "application/json" }, form: { do: "read", text: "https://example.com" } });
  assert.equal(forged.status(), 400, "A request without the CSRF token was answered");

  await page.goto(saved.url);
  await page.locator(".ck-content").getByText("moves heat instead").waitFor();
  assert.equal(await page.locator(".ck-content h2").count(), 2);
  await page.waitForTimeout(800);
  await page.screenshot({ path: "shots/draft.png" });

  // The settings take the name of an environment variable and refuse a key.
  await page.goto(`${base}/admin/settings/plugins/automatio-research`);
  await page.screenshot({ path: "shots/settings.png" });
  await page.locator('input[name="settings[apiKey]"]').fill("a-real-key");
  await page.locator('#header button[type="submit"], #action-buttons button[type="submit"]').first().click();
  await page.getByText("a key does not belong there").waitFor();

  // Without the permission: no navigation item, no page and no answer.
  const reader = await signIn("reader");
  await reader.getByRole("link", { name: "Entries" }).first().waitFor();
  assert.equal(await reader.getByRole("link", { name: "Research" }).count(), 0);
  const [status, text] = await read(reader);
  assert.equal(status, 403, text.slice(0, 300));
  console.log("The plugin works in Craft.");
} catch (error) {
  await page?.screenshot({ path: "shots/error.png" });
  throw error;
} finally {
  await browser.close();
}
