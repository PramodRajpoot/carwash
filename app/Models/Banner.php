<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    use HasFactory;

    public const AVAILABLE_PAGES = [
        'home',
        'outlet',
        'become_partner',
    ];

    protected $fillable = ['image_path', 'order', 'is_active', 'pages'];

    protected $casts = [
        'is_active' => 'boolean',
        'pages' => 'array',
    ];

    /**
     * Check whether this banner should be displayed on the given page key.
     */
    public function isVisibleOnPage(string $page): bool
    {
        $pages = is_array($this->pages) ? $this->pages : self::AVAILABLE_PAGES;
        return in_array($page, $pages, true);
    }
}
