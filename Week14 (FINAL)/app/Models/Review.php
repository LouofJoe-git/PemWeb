<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory;

    protected $table = 'reviews';

    protected $fillable = [
        'ticket_code',
        'reviewer_name',
        'faculty',
        'rating',
        'comment',
        'order_summary',
        'is_verified',
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_verified' => 'boolean',
    ];

    public function getInitials(): string
    {
        $parts = preg_split('/\s+/', trim($this->reviewer_name));
        if (!$parts) {
            return 'M';
        }
        $first = strtoupper(substr($parts[0], 0, 1));
        $second = isset($parts[1]) ? strtoupper(substr($parts[1], 0, 1)) : '';
        return $first . $second;
    }

    public function toApiArray(): array
    {
        return [
            'id' => (int) $this->id,
            'ticket_code' => $this->ticket_code,
            'reviewer_name' => $this->reviewer_name,
            'initials' => $this->getInitials(),
            'faculty' => $this->faculty ?: 'Mahasiswa UMM',
            'rating' => (int) $this->rating,
            'comment' => $this->comment,
            'order_summary' => $this->order_summary ?: 'Layanan Cetak Cepatik',
            'is_verified' => (bool) $this->is_verified,
            'date' => $this->created_at ? $this->created_at->format('d M Y') : date('d M Y'),
        ];
    }
}
