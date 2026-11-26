<?php

namespace App\Support;

use App\Models\Destination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomerAuthenticationRedirect
{
    private const INTENDED_KEY = 'url.intended';

    public function remember(Request $request): void
    {
        $bookingTarget = $this->bookingTarget($request->query('booking_destination'));
        if ($bookingTarget !== null) {
            $request->session()->put(self::INTENDED_KEY, $bookingTarget);
            return;
        }

        $referrerTarget = $this->normalize($request->headers->get('referer'));
        if ($referrerTarget !== null) {
            $request->session()->put(self::INTENDED_KEY, $referrerTarget);
            return;
        }

        $existingTarget = $this->normalize($request->session()->get(self::INTENDED_KEY));
        if ($existingTarget !== null) {
            $request->session()->put(self::INTENDED_KEY, $existingTarget);
            return;
        }

        $request->session()->forget(self::INTENDED_KEY);
    }

    public function redirectAfterAuthentication(Request $request, string $fallbackRoute): RedirectResponse
    {
        $intendedTarget = $this->normalize($request->session()->get(self::INTENDED_KEY));
        if ($intendedTarget === null) {
            $request->session()->forget(self::INTENDED_KEY);
            return redirect()->route($fallbackRoute);
        }

        $request->session()->put(self::INTENDED_KEY, $intendedTarget);

        return redirect()->intended(route($fallbackRoute));
    }

    private function normalize(mixed $url): ?string
    {
        if (! is_string($url) || strlen($url) > 2048) {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path)) {
            return null;
        }

        $path = rtrim($path, '/') ?: '/';

        if ($path === $this->routePath('destinations.index')) {
            return route('destinations.index');
        }

        $detailPrefix = $this->routePath('destinations.index');
        if (str_starts_with($path, $detailPrefix.'/')) {
            $slug = rawurldecode(substr($path, strlen($detailPrefix) + 1));
            if ($slug === '' || str_contains($slug, '/')) {
                return null;
            }

            $destination = Destination::active()->where('slug', $slug)->first();

            return $destination ? route('destinations.show', $destination->slug) : null;
        }

        if ($path === $this->routePath('bookings.create')) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $destinationId = $query['destination_id'] ?? null;
            if (! is_string($destinationId) && ! is_int($destinationId)) {
                return null;
            }

            $destinationId = filter_var(
                $destinationId,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            $destination = $destinationId
                ? Destination::active()->find($destinationId)
                : null;

            return $destination
                ? route('bookings.create', ['destination_id' => $destination->id])
                : null;
        }

        return null;
    }

    private function bookingTarget(mixed $slug): ?string
    {
        if (! is_string($slug) || strlen($slug) > 120) {
            return null;
        }

        $destination = Destination::active()->where('slug', $slug)->first();

        return $destination
            ? route('bookings.create', ['destination_id' => $destination->id])
            : null;
    }

    private function routePath(string $routeName, array $parameters = []): string
    {
        $path = parse_url(route($routeName, $parameters, false), PHP_URL_PATH);

        return is_string($path) ? rtrim($path, '/') : '';
    }
}
