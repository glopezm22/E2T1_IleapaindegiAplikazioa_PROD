<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePortfolioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id'             => 'required|exists:students,id',
            'appointment_service_id' => 'nullable|exists:appointment_services,id',
            'type'                   => 'required|in:corte,color,mecha,tratamiento,otro',
            'title'                  => 'nullable|string|max:255',
            'description'            => 'nullable|string|max:2000',
            'before_photos'          => 'nullable|array|max:5',
            'before_photos.*'        => 'image|mimes:jpeg,png,jpg,webp|max:5120',
            'after_photos'           => 'nullable|array|max:5',
            'after_photos.*'         => 'image|mimes:jpeg,png,jpg,webp|max:5120',
        ];
    }
}
