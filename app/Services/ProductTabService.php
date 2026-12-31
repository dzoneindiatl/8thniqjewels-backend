<?php
namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\{ProductVariantValue,VariantValue};
use App\Models\ProductVariantCombination;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\ProductGraphics;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProductTabService
{


    public function step1(array $data)
    {    

        $product = isset($data['product_id']) && $data['product_id']
            ? Product::findOrFail($data['product_id'])
            : new Product(); 
        $product->product_type         = $data['product_type'];
        $product->main_category_id     = $data['main_category_id'];
        $product->main_sub_category_id = $data['main_sub_category_id'] ?? null;
        $product->main_child_category_id  = $data['main_child_cate_id'] ?? null;
        $product->collection_ids          = $data['product_collection_id'] ?? null; 

        $product->save();
        $productId = $product->id ;  
        \DB::transaction(function () use ($data, $productId) {

            $incomingVariants = $data['variant'] ?? []; 
            $existingVariants = ProductVariant::where('product_id', $productId)->get()->keyBy('variant_id');
            $existingValues = ProductVariantValue::where('product_id', $productId)->get();
            $incomingVariantIds = collect($incomingVariants)->unique()->values();
            $incomingValueMap = collect();

            foreach ($incomingVariants as $i => $variantId) {
                $variantModel = $existingVariants[$variantId] ?? ProductVariant::create([
                    'product_id' => $productId,
                    'variant_id' => $variantId
                ]);

                $incomingValueIds = collect($data['variant_values'][$i])->map(fn($v) => (int) $v)->unique()->values();
                $incomingValueMap->push([
                    'variant_id' => $variantId,
                    'product_variant_id' => $variantModel->id,
                    'values' => $incomingValueIds
                ]);
          
                foreach ($incomingValueIds as $valueId) {
                    $exists = $existingValues->firstWhere(function ($val) use ($variantModel, $valueId) {
                        return $val->product_variant_id == $variantModel->id && $val->variant_value_id == $valueId;
                    });

                    if (!$exists) {
                        ProductVariantValue::create([
                            'product_variant_id' => $variantModel->id,
                            'variant_value_id'   => $valueId,
                            'product_id'         => $productId
                        ]);
                    }
                }
            }

            $validProductVariantIds = $incomingValueMap->pluck('product_variant_id')->toArray();
            $validValueCombos = $incomingValueMap->flatMap(function ($row) {
                return $row['values']->map(fn($v) => $row['product_variant_id'] . '|' . $v);
            })->toArray();

            foreach ($existingValues as $value) {
                $key = $value->product_variant_id . '|' . $value->variant_value_id;
                if (!in_array($key, $validValueCombos)) {
                    $value->delete();
                }
            }

            // Delete variants not in new input
            foreach ($existingVariants as $variantId => $variant) {
                if (!$incomingVariantIds->contains($variantId)) {
                    $variant->delete();
                }
            }

            // Generate combinations (same as before)
            $variantValueMap = $data['variant_values'] ?? [];

            $uniqueGroups = collect($variantValueMap)->unique(function ($item) {
                return implode('_', $item);
            })->values()->toArray();

            $combinations = $this->cartesianProduct($uniqueGroups);

            foreach ($combinations as $combo) {
               
              $valueIds = array_map('intval', $combo);
              
                $jsonCombo = json_encode($valueIds);   

                $existing = ProductVariantCombination::where('product_id', $productId)
                ->where('combination_id', $jsonCombo) 
                ->first();

                if ($existing) continue;
                 
                $values = collect($valueIds)
                    ->map(function ($id) {
                        return \App\Models\VariantValue::find($id);
                    })
                    ->filter();

                    $name = $values->pluck('name')->implode(' ');
                    $sku  = strtolower($values->pluck('name')->implode('_'));

                    ProductVariantCombination::create([
                        'product_id'     => $productId,
                        'sku'            => $sku,
                        'combination_id' => json_encode($valueIds),
                        'name'           => $name,
                        'selling_price'  => 0.0,
                        'price'          => 0.0,
                        'qty'            => 0,
                    ]);
            }

            $newJsonCombos = collect($combinations)->map(fn($combo) => json_encode(array_map('intval', $combo)))->toArray();

            ProductVariantCombination::where('product_id', $productId)
                ->whereNotIn('combination_id', $newJsonCombos)
                ->delete();
            });

        return $product;
    }

    private function cartesianProduct($arrays)
    {
        $result = [[]];
        foreach ($arrays as $property => $property_values) {
            $tmp = [];
            foreach ($result as $result_item) {
                foreach ($property_values as $property_value) {
                    $tmp[] = array_merge($result_item, [$property_value]);
                }
            }
            $result = $tmp;
        }
        return $result;
    }

    public function step3(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $productTags = is_array($data['product_tags'] ?? null)
                ? implode(',', $data['product_tags']) : ($data['product_tags'] ?? '');

            $product = Product::findOrFail($data['product_id']);
            
            $buying_price = 0;
            if($data['buying_price'] > 0){
                $buying_price = $data['buying_price'];
            }
            $discount = 0;
            if($data['discount'] > 0){
                $discount = $data['discount'];
            }
            $selling_price = 0;
            if($data['selling_price'] > 0){
                $selling_price = $data['selling_price'];
            }
            $qty = 0;
            if($data['qty'] > 0){
                $qty = $data['qty'];
            }
            
            $finalData = [
                'parent_id' => 0,
                'name' => $data['name'],
                'slug' => Str::slug($data['name']) . '-' . uniqid(),
                'sku' => $data['sku'],
                "country_origin"=>$data['country_origin'],
              
                // Related Categories (Multi)
                'category_id' => !empty($data['category_id']) ? json_encode($data['category_id']) : '',
                'sub_category_id' => !empty($data['sub_category_id']) ? json_encode($data['sub_category_id']) : '',
                'child_category_id' => !empty($data['child_category_id']) ? json_encode($data['child_category_id']) : '',

                // Related Products
                'related_product_categores_id' => $data['categorys_id'] ?? '',
                'related_product_subcategory_id' => $data['subcategory_id'] ?? '',
                'related_products' => (isset($data['Product_id']) && is_array($data['Product_id']))
                    ? implode(',', $data['Product_id']) : '',

                // Descriptions
                'description' => @$data['description'] ?? '',
                'specification' => @$data['specification'] ?? '',
                'short_description' => @$data['short_description'] ?? '',
                'long_description' => @$data['long_description'] ?? '',
                'product_details' => @$data['product_details'] ?? '',
                'others' => @$data['others'] ?? '',

                // Pricing
                'buying_price' => $buying_price,
                'discount' => $discount,
                'discount_type' => $data['discount_type'] ?? '',
                'selling_price' => $selling_price,
                'qty' => $qty,

                // Weight
                'weight' => $data['weight'] ?? '',
                'weight_type' => $data['weight_type'] ?? '',

                'product_tags' => $productTags,

                // Status & Flags
                'draf' => 0,
                'is_active' => $data['is_active'] ?? 1,
                'is_new' => isset($data['is_new']) ? 1 : 0,
                'is_new_arrivals' => isset($data['is_new_arrivals']) ? 1 : 0,
                'is_featured' => isset($data['is_featured']) ? 1 : 0,
                'trending' => isset($data['trending']) ? 1 : 0,
                'best_selling' => isset($data['best_selling']) ? 1 : 0,
                'best_seller' => isset($data['best_seller']) ? 1 : 0,

                // Miscellaneous
                'hsn' => $data['hsn'] ?? '',
                'bar_code' => $data['bar_code'] ?? '',
                'wash_care' => $data['wash_care'] ?? '',
                'max_selling_units' => $data['max_selling_units'] ?? '',
                'min_selling_units' => $data['min_selling_units'] ?? '',
                'updated_by' => Auth::user()->id
            ];

            $i = 1;
            $j = 0;
            foreach($data['content'] ?? [] as $sectionId){
                $fieldName = 'content_'.$i;
                $finalData[$fieldName] = $data['content'][$j] ?? '';
                $i++;
                $j++;
            }
            $product->update($finalData);

            if(!isset($data['variant_name'])){
                $this->handleWithoutVariants($product, $data);
            } else {
                $this->handleVariants($product, $data);
            }
            $this->handleAttributes($product, $data);
            $this->handleGraphics($product, $data);
            return $product;
        });
    }

    protected function handleWithoutVariants(Product $product, array $data)
    {
        $sku         = strtolower(str_replace(' ', '', $data['sku']));
        $price       = $data['buying_price'] ?? 0;
        $salePrice   = $data['selling_price'] ?? $price;
        $qty         = $data['qty'] ?? 0;
        $discount    = $data['discount'] ?? null;
        $discountType = $data['discount_type'] ?? null;

        $existing = ProductVariantCombination::where('product_id', $product->id)->first();
        if ($existing) {
            $existing->update([
                'sku'           => $sku,
                'selling_price' => $salePrice,
                'price'         => $price,
                'qty'           => $qty,
                'discount'      => $discount,
                'discount_type' => $discountType,
                'status'        => "1"
            ]);
        } else {
            // Create new
            ProductVariantCombination::create([
                'product_id'     => $product->id,
                'sku'            => $sku,
                // 'combination_id' => [],
                'selling_price'  => $salePrice,
                'price'          => $price,
                'qty'            => $qty,
                'discount'       => $discount,
                'discount_type'  => $discountType,
                'status'         => "1"
            ]);
        }
    }

    protected function handleVariants(Product $product, array $data)
    {   
        ProductVariantValue::where('product_id', $product->id)->update(['is_main' => 0]);

        if (!empty($data['main_variant'])) {
            ProductVariantValue::where('product_id', $product->id)
                ->where('variant_value_id', $data['main_variant'])
                ->update(['is_main' => 1]);
        }
        $submittedCombinations = [];
        $totalCombinations = count($data['variant_name'] ?? []);
        for ($i = 0; $i < $totalCombinations; $i++) {
            $product_sku = strtolower(str_replace(' ', '', $data['sku']));
            $varient_sku = strtolower(str_replace(' ', '', $data['variant_sku'][$i]));
        
            $sku         = $varient_sku; 
            $combo       = $data['combo'][$i] ?? '';
            $price       = $data['variant_price'][$i] ?? 0;
            $salePrice   = $data['variant_sale_price'][$i] ?? $price;
            $qty         = $data['variant_qty'][$i] ?? 0;
            $discount    = $data['variant_discount'][$i] ?? null;
            $discountType = $data['variant_discount_type'][$i] ?? null;

            $valueIds = array_map('intval', explode('_', $combo));
            $encodedCombo = json_encode($valueIds);
            $submittedCombinations[] = $encodedCombo;

    
            $existing = ProductVariantCombination::where('product_id', $product->id)
                ->where('combination_id', $encodedCombo)
                ->first();

            if ($existing) {
               
                $existing->update([
                    'sku'           => $sku,
                    'selling_price' => $salePrice,
                    'price'         => $price,
                    'qty'           => $qty,
                    'discount'      => $discount,
                    'discount_type' => $discountType,
                    'status'        => "1"
                ]);
            } else {
                // Create new
                ProductVariantCombination::create([
                    'product_id'     => $product->id,
                    'sku'            => $sku,
                    'combination_id' => $encodedCombo,
                    'selling_price'  => $salePrice,
                    'price'          => $price,
                    'qty'            => $qty,
                    'discount'       => $discount,
                    'discount_type'  => $discountType,
                    'status'         => "1"
                ]);
            }
        }

        ProductVariantCombination::where('product_id', $product->id)
            ->whereNotIn('combination_id', $submittedCombinations)
            ->update(['status' => "0"]);
    }



    protected function handleAttributes(Product $product, array $data)
    {
        ProductAttribute::where('product_id', $product->id)->delete();
        $attributeIds = $data['attribute_ids'] ?? [];
        $attributeValueIds = $data['attribute_value_ids'] ?? [];

        foreach ($attributeIds as $attributeId) {
            $selectedValueId = $attributeValueIds[$attributeId][0] ?? null;
            if ($selectedValueId) {
                ProductAttribute::create([
                    'product_id'         => $product->id,
                    'attribute_id'       => $attributeId,
                    'attribute_value_id' => $selectedValueId,
                ]);
            }
        }
    }

    protected function handleGraphics(Product $product, array $data)
    {
        $folder_path = strtoupper(date('M') . date('Y')) . "/"; 
        $imagePath = config('constant.PRODUCT_IMAGE_ROOT_PATH').$folder_path;
        foreach ($data['variant_images'] ?? [] as $primaryId => $files) {
            ProductGraphics::where('variant_id', $primaryId)
                ->where('product_id', $product->id)
                ->update([
                    'is_front'        => 0,
                    'is_back'         => 0,
                    'is_variant_icon' => 0
                ]);
                $frontValue = $data['front_image'][$primaryId] ?? null;
                $backValue  = $data['back_image'][$primaryId] ?? null;
                $iconValue  = $data['variant_icon'][$primaryId] ?? null;
                $frontIndex = $frontValue? (int) explode('-', $frontValue)[1]: null;
                $backIndex = $backValue? (int) explode('-', $backValue)[1]: null;
                $iconIndex = $iconValue? (int) explode('-', $iconValue)[1]: null;
                foreach ($files as $index => $file) {
                    if (!$file || !$file->isValid()) {
                        continue;
                    }

                $name = uniqid("variant_{$primaryId}_") . '.webp';
                if (!file_exists($imagePath)) {
                    mkdir($imagePath, 0755, true);
                }
                $sourcePath = $file->getPathname();
                $extension = strtolower($file->getClientOriginalExtension());

                switch ($extension) {

                    case 'jpg':
                    case 'jpeg':
                        $sourceImage = imagecreatefromjpeg($sourcePath);
                        break;

                    case 'png':
                        $sourceImage = imagecreatefrompng($sourcePath);

                        // Preserve transparency
                        imagepalettetotruecolor($sourceImage);
                        imagealphablending($sourceImage, false);
                        imagesavealpha($sourceImage, true);
                        break;

                    case 'gif':
                        $sourceImage = imagecreatefromgif($sourcePath);

                        // Preserve transparency
                        imagepalettetotruecolor($sourceImage);
                        imagealphablending($sourceImage, false);
                        imagesavealpha($sourceImage, true);
                        break;

                    case 'webp':
                        $sourceImage = imagecreatefromwebp($sourcePath);
                        break;

                    default:
                        continue 2;
                }

                if (!$sourceImage) {
                    continue;
                }

                imagewebp($sourceImage,$imagePath . DIRECTORY_SEPARATOR . $name,85);
                imagedestroy($sourceImage);
                ProductGraphics::create([
                    'product_id'       => $product->id,
                    'variant_id'       => $primaryId,
                    'product_type'     => 'variant_group',
                    'graphic_type'     => 'image',
                    'graphic'          => $folder_path . $name,
                    'status'           => 1,
                    'is_front' => ((int) $index === $frontIndex) ? 1 : 0,
                    'is_back' => ((int) $index === $backIndex) ? 1 : 0,
                    'is_variant_icon' => ((int) $index === $iconIndex) ? 1 : 0,
                ]);
            }
        }

        foreach ($data['variant_video'] ?? [] as $primaryId => $file) {
            if ($file->isValid()) {
                // Validate file size (1 MB = 1,048,576 bytes)
                if ($file->getSize() > 1048576) {
                    continue;
                }

                $name = uniqid('variant_video_' . $primaryId . '_') . '.' . $file->getClientOriginalExtension();
                $file->move($imagePath, $name);

                ProductGraphics::create([
                    'product_id' => $product->id,
                    'variant_id' => $primaryId,
                    'product_type' => 'variant_group',
                    'graphic_type' => 'video',
                    'graphic' => $name,
                    'status' => 1,
                    'is_front' => 0,
                    'is_back' => 0,
                    'is_variant_icon' => 0,
                ]);
            }
        }

    }

    public function updateFrontBackVariantImage( $variantId, $imgId, $type = 'front', $productid)
    {
        $image = ProductGraphics::where('variant_id', $variantId)->where('id', $imgId)->first();
    
        if (!$image) {
            return false;
        }

        if ($type === 'front') {
            $alreadyExistIMgWithSameType = ProductGraphics::where('variant_id', $variantId)->where('product_id', $productid)->get();
            if($alreadyExistIMgWithSameType){
                ProductGraphics::where('variant_id', $variantId)->where('product_id', $productid)->update(['is_front' => 0]);
            }
            ProductGraphics::where('id', $imgId)->update(['is_front' => 1]);
    
        }
        elseif ($type === 'back') {
            $alreadyExistIMgWithSameType = ProductGraphics::where('variant_id', $variantId)->where('product_id', $productid)->get();
            if($alreadyExistIMgWithSameType){
                ProductGraphics::where('variant_id', $variantId)->where('product_id', $productid)->update(['is_back' => 0]);
            }

            ProductGraphics::where('id', $imgId)->update(['is_back' => 1]);
    
        }
        elseif ($type === 'icon') {
            $alreadyExistIMgWithSameType = ProductGraphics::where('variant_id', $variantId)->where('product_id', $productid)->get();
            if($alreadyExistIMgWithSameType){
                ProductGraphics::where('variant_id', $variantId)->where('product_id', $productid)->update(['is_variant_icon' => 0]);
            }

            ProductGraphics::where('id', $imgId)->update(['is_variant_icon' => 1]);
    
        } else {
            return false;
        }
    
        return true;
    }
}
