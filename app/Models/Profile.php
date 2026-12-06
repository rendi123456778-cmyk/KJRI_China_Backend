<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'city_id',
    'category_id',
    'visa_type_id',
    'gender',
    'occupation',
    'visa_start_date',
    'visa_end_date',
    'home_lat',
    'home_lng',
    'visa_document_path',
    'nik',
    'nik_hash',
    'birth_place',
    'birth_date',
    'passport_number',
    'passport_number_hash',
    'passport_issue_date',
    'passport_expiry_date',
    'country',
    'address',
    'phone',
    'institution',
    'emergency_contact_name',
    'emergency_contact_phone',
    'emergency_contact_address',
    'passport_document_path',
    'passport_document_name',
    'visa_document_name',
    'tags',
])]
#[Hidden(['nik_hash', 'passport_number_hash', 'passport_document_path', 'visa_document_path'])]

class Profile extends Model
{
    // flag ini dipakai ui tanpa membocorkan lokasi file aslinya.
    protected $appends = ['has_visa_document', 'has_passport_document'];

    protected function hasVisaDocument(): Attribute
    {
        return Attribute::get(fn () => filled($this->visa_document_path));
    }

    protected function hasPassportDocument(): Attribute
    {
        return Attribute::get(fn () => filled($this->passport_document_path));
    }

    protected function casts(): array
    {
        // nik dan paspor dienkripsi otomatis saat dibaca atau disimpan lewat model.
        return [
            'nik' => 'encrypted',
            'passport_number' => 'encrypted',
            'birth_date' => 'date:Y-m-d',
            'passport_issue_date' => 'date:Y-m-d',
            'passport_expiry_date' => 'date:Y-m-d',
            'visa_start_date' => 'date:Y-m-d',
            'visa_end_date' => 'date:Y-m-d',
            'home_lat' => 'float',
            'home_lng' => 'float',
            'tags' => 'array',
        ];
    }

    // profil nyambung ke akun, kota, kategori, dan jenis visa.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
    public function visaType(): BelongsTo
    {
        return $this->belongsTo(VisaType::class);
    }
}
