<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $return = [
            'name' => 'required|min:2',
            'phone' => 'required|numeric|regex:/^1[3456789][0-9]{9}$/|unique:admin,phone,' . $this->get('id') . ',id',
            'email' => 'required|email|unique:admin,email,' . $this->get('id') . ',id'
        ];
        return $return;
    }
}