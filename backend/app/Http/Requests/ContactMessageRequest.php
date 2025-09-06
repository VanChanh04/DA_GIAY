<?php


namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'min:2'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[\d\s\+\-\(\)]+$/'],
            'subject' => ['required', 'string', 'max:500', 'min:5'],
            'message' => ['required', 'string', 'max:5000', 'min:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Họ và tên là bắt buộc.',
            'name.min' => 'Họ và tên phải có ít nhất 2 ký tự.',
            'name.max' => 'Họ và tên không được vượt quá 255 ký tự.',
            
            'email.required' => 'Email là bắt buộc.',
            'email.email' => 'Định dạng email không hợp lệ.',
            'email.max' => 'Email không được vượt quá 255 ký tự.',
            
            'phone.regex' => 'Số điện thoại không hợp lệ.',
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
            
            'subject.required' => 'Chủ đề là bắt buộc.',
            'subject.min' => 'Chủ đề phải có ít nhất 5 ký tự.',
            'subject.max' => 'Chủ đề không được vượt quá 500 ký tự.',
            
            'message.required' => 'Tin nhắn là bắt buộc.',
            'message.min' => 'Tin nhắn phải có ít nhất 10 ký tự.',
            'message.max' => 'Tin nhắn không được vượt quá 5000 ký tự.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim($this->name),
            'email' => trim(strtolower($this->email)),
            'phone' => $this->phone ? trim($this->phone) : null,
            'subject' => trim($this->subject),
            'message' => trim($this->message),
        ]);
    }
}