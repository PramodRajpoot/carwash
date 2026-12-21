<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GalleryImage extends Model
{
    use HasFactory;

    public const AVAILABLE_PAGES = [
        'home',
        'outlet',
        'become_partner',
    ];

    protected $fillable = [
        'image_path',
        'caption',
        'location',
        'pages',
        'order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'pages' => 'array',
    ];

    /**
     * Check whether this gallery image should be displayed on the given page key.
     */
    public function isVisibleOnPage(string $page): bool
    {
        $pages = is_array($this->pages) ? $this->pages : [];
        return in_array($page, $pages, true);
    }
}
