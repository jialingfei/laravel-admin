<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdminCreateRequest extends FormRequest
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
        return [
            'username' => 'required|min:4|unique:admin',
            #'phone' => 'required|numeric|regex:/^1[3456789][0-9]{9}$/|unique:admin',
            'name' => 'required|unique:admin',
            'password' => 'required|confirmed|min:6|max:14',
            #'email' => 'required|email|unique:admin'
        ];
    }
}
