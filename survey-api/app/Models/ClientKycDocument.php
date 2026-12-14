<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientKycDocument extends Model
{
    protected $fillable = [
        'client_id', 'id_type', 'id_document_path', 'personal_photo_path',
        'registration_certificate_path', 'registration_type', 'registration_photo_path',
        'nid_document_path', 'citizenship_document_path', 'passport_document_path', 'pan_document_path',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
