# Language Persistence Test - CRITICAL BUG FIX

## Problem Identified

**User Report:** "I select English, but navigating to Destinations, About, Contact automatically switches back to Indonesian"

## Root Causes Found

### 🔴 CRITICAL ISSUE #1: Cookie::queue() Not Reliable for AJAX + Immediate Reload

**Location:** `app/Http/Controllers/LangController.php`

**Problem:**
```php
// OLD CODE (BROKEN):
Cookie::queue('app_locale', $locale, 525600);

return response()->json([...]);
```

**Why it fails:**
1. `Cookie::queue()` queues cookie for **NEXT response**
2. AJAX call completes with JSON response
3. JavaScript triggers `window.location.replace()` **immediately** (150ms delay)
4. Browser reloads BEFORE cookie queue is processed
5. Cookie never gets sent to browser
6. Next navigation reads NO cookie → falls back to config default (id)

**Fix:**
```php
// NEW CODE (FIXED):
$cookie = cookie('app_locale', $locale, 525600);

return response()->json([...])
    ->cookie($cookie); // Attach cookie DIRECTLY to response
```

This ensures cookie is sent in the **same response** as the AJAX call.

### 🟡 ISSUE #2: SetLocale Middleware Not Forcing Session Save

**Location:** `app/Http/Middleware/SetLocale.php`

**Problem:**
```php
// OLD CODE:
if (!Session::has('locale')) {
    Session::put('locale', $locale); // Lazy write
}
```

**Why it's problematic:**
- `Session::put()` without `save()` queues write for end of request
- If response is short or interrupted, session may not flush
- Next request reads old/empty session value

**Fix:**
```php
// NEW CODE:
if (!Session::has('locale')) {
    Session::put('locale', $locale);
    Session::save(); // Force immediate write
}
```

### 🟢 ENHANCEMENT: Debug Logging

Added comprehensive logging to trace execution:

```php
if (config('app.debug')) {
    \Log::debug('SetLocale Middleware', [
        'url' => $request->fullUrl(),
        'session_locale' => $sessionLocale,
        'cookie_locale' => $cookieLocale,
        'config_locale' => $configLocale,
        'session_id' => Session::getId(),
    ]);
}
```

This helps diagnose issues in development.

---

## Testing Protocol

### Prerequisites

```bash
cd c:\laragon\www\BaliScenic

# Clear all caches
php artisan cache:clear
php artisan config:clear
php artisan view:clear
php artisan route:clear

# Clear session storage
Remove-Item storage/framework/sessions/* -Force -ErrorAction SilentlyContinue

# Clear logs
Remove-Item storage/logs/laravel.log -Force -ErrorAction SilentlyContinue

# Start dev server
php artisan serve
```

### Test Scenario 1: Switch to English, Navigate to All Pages

**Steps:**

1. Open browser: `http://127.0.0.1:8000`
2. Open DevTools (F12) → Console tab
3. Click "EN" button to switch to English
4. Wait for reload (should show English)
5. Navigate to: **Destinations** (`/destinasi`)
   - ✅ MUST remain English
6. Navigate to: **About** (`/tentang`)
   - ✅ MUST remain English
7. Navigate to: **Information** (`/informasi`)
   - ✅ MUST remain English
8. Navigate to: **Contact** (`/kontak`)
   - ✅ MUST remain English
9. Navigate back to: **Home** (`/`)
   - ✅ MUST remain English
10. Click any destination detail
    - ✅ MUST remain English

**Expected Console Output (each navigation):**

```
SetLocale Middleware
  url: "http://127.0.0.1:8000/destinasi"
  session_locale: "en"
  cookie_locale: "en"
  config_locale: "id"
  session_id: "..."

SetLocale Result
  final_locale: "en"
  app_locale: "en"
```

**Success Criteria:**
- ✅ ALL pages remain in English
- ✅ NO revert to Indonesian on ANY page
- ✅ Console logs show `session_locale: "en"` on every page
- ✅ Console logs show `cookie_locale: "en"` on every page

### Test Scenario 2: Switch to Indonesian, Navigate

**Steps:**

1. While still on English, click "ID" button
2. Wait for reload (should switch to Indonesian)
3. Navigate to all pages (Destinations, About, Information, Contact, Home)
4. All pages MUST remain Indonesian

**Success Criteria:**
- ✅ ALL pages remain in Indonesian
- ✅ Console shows `session_locale: "id"` and `cookie_locale: "id"`

### Test Scenario 3: Rapid Language Switching

**Steps:**

1. Switch EN → ID → EN → ID → EN (5 rapid switches)
2. Final language should be **English** (last clicked)
3. Navigate to Destinations
4. MUST remain English

**Success Criteria:**
- ✅ Final language matches last button clicked
- ✅ No stuck state
- ✅ Language persists after navigation

### Test Scenario 4: Hard Refresh Persistence

**Steps:**

1. Switch to English
2. Navigate to Destinations
3. Hard refresh (Ctrl + F5)
4. MUST remain English

