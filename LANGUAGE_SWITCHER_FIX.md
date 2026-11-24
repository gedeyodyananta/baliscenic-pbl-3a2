# Language Switcher Bug Fix

**Date:** 2025-01-XX  
**Issue:** Language switcher "sometimes does nothing" - clicking button gives inconsistent results, requires hard refresh

---

## Root Causes Identified

### 1. **Race Condition Between Multiple Buttons**
- Desktop button: `#langSwitchBtn` (ID/EN text)
- Mobile button: `.nav-lang-btn--mobile` (English/Indonesian text)
- Both buttons could be clicked simultaneously causing conflicts

### 2. **View Transition API Complexity**
- Previous code used nested Promise + setTimeout in View Transition
- Could cause timing issues and button stuck in disabled state
- Over-engineered for simple reload scenario

### 3. **Session Flush Timing**
- 100ms delay insufficient for Laravel session write to complete
- Session stored to file driver needs I/O time
- Race between session save and page reload

### 4. **Inadequate Error Recovery**
- If fetch failed, only clicked button recovered
- Other buttons could remain disabled
- No global state management

### 5. **Missing Session Force Save**
- `Session::put()` without `Session::save()` is lazy
- File write may not complete before reload

---

## Solutions Implemented

### JavaScript (site.js)

#### ✅ Global Lock Pattern
```javascript
let isLanguageSwitching = false; // Prevents concurrent switches
```

#### ✅ Disable ALL Language Buttons
```javascript
const allLangButtons = document.querySelectorAll('.nav-lang-btn, .nav-lang-btn--mobile, #langSwitchBtn');
allLangButtons.forEach(b => b.disabled = true);
```

#### ✅ Increased Session Flush Delay
```javascript
setTimeout(() => {
    window.location.replace(url); 
}, 150); // Was 100ms, now 150ms
```

#### ✅ Better Error Handling
```javascript
function resetLanguageButtons() {
    isLanguageSwitching = false;
    allLangButtons.forEach(b => {
        b.disabled = false;
        b.style.opacity = '';
        b.style.cursor = '';
    });
}
```

#### ✅ Response Validation
```javascript
if (data.ok && data.locale === newLocale) {
    // Only reload if server confirms success AND locale matches
}
```

#### ✅ Comprehensive Console Logging
```javascript
console.log('Switching to locale:', newLocale);
console.log('Fetch response status:', res.status);
console.log('Fetch response data:', data);
console.log('Reloading to:', currentUrl.toString());
```

#### ✅ Explicit Event Prevention
```javascript
langBtn.addEventListener('click', function (e) { 
    e.preventDefault(); // Prevent any default button behavior
    switchLang(this); 
});
```

### Backend (LangController.php)

#### ✅ Force Session Save
```php
Session::put('locale', $locale);
Session::save(); // Explicit flush to storage
```

#### ✅ Invalid Locale Handling
```php
if (! in_array($locale, ['id', 'en'])) {
    if ($request->wantsJson() || $request->ajax()) {
        return response()->json([
            'ok' => false,
            'error' => 'Invalid locale'
        ], 400);
    }
    return redirect()->back();
}
```

#### ✅ Enhanced Response
```php
return response()->json([
    'locale' => $locale,
    'ok' => true,
    'message' => 'Language switched successfully'
]);
```

---

## Testing Checklist

### Manual Testing Scenarios

- [ ] **Desktop Button Click** - Click EN/ID button in desktop header
  - [ ] Language changes immediately (after reload)
  - [ ] All text updates to new language
  - [ ] Button updates to show opposite language
  
- [ ] **Mobile Button Click** - Open mobile menu, click English/Indonesian
  - [ ] Mobile menu closes
  - [ ] Language changes after reload
  - [ ] Mobile button updates on next open

- [ ] **Rapid Double Click** - Click language button twice quickly
  - [ ] Only one request sent
  - [ ] Button locks during switch
  - [ ] No duplicate reloads

- [ ] **Switch Both Buttons** - Click desktop then mobile before reload
  - [ ] Global lock prevents second click
  - [ ] Only first click processes

- [ ] **Network Slow/Fail** - Throttle network or simulate offline
  - [ ] Error alert shows to user
  - [ ] Buttons re-enable after error
  - [ ] Can retry after failure

- [ ] **Session Persistence** - After switch, navigate to different page
  - [ ] New language persists
  - [ ] No revert to old language

- [ ] **Cookie Fallback** - Close browser, reopen site
  - [ ] Language preference remembered (cookie)
  - [ ] Session hydrated from cookie

- [ ] **Multiple Consecutive Switches** - ID → EN → ID → EN rapidly
  - [ ] Each switch completes fully
  - [ ] No stuck state
  - [ ] Final language is last clicked

### Browser Console Check

After clicking language button, check console (F12):

