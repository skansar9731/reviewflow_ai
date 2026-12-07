<?php

namespace App\Http\Requests\Business\Concerns;

use Illuminate\Validation\Validator;

trait ValidatesLogoUpload
{
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $file = $this->file('logo');

            if ($file === null || $file->isValid()) {
                return;
            }

            $message = match ($file->getError()) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => sprintf(
                    'The logo exceeds the server upload limit (%s). Please upload an image of 2 MB or less.',
                    ini_get('upload_max_filesize') ?: '2M'
                ),
                UPLOAD_ERR_PARTIAL => 'The logo was only partially uploaded. Please try again.',
                UPLOAD_ERR_NO_TMP_DIR => 'The server is missing a temporary folder for file uploads.',
                UPLOAD_ERR_CANT_WRITE => 'The server failed to write the uploaded logo to disk.',
                UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the logo upload.',
                default => 'The logo failed to upload. Please ensure it is a valid image under 2 MB.',
            };

            $validator->errors()->add('logo', $message);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function logoMessages(): array
    {
        return [
            'logo.image' => 'The logo must be a valid image file.',
            'logo.mimes' => 'The logo must be a JPG, JPEG, PNG, or WEBP image.',
            'logo.max' => 'The logo may not be greater than 2 MB (2048 KB).',
            'logo.uploaded' => 'The logo failed to upload. Please ensure the file is 2 MB or smaller and try again.',
        ];
    }
}

