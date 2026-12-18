<?php

namespace App\Http\Controllers;

use App\Models\Center;
use App\Support\CenterContext;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** A printable QR code for the center's own page or its registration link. */
class CenterQrController extends Controller
{
    public function show(Request $request, string $type): Response
    {
        abort_unless(in_array($type, ['page', 'register'], true), 404);

        $id = CenterContext::restrictedId();
        abort_unless($id, 403);

        $center = Center::findOrFail($id);
        $url = $type === 'page' ? route('centers.show', $center) : route('register', ['code' => $center->join_code]);

        $svg = (new Writer(new ImageRenderer(new RendererStyle(512, 2), new SvgImageBackEnd)))->writeString($url);

        $headers = ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, no-store'];

        if ($request->boolean('download')) {
            $headers['Content-Disposition'] = 'attachment; filename="'.$center->slug.'-'.$type.'-qr.svg"';
        }

        return response($svg, 200, $headers);
    }
}