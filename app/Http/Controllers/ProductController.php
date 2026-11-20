<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProductDetail;


class ProductController extends Controller
{
    
  public function showProductAddForm(){
    $categories= Category::all();
return view('admin.products.addProductForm',compact('categories'));
    }

     public function handleAddProduct(Request $request){
$request->validate($this->rules());

$product = new Product();
$product->name=$request->name;
     $product->description=$request->description;
     $product->price=$request->price;
     $product->quantity=$request->quantity;
     $product->image=$request->image;
     $product->category_id = $request->category_id;
       $product->save();
        $this->saveDetails($product, $request);
        return redirect()
            ->route('product.list')
            ->with('success', 'Product added successfully!');    
        }

            public function showProductEditForm($id){
$product = Product::findOrFail($id);
$categories = Category::all();
return view('admin.products.editProductForm',compact('product','categories'));
    }

     public function handleEditProduct(Request $request,$id){
$request->validate($this->rules());

$product = Product::findOrFail($id);
$product->name=$request->name;
     $product->description=$request->description;
       $product->price=$request->price;
     $product->quantity=$request->quantity;
     $product->image=$request->image;
     $product->category_id = $request->category_id;
       $product->save();
        $this->saveDetails($product, $request);
        return redirect()
            ->route('product.list')
            ->with('success', 'Product updated successfully!');    
        }

    private function rules(){
        return [
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:0',
            'image' => 'nullable|string|max:2048',
            'category_id' => 'required|exists:categories,id',
            'brand' => 'nullable|string|max:100',
            'colors' => 'nullable|string|max:255',
            'full_description' => 'nullable|string',
        ];
    }

    private function saveDetails(Product $product, Request $request)
    {
        $colors = collect(explode(',', (string) $request->colors))
            ->map(fn ($color) => trim($color))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $details = ProductDetail::firstOrNew(['product_id' => $product->id]);
        $details->brand = $request->brand ?: null;
        $details->colors = $colors ?: null;
        $details->full_description = $request->full_description ?: null;
        $details->save();
    }

    public function showProduct($id)
    {
        $product = Product::with(['category', 'details'])->findOrFail($id);

        $similarProducts = Product::with('category')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->inRandomOrder()
            ->take(5)
            ->get();

        if ($similarProducts->count() < 4) {
            $extra = Product::with('category')
                ->where('id', '!=', $product->id)
                ->whereNotIn('id', $similarProducts->pluck('id'))
                ->inRandomOrder()
                ->take(4 - $similarProducts->count())
                ->get();

            $similarProducts = $similarProducts->concat($extra);
        }

        return view('user.productDetails', compact('product', 'similarProducts'));
    }

        public function deleteProduct($id){
Product::destroy($id);
 return redirect()
            ->route('product.list')
            ->with('success', 'Product Deleted successful!');    
    }

    public function showProductList(Request $request)
{
    $products = Product::with('category')

        ->when($request->search, function ($query) use ($request) {

            $query->where(
                'name',
                'like',
                '%' . $request->search . '%'
            );

        })

        ->when($request->category, function ($query) use ($request) {

            $query->where(
                'category_id',
                $request->category
            );

        })

        ->paginate(10);

    $categories = Category::all();

    return view(
        'admin.products.productList',
        compact('products', 'categories')
    );
}


public function showProducts(Request $request){
    $categories = Category::all();
$products = Product::with('category')

        ->when($request->search, function ($query) use ($request) {

            $query->where(
                'name',
                'like',
                '%' . $request->search . '%'
            );

        })

        ->when($request->category, function ($query) use ($request) {

            $query->where(
                'category_id',
                $request->category
            );

        })

        ->paginate(10);

    $selectedCategory = $request->category
        ? $categories->firstWhere('id', $request->category)
        : null;

    return view('user.products',compact('products','categories','selectedCategory'));
}


}