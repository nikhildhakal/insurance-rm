<?php

namespace App\Http\Controllers;

use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'         => 'sometimes|string|max:255',
            'email'        => 'sometimes|email|unique:users,email,' . $user->id,
            'phone'        => 'nullable|string',
            'company_name' => 'nullable|string',
            'license'      => 'nullable|string',
            'vat'          => 'nullable|string',
            'expertise'    => 'nullable|string',
            'class'        => 'nullable|string',
            'surveyor_type' => 'nullable|in:individual,firm',
            'registration_type' => 'nullable|in:vat,pan',
            'surveyor_station' => 'nullable|string|max:255',
            'logo'         => 'nullable|image|max:2048',
            'profile_photo' => 'nullable|image|max:2048',
            'digital_signature' => 'nullable|image|max:2048',
            'digital_stamp' => 'nullable|image|max:2048',
            'current_password'      => 'nullable|string',
            'password'              => 'nullable|min:8|confirmed',
        ]);

        if (!empty($data['password'])) {
            if (!Hash::check($data['current_password'], $user->password)) {
                return response()->json(['message' => 'Current password is incorrect.'], 422);
            }
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        unset($data['current_password'], $data['password_confirmation']);

        // Handle logo upload using FileUploadService
        if ($request->hasFile('logo')) {
            // Delete old logo if exists
            if ($user->logo) {
                FileUploadService::deleteDocument($user->logo);
            }

            // Upload new logo
            $data['logo'] = FileUploadService::uploadDocument(
                $request->file('logo'),
                $user->id,
                'logo'
            );
        }

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo) {
                FileUploadService::deleteDocument($user->profile_photo);
            }
            $data['profile_photo'] = FileUploadService::uploadDocument(
                $request->file('profile_photo'),
                $user->id,
                'profile_photo'
            );
        }

        if ($request->hasFile('digital_signature')) {
            if ($user->digital_signature) {
                FileUploadService::deleteDocument($user->digital_signature);
            }

            $data['digital_signature'] = FileUploadService::uploadDocument(
                $request->file('digital_signature'),
                $user->id,
                'digital_signature'
            );
        }

        if ($request->hasFile('digital_stamp')) {
            if ($user->digital_stamp) {
                FileUploadService::deleteDocument($user->digital_stamp);
            }

            $data['digital_stamp'] = FileUploadService::uploadDocument(
                $request->file('digital_stamp'),
                $user->id,
                'digital_stamp'
            );
        }

        $user->update($data);

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'company_name' => $user->company_name,
                'license' => $user->license,
                'vat' => $user->vat,
                'expertise' => $user->expertise,
                'class' => $user->class,
                'surveyor_type' => $user->surveyor_type,
                'registration_type' => $user->registration_type,
                'surveyor_station' => $user->surveyor_station,
                'logo' => $user->logo ? Storage::disk('public')->url($user->logo) : null,
                'profile_photo_url' => $user->profile_photo_url,
                'digital_signature' => FileUploadService::getDocumentUrl($user->digital_signature),
                'digital_stamp' => FileUploadService::getDocumentUrl($user->digital_stamp),
                'digital_signature_url' => $user->digital_signature_url,
                'digital_stamp_url' => $user->digital_stamp_url,
                'role' => $user->role,
            ]
        ]);
    }
}
