<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\ImageUpload;
use App\Support\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    /**
     * En-têtes du CSV d'import (cahier des charges §21).
     */
    public const IMPORT_HEADERS = ['name', 'category', 'price', 'old_price', 'stock', 'unit', 'description', 'visible', 'is_new'];

    public const MAX_IMAGES = 5;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = (int) $request->query('rayon', 0);
        $status = (string) $request->query('statut', '');
        $allowedStatuses = ['visible', 'masque', 'rupture', 'stock_faible', 'nouveaute'];

        if (! in_array($status, $allowedStatuses, true)) {
            $status = '';
        }

        $lowStock = Store::info()['low_stock_threshold'];

        $products = Product::query()
            ->with(['category', 'images'])
            ->withCount('orderItems')
            ->when($search !== '', fn ($query) => $query->where(
                fn ($sub) => $sub->where('name', 'like', '%'.$search.'%')->orWhere('slug', 'like', '%'.$search.'%')
            ))
            ->when($categoryId > 0, fn ($query) => $query->where('category_id', $categoryId))
            // « Visible » = réellement affiché dans la boutique (en ligne et en stock).
            ->when($status === 'visible', fn ($query) => $query->where('is_visible', true)->where('stock', '>', 0))
            ->when($status === 'masque', fn ($query) => $query->where('is_visible', false))
            ->when($status === 'rupture', fn ($query) => $query->where('stock', 0))
            ->when($status === 'stock_faible', fn ($query) => $query->where('stock', '>', 0)->where('stock', '<=', $lowStock))
            ->when($status === 'nouveaute', fn ($query) => $query->where('is_new', true))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::query()->ordered()->get(),
            'search' => $search,
            'categoryId' => $categoryId,
            'status' => $status,
            'lowStock' => $lowStock,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['is_visible' => true, 'is_new' => false, 'stock' => 0, 'unit' => 'pièce']),
            'categories' => Category::query()->ordered()->get(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->productData();
        $data['slug'] = $this->resolveSlug($request->input('slug'), $data['name']);

        $product = Product::query()->create($data);
        $this->storeImages($request, $product);

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Le produit « {$product->name} » a été créé.");
    }

    public function edit(Product $product): View
    {
        $product->load('images');

        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::query()->ordered()->get(),
            'hasOrders' => $product->orderItems()->exists(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->load('images');

        $removeIds = array_values(array_filter(
            $request->removeImageIds(),
            fn (int $id) => $product->images->contains('id', $id)
        ));

        $newImages = $request->file('images', []);
        $kept = $product->images->reject(fn (ProductImage $image) => in_array($image->id, $removeIds, true))->count();

        if (count($newImages) > self::MAX_IMAGES - $kept) {
            throw ValidationException::withMessages([
                'images' => 'Vous pouvez avoir '.self::MAX_IMAGES.' photos maximum par produit : il reste '.max(0, self::MAX_IMAGES - $kept).' emplacement(s).',
            ]);
        }

        $data = $request->productData();

        // Slug laissé vide en modification : on conserve le slug existant pour ne pas casser les liens.
        if (filled($request->input('slug'))) {
            $data['slug'] = (string) $request->input('slug');
        }

        $product->update($data);

        foreach ($product->images->whereIn('id', $removeIds) as $image) {
            ImageUpload::delete($image->path);
            $image->delete();
        }

        $this->storeImages($request, $product->refresh());

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Le produit « {$product->name} » a été mis à jour.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orderItems()->exists()) {
            return redirect()
                ->route('admin.products.index')
                ->with('error', "Impossible de supprimer « {$product->name} » : il figure dans des commandes. Masquez-le plutôt.");
        }

        foreach ($product->images as $image) {
            ImageUpload::delete($image->path);
        }

        $name = $product->name;
        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Le produit « {$name} » a été supprimé.");
    }

    /**
     * Masque ou réaffiche un produit en un clic.
     */
    public function toggle(Product $product): RedirectResponse
    {
        $product->update(['is_visible' => ! $product->is_visible]);

        if (! $product->is_visible) {
            return back()->with('success', "« {$product->name} » a été masqué (toujours présent dans l'administration).");
        }

        return back()->with(
            'success',
            $product->stock > 0
                ? "« {$product->name} » est maintenant visible sur la boutique."
                : "« {$product->name} » est publié : il apparaîtra dans la boutique dès qu'il sera réapprovisionné (stock à 0)."
        );
    }

    /**
     * Duplique un produit avec ses photos, masqué par défaut.
     */
    public function duplicate(Product $product): RedirectResponse
    {
        $product->load('images');

        $copy = $product->replicate();
        $copy->name = Str::limit($product->name, 110, '…').' (copie)';
        $copy->slug = $this->uniqueSlug($copy->name);
        $copy->is_visible = false;
        $copy->is_new = false;
        $copy->save();

        foreach ($product->images as $image) {
            $extension = pathinfo($image->path, PATHINFO_EXTENSION) ?: 'jpg';
            $newPath = 'products/'.Str::uuid().'.'.$extension;

            if (ImageUpload::copy($image->path, $newPath)) {
                $copy->images()->create([
                    'path' => $newPath,
                    'sort_order' => $image->sort_order,
                ]);
            }
        }

        return redirect()
            ->route('admin.products.edit', $copy)
            ->with('success', 'Produit dupliqué (masqué). Vérifiez ses informations avant de le publier.');
    }

    /**
     * Export CSV des produits (format du cahier des charges §21).
     */
    public function export(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['id', 'name', 'category', 'slug', 'price', 'old_price', 'stock', 'unit', 'visible', 'created_at'], ',', '"', '\\');

            Product::query()->with('category')->orderBy('id')->chunk(200, function ($products) use ($handle): void {
                foreach ($products as $product) {
                    fputcsv($handle, [
                        $product->id,
                        $product->name,
                        $product->category?->name,
                        $product->slug,
                        $product->price,
                        $product->old_price,
                        $product->stock,
                        $product->unit,
                        $product->is_visible ? 1 : 0,
                        $product->created_at?->format('Y-m-d H:i:s'),
                    ], ',', '"', '\\');
                }
            });

            fclose($handle);
        }, 'produits-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Modèle CSV vide pour l'import.
     */
    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::IMPORT_HEADERS, ',', '"', '\\');
            fputcsv($handle, ['Crème éclat visage', 'Beauté', 12000, 15000, 10, 'pièce', 'Crème hydratante tous types de peau.', 1, 1], ',', '"', '\\');
            fclose($handle);
        }, 'modele-produits.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Import CSV : lignes valides créées (ou mises à jour si demandé), erreurs listées.
     * Pensé pour les collaborateurs non développeurs : un tableur suffit,
     * les produits existants peuvent recevoir prix, stock et description
     * depuis le même fichier modèle.
     */
    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:2048'],
            'update_existing' => ['nullable', 'boolean'],
        ], [
            'file.required' => 'Choisissez un fichier CSV.',
            'file.file' => 'Le fichier n\'a pas pu être envoyé.',
            'file.max' => 'Le fichier ne doit pas dépasser 2 Mo.',
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        if (! in_array(strtolower($file->getClientOriginalExtension()), ['csv', 'txt'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Le fichier doit être un CSV (extension .csv).',
            ]);
        }

        $result = $this->importCsv($file, (bool) ($validated['update_existing'] ?? false));
        $message = $result['created'].' produit'.($result['created'] > 1 ? 's ont' : ' a').' été importé'.($result['created'] > 1 ? 's' : '').'.';

        if ($result['updated'] > 0) {
            $message .= ' '.$result['updated'].' produit'.($result['updated'] > 1 ? 's ont' : ' a').' été mis à jour.';
        }

        if ($result['skipped'] > 0) {
            $message .= ' '.$result['skipped'].' ligne'.($result['skipped'] > 1 ? 's' : '').' ignorée'.($result['skipped'] > 1 ? 's' : '').' (produit déjà existant).';
        }

        $redirect = redirect()->route('admin.products.index')->with('success', $message);

        if ($result['errors'] !== []) {
            $shown = array_slice($result['errors'], 0, 8);
            $redirect->with('warning', 'Lignes en erreur : '.implode(' ', $shown).(count($result['errors']) > 8 ? ' …' : ''));
        }

        return $redirect;
    }

    /**
     * Import de photos en masse, pensé pour les collaborateurs : chaque
     * fichier téléchargé sur le net et renommé avec le nom (slug) du
     * produit est rattaché automatiquement à ce produit. Les visuels
     * provisoires (SVG nommé avec le slug) sont remplacés.
     */
    public function importPhotos(Request $request): RedirectResponse
    {
        $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:50'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'photos.required' => 'Choisissez au moins une photo.',
            'photos.max' => 'Vous pouvez importer 50 photos à la fois maximum.',
            'photos.*.image' => 'Chaque fichier doit être une image.',
            'photos.*.mimes' => 'Les photos doivent être au format JPG, PNG ou WebP.',
            'photos.*.max' => 'Chaque photo ne doit pas dépasser 2 Mo.',
        ]);

        $matched = 0;
        $unmatched = [];

        foreach ($request->file('photos', []) as $file) {
            $slug = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
            $product = $slug !== ''
                ? Product::query()->where('slug', $slug)->with('images')->first()
                : null;

            if ($product === null) {
                $unmatched[] = $file->getClientOriginalName();
                continue;
            }

            // Visuel provisoire de ce produit (SVG au nom du slug) : remplacé.
            foreach ($product->images as $image) {
                if ($image->path === 'products/'.$slug.'.svg') {
                    ImageUpload::delete($image->path);
                    $image->delete();
                }
            }

            $product->load('images');
            $product->images()->create([
                'path' => ImageUpload::store($file, 'products'),
                'sort_order' => (int) $product->images->max('sort_order') + 1,
            ]);
            $matched++;
        }

        $redirect = redirect()->route('admin.products.index')
            ->with('success', $matched.' photo'.($matched > 1 ? 's ont' : ' a').' été rattachée'.($matched > 1 ? 's' : '').' à son produit.');

        if ($unmatched !== []) {
            $shown = array_slice($unmatched, 0, 8);
            $redirect->with('warning', 'Aucun produit trouvé pour : '.implode(' ', $shown).(count($unmatched) > 8 ? ' …' : ''));
        }

        return $redirect;
    }

    /**
     * Analyse le CSV et crée les produits valides (ou met à jour les
     * existants quand la case correspondante est cochée).
     *
     * @return array{created: int, updated: int, skipped: int, errors: list<string>}
     */
    private function importCsv(UploadedFile $file, bool $updateExisting = false): array
    {
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'Le fichier n\'a pas pu être lu.']);
        }

        $firstLine = (string) fgets($handle);
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine) ?? '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $header = fgetcsv($handle, 0, $delimiter, '"', '\\');

        if ($header === false) {
            fclose($handle);

            return ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => ['Le fichier CSV est vide.']];
        }

        $header = array_map(
            fn ($column) => str_replace([' ', '-'], '_', mb_strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $column) ?? ''))),
            $header
        );

        $required = ['name', 'category', 'price'];
        $missing = array_diff($required, $header);

        if ($missing !== []) {
            fclose($handle);

            return ['created' => 0, 'skipped' => 0, 'errors' => ['Colonnes obligatoires manquantes : '.implode(', ', $missing).'. Utilisez le modèle fourni.']];
        }

        $index = array_flip($header);
        $categories = Category::query()->get()->keyBy(fn (Category $category) => mb_strtolower($category->name));
        $categoriesBySlug = Category::query()->get()->keyBy('slug');

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $lineNumber = 1;

        while (($row = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            $lineNumber++;

            if ($row === [null] || array_filter($row, fn ($value) => trim((string) $value) !== '') === []) {
                continue;
            }

            $value = function (string $column) use ($row, $index): string {
                return isset($index[$column]) ? trim((string) ($row[$index[$column]] ?? '')) : '';
            };

            $name = $value('name');
            $categoryName = $value('category');
            $price = $value('price');

            if ($name === '') {
                $errors[] = "Ligne {$lineNumber} : nom manquant.";

                continue;
            }

            $category = $categories->get(mb_strtolower($categoryName)) ?? $categoriesBySlug->get(Str::slug($categoryName));

            if ($category === null) {
                $errors[] = "Ligne {$lineNumber} : rayon « {$categoryName} » introuvable.";

                continue;
            }

            if (! is_numeric($price) || (float) $price < 0) {
                $errors[] = "Ligne {$lineNumber} : prix invalide.";

                continue;
            }

            $oldPrice = $value('old_price');
            $oldPrice = $oldPrice === '' ? null : (int) $oldPrice;

            if ($oldPrice !== null && $oldPrice <= (int) $price) {
                $errors[] = "Ligne {$lineNumber} : l'ancien prix doit être supérieur au prix.";

                continue;
            }

            $stockRaw = $value('stock');
            $stock = $stockRaw === '' ? 0 : (int) $stockRaw;

            if ($stock < 0) {
                $errors[] = "Ligne {$lineNumber} : stock négatif.";

                continue;
            }

            $slug = Str::slug($name);
            $existing = $slug !== '' ? Product::query()->where('slug', $slug)->first() : null;

            if ($slug === '' || ($existing !== null && ! $updateExisting)) {
                $skipped++;

                continue;
            }

            $unit = $value('unit');
            $description = $value('description');

            if ($existing !== null) {
                // Mise à jour d'un produit existant : seules les cellules
                // remplies du CSV écrasent les valeurs actuelles.
                $data = [
                    'category_id' => $category->id,
                    'price' => (int) $price,
                    'old_price' => $oldPrice,
                ];

                if ($stockRaw !== '') {
                    $data['stock'] = (int) $stockRaw;
                }

                if ($unit !== '') {
                    $data['unit'] = mb_substr($unit, 0, 30);
                }

                if ($description !== '') {
                    $data['description'] = $description;
                }

                if ($value('visible') !== '') {
                    $data['is_visible'] = $this->csvBoolean($value('visible'), true);
                }

                if ($value('is_new') !== '') {
                    $data['is_new'] = $this->csvBoolean($value('is_new'), false);
                }

                $existing->update($data);
                $updated++;

                continue;
            }

            Product::query()->create([
                'category_id' => $category->id,
                'name' => mb_substr($name, 0, 120),
                'slug' => $slug,
                'price' => (int) $price,
                'old_price' => $oldPrice,
                'stock' => $stock,
                'unit' => $unit === '' ? 'pièce' : mb_substr($unit, 0, 30),
                'description' => $description === '' ? null : $description,
                'is_visible' => $this->csvBoolean($value('visible'), true),
                'is_new' => $this->csvBoolean($value('is_new'), false),
            ]);

            $created++;
        }

        fclose($handle);

        return ['created' => $created, 'updated' => $updated, 'skipped' => $skipped, 'errors' => $errors];
    }

    private function csvBoolean(string $value, bool $default): bool
    {
        if ($value === '') {
            return $default;
        }

        return in_array(mb_strtolower($value), ['1', 'oui', 'yes', 'true', 'vrai'], true);
    }

    private function storeImages(Request $request, Product $product): void
    {
        /** @var list<UploadedFile> $files */
        $files = $request->file('images', []);

        if ($files === []) {
            return;
        }

        $sortOrder = (int) $product->images()->max('sort_order');

        foreach ($files as $file) {
            $sortOrder++;

            $product->images()->create([
                'path' => ImageUpload::store($file, 'products'),
                'sort_order' => $sortOrder,
            ]);
        }
    }

    /**
     * Slug fourni (nettoyé) ou généré depuis le nom, toujours unique.
     */
    private function resolveSlug(mixed $slug, string $name): string
    {
        $slug = Str::slug(trim((string) $slug));

        if ($slug === '') {
            return $this->uniqueSlug($name);
        }

        return $slug;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produit';
        $slug = $base;
        $counter = 2;

        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
