<?php
/*
================================================================================
  ORDER ITEM MODEL PATCH
================================================================================
  TAMBAHKAN ke fillable & casts di app/Models/OrderItem.php
================================================================================
*/

// Tambah ke $fillable
protected $fillable = [
    // ... yang sudah ada
    'kitchen_status',
    'kitchen_started_at',
    'kitchen_ready_at',
    'served_at',
];

// Tambah ke casts (atau bikin method casts() kalau belum ada)
protected $casts = [
    // ... yang sudah ada
    'kitchen_started_at' => 'datetime',
    'kitchen_ready_at'   => 'datetime',
    'served_at'          => 'datetime',
];
