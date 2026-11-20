<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Product;


class CategoryController extends Controller
{
    public function showCategoryAddForm(){
return view('admin.category.addCategoryForm');
    }

     public function handleAddCategory(Request $request){
$request->validate($this->rules());

$category = new Category();
$category->name=$request->name;
     $category->description=$request->description;
     $category->image=$request->image;
     
       $category->save();
        return redirect()
            ->route('category.list')
            ->with('success', 'Category added successfully!');    
        }

            public function showCategoryEditForm($id){
$category = Category::findOrFail($id);
return view('admin.category.editCategoryForm',compact('category'));
    }

     public function handleEditCategory(Request $request,$id){
$request->validate($this->rules());

$category = Category::findOrFail($id);
$category->name=$request->name;
     $category->description=$request->description;
     $category->image=$request->image;

     
       $category->save();
        return redirect()
            ->route('category.list')
            ->with('success', 'Category updated successfully!');    
        }

    private function rules(){
        return [
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:255',
            'image' => 'nullable|string|max:2048',
        ];
    }

        public function deleteCategory($id){
Category::destroy($id);
 return redirect()
            ->route('category.list')
            ->with('success', 'Category Deleted successful!');    
    }

     public function showCategoryList(){
      $categories = Category::with('products')
                      ->withCount('products')
                      ->get();
    
      return view('admin.category.categoryList',compact('categories',));
    }

public function showCategories(Request $request)
{
    $categories = Category::with('products')
        ->withCount('products')

        ->when($request->search, function ($query) use ($request) {

            $query->where(
                'name',
                'like',
                '%' . $request->search . '%'
            );

        })

        ->paginate(10);

    return view(
        'user.categories',
        compact('categories')
    );
}

    }


