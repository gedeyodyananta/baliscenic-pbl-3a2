<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\DestinationPhoto;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;

class ETicketPdf
{
    public function render(Booking $booking): string
    {
        $booking->loadMissing('destination.photos');

        $options = new Options;
        $options->setAllowedProtocols(['data://']);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);

        $pdf = new Dompdf($options);
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('bookings.ticket-pdf', [
            'booking' => $booking,
            'ticketLogoUrl' => 'data:image/svg+xml;base64,' . base64_encode(file_get_contents(public_path('assets/branding/baliscenic-dark.svg'))),
            'ticketPhotoUrl' => $this->photoDataUrl($booking->destination?->photos->first()),
        ])->render(), 'UTF-8');
        $pdf->render();

        return $pdf->output();
    }

    private function photoDataUrl(?DestinationPhoto $photo): ?string
    {
        if (! $photo) {
            return null;
        }

        $isBundled = str_starts_with($photo->image_path, 'images/');
        $disk = Storage::disk('public');
        $root = realpath($isBundled ? public_path('images') : $disk->path(''));
        $file = realpath($isBundled ? public_path($photo->image_path) : $disk->path($photo->image_path));

        if ($root === false || $file === false || ! str_starts_with($file, $root . DIRECTORY_SEPARATOR) || ! is_file($file)) {
            return null;
        }

        $size = @getimagesize($file);
        if (! $size || $size[0] * $size[1] > 32_000_000) {
            return null;
        }

        $source = match ($size[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file),
            default => false,
        };
        if (! $source) {
            return null;
        }

        $size = min($size[0] / 3, $size[1] / 2);
        $crop = imagecrop($source, [
            'x' => (int) ((imagesx($source) - 3 * $size) / 2),
            'y' => (int) ((imagesy($source) - 2 * $size) / 2),
            'width' => max(1, (int) (3 * $size)),
            'height' => max(1, (int) (2 * $size)),
        ]);
        $thumbnail = $crop && imagesx($crop) > 480 ? imagescale($crop, 480, 320) : $crop;
        if (! $thumbnail) {
            return null;
        }

        ob_start();
        try {
            imagejpeg($thumbnail, null, 86);

            return 'data:image/jpeg;base64,' . base64_encode(ob_get_contents());
        } finally {
            ob_end_clean();
        }
    }
}
