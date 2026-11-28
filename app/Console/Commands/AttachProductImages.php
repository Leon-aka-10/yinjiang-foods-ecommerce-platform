<?php

namespace App\Console\Commands;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductImage;
use App\Domain\Catalog\Models\ProductVariant;
use Illuminate\Console\Command;
use Illuminate\Http\File;
use Illuminate\Support\Facades\File as Files;
use Illuminate\Support\Facades\Storage;

class AttachProductImages extends Command
{
    protected $signature = 'catalog:attach-images
        {directory=storage/app/catalog/images : Folder of image files named after SKUs}
        {--replace : Delete a matched product\'s existing images first}
        {--dry-run : Show what would happen without uploading}';

    protected $description = 'Attach product images to products by SKU (SKU.jpg, SKU__2.jpg, ...)';

    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public function handle(): int
    {
        $directory = str_starts_with($this->argument('directory'), '/')
            ? $this->argument('directory')
            : base_path($this->argument('directory'));

        if (! is_dir($directory)) {
            $this->error("Folder not found: $directory");

            return self::FAILURE;
        }

        $groups = [];
        $unmatched = [];

        foreach (Files::files($directory) as $file) {
            if (! in_array(strtolower($file->getExtension()), self::EXTENSIONS, true)) {
                continue;
            }

            [$sku, $position] = array_pad(explode('__', $file->getFilenameWithoutExtension(), 2), 2, '1');
            $product = $this->findProduct($sku);

            if (! $product) {
                $unmatched[] = $file->getFilename();

                continue;
            }

            $groups[$product->id]['product'] = $product;
            $groups[$product->id]['files'][] = ['path' => $file->getPathname(), 'position' => (int) $position ?: 1];
        }

        $disk = Storage::disk(config('commerce.media_disk'));
        $attached = 0;

        foreach ($groups as $group) {
            /** @var Product $product */
            $product = $group['product'];
            $files = collect($group['files'])->sortBy('position')->values();

            if ($product->images()->exists() && ! $this->option('replace')) {
                $this->line("skip {$product->sku}: already has images (use --replace to redo)");

                continue;
            }

            if ($this->option('dry-run')) {
                $this->line("[dry-run] {$product->sku}: {$files->count()} image(s)");

                continue;
            }

            if ($this->option('replace')) {
                foreach ($product->images as $old) {
                    $disk->delete($old->path);
                    $old->delete();
                }
            }

            $product->load('translations');

            foreach ($files as $i => $file) {
                $path = $disk->putFileAs("products/{$product->public_id}", new File($file['path']), basename($file['path']));

                ProductImage::create([
                    'product_id' => $product->id,
                    'path' => $path,
                    'alt_text' => $product->trans('name'),
                    'sort_order' => $i,
                ]);

                $attached++;
            }

            $this->info("attached {$files->count()} image(s) to {$product->sku}");
        }

        foreach ($unmatched as $name) {
            $this->warn("no product or variant with this SKU: $name");
        }

        $missing = Product::where('status', ProductStatus::Active->value)->doesntHave('images')->orderBy('sku')->pluck('sku');

        if ($missing->isNotEmpty()) {
            $this->warn('Active products still without an image: ' . $missing->implode(', '));
        }

        $this->line("Done: {$attached} image(s) attached, " . count($unmatched) . ' file(s) unmatched.');

        return self::SUCCESS;
    }

    private function findProduct(string $sku): ?Product
    {
        foreach (array_unique([$sku, strtoupper($sku)]) as $candidate) {
            $product = Product::where('sku', $candidate)->first()
                ?? ProductVariant::where('sku', $candidate)->first()?->product;

            if ($product) {
                return $product;
            }
        }

        return null;
    }
}
