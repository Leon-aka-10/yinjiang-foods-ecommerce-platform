<?php

namespace App\Domain\Shipping\Actions;

use App\Domain\Shipping\Exceptions\FulfilmentException;
use App\Domain\Shipping\Models\Shipment;
use App\Domain\Shipping\Models\ShipmentDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class AttachShipmentDocument
{
    private const TYPES = ['packing_list', 'bill_of_lading', 'certificate', 'other'];
    private const MIME = ['application/pdf', 'image/jpeg', 'image/png'];
    private const MAX_KB = 10240;

    public function handle(Shipment $shipment, UploadedFile $file, string $type, bool $visibleToCustomer, User $staff): ShipmentDocument
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new FulfilmentException('Unknown document type.');
        }

        if (! in_array($file->getMimeType(), self::MIME, true) || $file->getSize() > self::MAX_KB * 1024) {
            throw new FulfilmentException('Documents must be PDF, JPG or PNG files up to 10 MB.');
        }

        $extension = match ($file->getMimeType()) {
            'application/pdf' => 'pdf',
            'image/png' => 'png',
            default => 'jpg',
        };

        $shipment->loadMissing('order');

        // Private disk, generated name: the uploaded file name is stored for display only.
        $path = $file->storeAs(
            "shipments/{$shipment->order->reference}/{$shipment->public_id}",
            Str::lower((string) Str::ulid()) . '.' . $extension,
            ['disk' => config('commerce.documents_disk')],
        );

        return ShipmentDocument::create([
            'shipment_id' => $shipment->id,
            'uploaded_by' => $staff->id,
            'type' => $type,
            'path' => $path,
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 180, ''),
            'mime' => $file->getMimeType(),
            'size_kb' => (int) ceil($file->getSize() / 1024),
            'visible_to_customer' => $visibleToCustomer,
        ]);
    }
}
