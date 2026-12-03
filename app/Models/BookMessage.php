<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BookMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'book_id',
        'name',
        'email',
        'phone',
        'country_code',
        'message',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    /**
     * Get the book this message is about.
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function replyUrl(): string
    {
        $address = str_replace('%40', '@', rawurlencode($this->email));
        $title = Str::squish($this->book?->title ?? 'أحد كتب المكتبة');
        $subject = rawurlencode('ردّ على رسالتك بخصوص «' . $title . '»');

        return 'mailto:' . $address . '?subject=' . $subject;
    }
}
