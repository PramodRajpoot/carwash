<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PartnerFeedback extends Model
{
    use HasFactory;

    public const AVAILABLE_PAGES = [
        'home',
        'outlet',
    ];

    protected $fillable = ['city', 'quote', 'thumbnail_path', 'video_path', 'is_active', 'pages'];

    protected $casts = [
        'is_active' => 'boolean',
        'pages' => 'array',
    ];

    /**
     * Check whether this happy customer entry should be displayed on the given page key.
     */
    public function isVisibleOnPage(string $page): bool
    {
        $pages = is_array($this->pages) ? $this->pages : self::AVAILABLE_PAGES;
        return in_array($page, $pages, true);
    }
}