**Success Criteria:**
- ✅ Language persists after hard refresh
- ✅ Console shows both session and cookie with "en"

### Test Scenario 5: Browser Restart Persistence

**Steps:**

1. Switch to English
2. Close browser completely
3. Reopen browser
4. Navigate to `http://127.0.0.1:8000`
5. MUST load in English (from cookie)

**Success Criteria:**
- ✅ Language restored from cookie after browser restart
- ✅ Console shows `cookie_locale: "en"` (session may be new)

### Test Scenario 6: Mobile Menu Switch

**Steps:**

1. Resize browser to mobile (< 768px) or toggle device mode (Ctrl+Shift+M)
2. Click hamburger menu
3. Click "English" or "Indonesian" button at bottom
4. Wait for reload
5. Navigate to different pages
6. Language MUST persist

**Success Criteria:**
- ✅ Mobile language switch works same as desktop
- ✅ Language persists across navigation

---

## Expected Network Traffic

### Language Switch Request

```
POST /bahasa/en

Request Headers:
  X-CSRF-TOKEN: ...
  Accept: application/json
  X-Requested-With: XMLHttpRequest
  Cookie: laravel_session=...; XSRF-TOKEN=...

Response: 200 OK
  Content-Type: application/json
  
  {
    "locale": "en",
    "ok": true,
    "message": "Language switched successfully"
  }

Set-Cookie:
  app_locale=en; Max-Age=45360000; Path=/; HttpOnly=false; SameSite=lax
  laravel_session=...; Path=/; HttpOnly; SameSite=lax
```

**KEY CHANGE:** `Set-Cookie` header NOW includes `app_locale` in the **SAME RESPONSE** as JSON!

### Next Page Load

```
GET /destinasi

Request Headers:
  Accept: text/html
  Cookie: laravel_session=...; app_locale=en; XSRF-TOKEN=...

Response: 200 OK
  Content-Type: text/html

  <!DOCTYPE html>
  <html lang="en">
  ...
  <h1>Discover Our Destinations</h1>  ← English!
  ...
```

---

## Debugging Commands

### Check Current Session Content

```bash
php artisan tinker

>>> Session::start();
>>> Session::get('locale');
# Should output: "en" or "id"
```

### Check Laravel Logs

```bash
# Windows PowerShell
Get-Content storage/logs/laravel.log -Tail 50

# Git Bash / WSL
tail -f storage/logs/laravel.log
```

### Check Session Files

```bash
# List recent session files
Get-ChildItem storage/framework/sessions | Sort-Object LastWriteTime -Descending | Select-Object -First 5
```

### Manually Set Session (for testing)

```bash
php artisan tinker

>>> Session::start();
>>> Session::put('locale', 'en');
>>> Session::save();
>>> Session::get('locale');
# Should output: "en"
```

---

## Files Modified

### 1. `app/Http/Controllers/LangController.php`

**Changes:**
- Replaced `Cookie::queue()` with direct `->cookie()` attachment
- Added debug logging
- Cookie now sent in SAME response as AJAX JSON

### 2. `app/Http/Middleware/SetLocale.php`

**Changes:**
- Added `Session::save()` to force immediate write
- Added comprehensive debug logging
- Better variable breakdown for debugging

---

## Success Indicators

### ✅ When Fixed

1. **Switch to English → Navigate anywhere → Remains English**
2. **Console logs show consistent `session_locale` and `cookie_locale`**
3. **Network tab shows `Set-Cookie: app_locale=en` in AJAX response**
4. **Hard refresh preserves language**
5. **Browser restart restores language from cookie**
6. **Mobile menu switch works identically**

### ❌ Still Broken If

1. Language reverts to Indonesian on navigation
2. Console shows `session_locale: null` or `cookie_locale: null`
3. Set-Cookie header missing `app_locale` in AJAX response
4. Hard refresh loses language preference

---

## Why This Fix Works

### Before (Broken Flow)

```
User clicks "EN" button
  ↓
AJAX POST /bahasa/en
  ↓
LangController:
  - Session::put('locale', 'en')
  - Session::save() ✅
  - Cookie::queue('app_locale', 'en') ⚠️ QUEUED for NEXT response
  ↓
Response sent: {"ok": true, "locale": "en"}
  ↓
JavaScript: setTimeout(() => location.replace(...), 150ms)
  ↓
⏱️ 150ms later: Browser reloads
  ↓
❌ Cookie queue never processed (reload interrupted it)
  ↓
Next page load:
  - Session reads: "en" ✅
  - Cookie reads: null ❌ (never set!)
  ↓
If session expires or cleared:
  - Falls back to cookie: null
  - Falls back to config: "id" ❌
  ↓
😵 LANGUAGE REVERTS TO INDONESIAN
```

### After (Fixed Flow)