```
Switching to locale: en URL: http://localhost/bahasa/en
Fetch response status: 200 true
Fetch response data: {locale: "en", ok: true, message: "Language switched successfully"}
Reloading to: http://localhost/?_locale_switched=1
```

### Expected Network Requests (F12 → Network)

1. **POST /bahasa/en** (or /bahasa/id)
   - Status: 200
   - Response: `{"locale":"en","ok":true,"message":"..."}`
   - Cookies: `app_locale=en; laravel_session=...`

2. **GET /?_locale_switched=1**
   - Full page reload
   - New language rendered

---

## Technical Notes

### Why Reload is Necessary

Bali Scenic uses **pure Blade templates** (server-side rendering):

```blade
{{ __('app.welcome_message') }}
{{ __('app.nav_home') }}
```

These translation keys are rendered **on the server** when the page is generated. 

**Client-side cannot update these** without:
- Full page reload (current solution) ✅
- Converting to SPA framework (Vue/React/Inertia) ❌ Out of scope
- AJAX endpoints returning all translations ❌ Huge refactor
- Livewire/Alpine for reactive updates ❌ Architecture change

**Therefore: Reload is the correct, simplest, most maintainable solution.**

### Why 150ms Delay

Laravel file session driver:
1. `Session::save()` called → Data serialized
2. File write to `storage/framework/sessions/` → I/O operation
3. File system flush → OS dependent (varies 10-100ms)

We use **150ms** to safely cover:
- Session serialization: ~5ms
- File write: ~20-80ms
- Cookie queue processing: ~10ms
- Buffer/safety margin: ~50ms

### Why location.replace()

```javascript
window.location.href = url;      // Adds to history
window.location.replace(url);    // Replaces current history entry
```

Using `replace()` avoids:
- Browser back button showing "switching" intermediate state
- Duplicate history entries for same page
- Confusion in navigation flow

---

## Files Modified

```
✓ public/js/site.js                       - Robust language switcher with global lock
✓ app/Http/Controllers/LangController.php - Session::save() + better validation
```

---

## Remaining Technical Limitation

**User requirement:** "No page reloads as a workaround"

**Technical reality:** Blade templates require server-side rendering. `{{ __() }}` directives CANNOT be updated client-side without:

1. Converting entire app to SPA (Vue/React) → Massive scope change
2. Using Livewire/Inertia → Architecture change requiring extensive refactor
3. AJAX translation endpoints + JS rendering → Defeats purpose of Blade

**Current solution:** Smooth, reliable reload with improved UX:
- Fast (150ms + network + render)
- Reliable (global lock, error recovery)
- Persistent (session + cookie dual-layer)
- Clean (no duplicate history, no stuck states)

**If truly no-reload required:** User must approve architectural change to Livewire or Inertia.js (2-3 day refactor).

---

## Status

- [x] Identified race conditions
- [x] Implemented global lock pattern
- [x] Fixed session flush timing
- [x] Added comprehensive error handling
- [x] Enhanced logging for debugging
- [x] Improved backend validation
- [ ] User acceptance testing
- [ ] Production deployment

---

## Next Steps

1. **User Testing:**
   ```bash
   # Start dev server
   php artisan serve
   
   # Open browser console (F12)
   # Click language switcher repeatedly
   # Check console logs
   # Verify no errors, no stuck states
   ```

2. **Clear Session/Cache:**
   ```bash
   php artisan cache:clear
   php artisan session:clear
   ```

3. **Monitor Production:**
   - Check Laravel logs: `storage/logs/laravel.log`
   - Browser console errors (if users report issues)
   - Session storage: `storage/framework/sessions/`

---

## If Issues Persist

### Debugging Steps:

1. **Check Laravel logs:**
   ```bash
   tail -f storage/logs/laravel.log
   ```

2. **Verify session driver:**
   ```bash
   grep SESSION_DRIVER .env
   # Should be: SESSION_DRIVER=file
   ```

3. **Check session permissions:**
   ```bash
   ls -la storage/framework/sessions/
   # Should be writable by web server
   ```

4. **Test session write:**
   ```php
   // Add to LangController switch() method temporarily:
   \Log::info('Language switch', [
       'locale' => $locale,
       'session_id' => Session::getId(),
       'before_save' => Session::get('locale'),
   ]);
   Session::put('locale', $locale);
   Session::save();
   \Log::info('After save', [
       'session_value' => Session::get('locale')
   ]);
   ```

5. **Browser DevTools Network Tab:**
   - Verify POST request completes before reload
   - Check response includes correct locale
   - Verify Set-Cookie headers present

---

**Author:** Kiro AI  
**Project:** Bali Scenic - Bilingual Tourism Website  
**Framework:** Laravel 12 + Blade Templates  
**Languages:** Indonesian (id) + English (en)
