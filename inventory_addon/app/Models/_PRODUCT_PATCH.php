<?php
/*
================================================================================
  PRODUCT MODEL PATCH — Tambah relasi recipeItems
================================================================================
  TAMBAHKAN method di app/Models/Product.php:
================================================================================
*/

public function recipeItems()
{
    return $this->hasMany(\App\Models\RecipeItem::class);
}
