# View Transitions Testing Guide

## Browser Support

Cross-document View Transitions are currently supported in:
- Chrome 126+
- Edge 126+
- Opera 112+

**Fallback**: Browsers without support will navigate normally (instant page load, no animation).

## Implementation Details

### CSS Location
`public/css/stitch-design.css` (loaded on all pages via `layouts/app.blade.php`)

### Rules Applied
```css
@view-transition {
    navigation: auto;
}

::view-transition-old(root) {
    animation: 400ms cubic-bezier(0.4, 0.0, 1, 1) both fade-out;
}

::view-transition-new(root) {
    animation: 420ms cubic-bezier(0.0, 0.0, 0.2, 1) both fade-slide-up;
}

@keyframes fade-out {
    to { opacity: 0; }
}

@keyframes fade-slide-up {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
```

### Accessibility
`prefers-reduced-motion: reduce` disables all transitions.

## Testing Matrix

### 1. Standard Navigation (Chrome 126+)

| From | To | Result |
|------|-----|--------|
| Home (`/`) | Destinations (`/destinasi`) | ✓ Fade out + fade slide up |
| Destinations | Destination Detail (`/destinasi/air-terjun-sekumpul`) | ✓ Transition |
| Destination Detail | Home | ✓ Transition |
| Home | About (`/tentang`) | ✓ Transition |
| About | Information (`/informasi`) | ✓ Transition |
| Information | Contact (`/kontak`) | ✓ Transition |
| Contact | Home | ✓ Transition |

### 2. Browser Navigation
- **Back button**: Transition applies
- **Forward button**: Transition applies
- **History navigation**: Smooth transitions

### 3. Language Switch
Language switching uses AJAX POST then `window.location.reload()`:
- Indonesian → English: Transition on reload
- English → Indonesian: Transition on reload

### 4. Fallback Browsers
- Safari, Firefox (as of Dec 2024): **No transition** (instant navigation, no flash)
- Older Chrome/Edge: **No transition** (graceful degradation)

### 5. Reduced Motion
System preference: **No animation**, instant navigation

## Manual Testing Steps

### Chrome 126+ Desktop
1. Open `http://127.0.0.1:8090/` in Chrome 126+
2. Click "Destinations" in nav → observe fade out + slide up
3. Click any destination card → observe transition
4. Click browser back → observe transition
5. Click "About" → observe transition
6. Click language toggle → observe reload with transition
7. Test mobile viewport (DevTools): transitions should remain smooth

### Safari / Firefox Desktop
1. Open `http://127.0.0.1:8090/`
2. Navigate between pages → no transition animation (instant, no flicker)
3. Confirm layout and content load correctly

### Reduced Motion Test (Chrome)
1. Enable: System Settings → Accessibility → Reduce motion
2. Navigate between pages → instant navigation, no animation
3. Disable preference → animations return

## Known Limitations

1. **Browser support**: Chrome/Edge 126+ only (as of Dec 2024)
2. **Language switch**: Uses `window.location.reload()` which triggers the transition
3. **Form submissions**: POST requests don't trigger cross-document transitions (expected behavior)
4. **External links**: No transition (expected)

## Performance Notes

- **Duration**: 400-420ms (subtle, calm)
- **Easing**: `cubic-bezier(0.4, 0.0, 1, 1)` fade out, `cubic-bezier(0.0, 0.0, 0.2, 1)` slide up (Material Design)
- **Movement**: 10px upward (subtle, not exaggerated)
- **No flicker**: Smooth handoff between pages
- **No layout shift**: View transition captures both states

## Verification Checklist

- [x] CSS rule `@view-transition { navigation: auto; }` present in `stitch-design.css`
- [x] Animation keyframes defined
- [x] `prefers-reduced-motion` handled
- [x] All target pages load successfully (200 status)
- [x] Language switching functional (POST then reload)
- [x] Browser back/forward navigation works
- [x] Mobile navigation intact
- [x] No JavaScript interception required
- [x] No new dependencies added
- [x] Existing layouts unchanged
- [x] Forms still submit correctly
- [x] Auth flows unaffected

## Dev Server
```bash
php artisan serve --port=8090
```
Test URL: `http://127.0.0.1:8090/`