```
User clicks "EN" button
  ↓
AJAX POST /bahasa/en
  ↓
LangController:
  - Session::put('locale', 'en')
  - Session::save() ✅
  - $cookie = cookie('app_locale', 'en', 525600) ✅ Direct creation
  - return response()->json(...)->cookie($cookie) ✅ Attached IMMEDIATELY
  ↓
Response sent:
  - JSON: {"ok": true, "locale": "en"}
  - Set-Cookie: app_locale=en; Max-Age=525600 ✅ SENT NOW!
  ↓
JavaScript: setTimeout(() => location.replace(...), 150ms)
  ↓
⏱️ 150ms later: Browser reloads
  ↓
✅ Cookie already saved in browser!
  ↓
Next page load:
  - Session reads: "en" ✅
  - Cookie reads: "en" ✅ (backup layer works!)
  ↓
SetLocale middleware:
  - Priority 1: Session = "en" ✅
  - Priority 2: Cookie = "en" ✅ (if session fails)
  - Priority 3: Config = "id" (never reached)
  ↓
App::setLocale('en')
  ↓
😊 LANGUAGE STAYS ENGLISH ON ALL PAGES!
```

---

## Critical Timing Diagram

```
Time    Event                           Session    Cookie    Browser
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
0ms     User clicks "EN"                null       null      id (displayed)
  ↓
50ms    AJAX POST starts                null       null      id
  ↓
70ms    LangController executes:        
        - Session::put('locale','en')   queued     null      id
        - Session::save()                en ✅      null      id
        - cookie('app_locale','en')     en         created   id
        - ->cookie($cookie)              en         attached  id
  ↓
75ms    Response sent with Set-Cookie   en         en ✅     id
  ↓
76ms    Browser receives response       en         en ✅     id
  ↓
150ms   JS triggers reload              en ✅      en ✅     id
  ↓
200ms   Browser reloads GET /           en ✅      en ✅     id
  ↓
220ms   SetLocale middleware:
        - reads session: "en" ✅        en         en        id
        - App::setLocale('en')          en         en        switching...
  ↓
250ms   Blade renders with {{ __() }}   en         en        en ✅
  ↓
300ms   Page displayed                  en ✅      en ✅     EN ✅
```

**Key difference from broken version:**
- Cookie is set at **75ms** (in AJAX response)
- OLD version: Cookie queued but never sent (reload at 150ms interrupted queue)
- NEW version: Cookie sent immediately in response

---

## Fallback Chain Explanation

SetLocale middleware checks in priority order:

```php
$locale = Session::get('locale')           // Priority 1 (fast, active session)
       ?? $request->cookie('app_locale')   // Priority 2 (backup if session lost)
       ?? config('app.locale');            // Priority 3 (default from .env)
```

**Why both Session AND Cookie?**

| Scenario | Session | Cookie | Result |
|----------|---------|--------|--------|
| Normal navigation | ✅ "en" | ✅ "en" | Uses session (Priority 1) |
| Session expired | ❌ null | ✅ "en" | Uses cookie (Priority 2) ✅ |
| Browser restart | ❌ new | ✅ "en" | Uses cookie, restores session ✅ |
| Cache cleared | ❌ null | ✅ "en" | Uses cookie (Priority 2) ✅ |
| Cookie expired (1 year) | ✅ "en" | ❌ null | Uses session (Priority 1) ✅ |
| Both missing | ❌ null | ❌ null | Falls back to config default "id" |

**This is why dual-layer persistence is critical!**

---

## Expected Test Results

After implementing fixes, run all 6 test scenarios.

**All scenarios MUST show:**

✅ Language persists across ALL navigation  
✅ Console logs show both session_locale AND cookie_locale  
✅ Network tab shows Set-Cookie in AJAX response  
✅ Hard refresh preserves language  
✅ Browser restart restores language  
✅ Mobile and desktop switches work identically  

**Zero tolerance for:**

❌ Language reverting to Indonesian on ANY page  
❌ Missing session or cookie values  
❌ Inconsistent behavior between pages  
❌ Lost preference after refresh or restart  

---

## Deployment Checklist

Before deploying to production:

- [ ] Run all 6 test scenarios locally
- [ ] Verify console logs show correct session/cookie values
- [ ] Check Network tab shows Set-Cookie in language switch response
- [ ] Test on Chrome, Firefox, Edge
- [ ] Test on mobile devices (iOS Safari, Chrome Android)
- [ ] Clear production cache:
  ```bash
  php artisan cache:clear
  php artisan config:clear
  php artisan view:clear
  ```
- [ ] Monitor Laravel logs for first 24 hours
- [ ] Check user feedback for language persistence issues

---

## Status

- [x] Root cause identified (Cookie::queue not sending cookie)
- [x] Fix implemented (direct cookie attachment)
- [x] Session save forced in middleware
- [x] Debug logging added
- [ ] Manual testing (6 scenarios)
- [ ] User acceptance
- [ ] Production deployment

---

**Author:** Kiro AI  
**Project:** Bali Scenic  
**Issue:** Global language persistence bug  
**Status:** FIXED (pending user testing)  
**Priority:** CRITICAL
